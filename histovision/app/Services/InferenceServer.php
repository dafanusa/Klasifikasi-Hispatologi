<?php

namespace App\Services;

use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Exception\RuntimeException;
use Symfony\Component\Process\Process;

class InferenceServer
{
    public function start(OutputInterface $output): void
    {
        $url = rtrim(config('inference.url'), '/');
        if (! preg_match('~^http://(127\.0\.0\.1|localhost):\d{1,5}$~', $url)) {
            return;
        }

        $models = $this->models($url);
        if ($models === []) {
            // An older service may provide predictions without Grad-CAM. Leave
            // its process alone and use a private port for this Artisan run.
            $socket = stream_socket_server('tcp://127.0.0.1:0');
            if (! $socket) {
                throw new \RuntimeException('Tidak dapat membuka port lokal untuk Grad-CAM.');
            }
            $address = stream_socket_get_name($socket, false);
            fclose($socket);
            $url = 'http://'.$address;
            $_ENV['INFERENCE_URL'] = $url;
            ServeCommand::$passthroughVariables[] = 'INFERENCE_URL';
            $output->writeln("<comment>Layanan sebelumnya belum siap untuk Grad-CAM. Memulai FastAPI di {$url}.</comment>");
            $models = null;
        }
        if ($models === null) {
            $venv = base_path(PHP_OS_FAMILY === 'Windows' ? '.venv/Scripts/python.exe' : '.venv/bin/python');
            $python = config('inference.python') ?: (is_file($venv) ? $venv : 'python');
            $process = new Process([
                $python, '-m', 'uvicorn', 'inference.app:app', '--host', '127.0.0.1',
                '--port', (string) parse_url($url, PHP_URL_PORT), '--no-access-log',
                '--reload', '--reload-dir', 'inference',
            ], base_path());

            $output->writeln('<info>Memuat model HistoVision AI...</info>');
            try {
                $process->setTimeout(null)->start();
            } catch (RuntimeException $e) {
                $output->writeln('<error>Python gagal dijalankan. Periksa INFERENCE_PYTHON di .env.</error>');

                return;
            }

            // Only stop the child started here, never an existing FastAPI service.
            register_shutdown_function(static fn () => $process->stop(2));
            $deadline = microtime(true) + 90;
            while ($process->isRunning() && microtime(true) < $deadline) {
                usleep(400_000);
                $models = $this->models($url);
                if ($models !== null) {
                    break;
                }
            }
            if (! $models) {
                $output->writeln($process->getErrorOutput(), OutputInterface::OUTPUT_RAW);
            }
        }

        if ($models) {
            $output->writeln('<info>Model siap: '.implode(', ', $models).' · Grad-CAM aktif</info>');
        } else {
            $output->writeln('<error>Prediksi belum tersedia. Periksa Python, requirements.txt, model, dan port FastAPI.</error>');
        }
    }

    private function models(string $url): ?array
    {
        try {
            $response = Http::connectTimeout(1)->timeout(2)->withoutRedirecting()->get($url.'/health');
        } catch (ConnectionException) {
            return null;
        }

        $models = $response->json('models');

        return $response->ok() && $response->json('gradcam') === true && is_array($models)
            ? array_intersect(['ResNet50', 'MobileNetV2'], $models) : [];
    }
}
