<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class Inference
{
    public function predict(UploadedFile $image, string $mode): array
    {
        $url = rtrim((string) config('inference.url'), '/');
        $key = (string) config('inference.key');
        $token = (string) config('inference.hf_token');
        $local = preg_match('~^http://(127\.0\.0\.1|localhost):\d{1,5}$~D', $url);
        $headers = $key === '' ? [] : ['X-Inference-Key' => $key];
        if (! $local) {
            // Never forward a Space token to a different host or a redirect.
            if (! preg_match('~^https://[a-z0-9-]+\.hf\.space$~D', $url)
                || strlen($key) < 32 || $token === '') {
                throw new RuntimeException('Konfigurasi layanan AI belum lengkap.', 503);
            }
            $headers['X-HF-Authorization'] = 'Bearer '.$token;
        }

        try {
            $response = Http::withoutRedirecting()->withHeaders($headers)
                ->connectTimeout($local ? 3 : 10)->timeout(config('inference.timeout'))
                ->withBody($image->get(), $image->getMimeType())
                ->post($url.'/predict/'.$mode);
        } catch (ConnectionException $error) {
            throw new RuntimeException('Layanan AI belum siap atau waktu tunggu habis. Coba lagi dalam satu menit.', 503, $error);
        }

        if (in_array($response->status(), [401, 403, 404], true)) {
            throw new RuntimeException('Akses layanan AI gagal. Hubungi pengelola website.', 503);
        }
        if (in_array($response->status(), [429, 502, 503, 504], true)) {
            throw new RuntimeException('Layanan AI sedang mulai atau sibuk. Coba lagi dalam satu menit.', 503);
        }
        if (in_array($response->status(), [413, 422])) {
            throw new RuntimeException('Citra gagal dibaca. Gunakan JPEG atau PNG statis yang valid.', 422);
        }
        if (! $response->successful()) {
            throw new RuntimeException('Model tidak tersedia. Periksa berkas .keras dan layanan FastAPI.', 503);
        }

        $scores = $response->json('probabilities');
        $ms = $response->json('ms');
        $labels = (new Research)->labels();
        if ($response->json('model') !== $mode || ! is_numeric($ms) || $ms < 0
            || ! is_array($scores) || array_keys($scores) !== array_keys($labels)
            || ! collect($scores)->every(fn ($v) => is_numeric($v) && $v >= 0 && $v <= 1)
            || abs(array_sum($scores) - 1) > 0.0001) {
            throw new RuntimeException('Keluaran model tidak sesuai dengan metadata kelas.', 502);
        }

        $winner = array_search(max($scores), $scores, true);
        $gradcam = $this->gradcam($response->json('gradcam'), $mode, $winner);

        return compact('labels', 'scores', 'winner', 'ms', 'mode', 'gradcam');
    }

    private function gradcam(mixed $data, string $mode, string $winner): ?array
    {
        if (! is_array($data) || ($data['target'] ?? null) !== $winner
            || ! $this->validPng($data['input'] ?? null) || ! is_array($data['maps'] ?? null)) {
            return null;
        }

        $names = $mode === 'Ensemble' ? ['ResNet50', 'MobileNetV2'] : [$mode];
        $maps = [];
        foreach ($names as $name) {
            $map = $data['maps'][$name] ?? null;
            $maps[$name] = $this->validPng($map['heatmap'] ?? null) && $this->validPng($map['overlay'] ?? null)
                ? ['heatmap' => $map['heatmap'], 'overlay' => $map['overlay']] : null;
        }

        return ['target' => $winner, 'input' => $data['input'], 'maps' => $maps];
    }

    private function validPng(mixed $encoded): bool
    {
        if (! is_string($encoded) || strlen($encoded) > 250000 || ! str_starts_with($encoded, 'iVBORw0KGgo')) {
            return false;
        }

        $bytes = base64_decode($encoded, true);
        $info = $bytes === false ? false : @getimagesizefromstring($bytes);

        return $info && $info[0] === 224 && $info[1] === 224 && $info[2] === IMAGETYPE_PNG;
    }
}
