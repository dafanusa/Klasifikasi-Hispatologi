<?php

namespace App\Http\Controllers;

use App\Services\Inference;
use App\Services\Research;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class AnalysisController extends Controller
{
    public function __invoke(Request $request, Inference $inference): JsonResponse
    {
        abort_unless(config('inference.driver') === 'server', 404);

        $fields = $request->validate([
            'image' => ['bail', 'required', 'file', 'max:5120', 'mimes:jpeg,jpg,png', 'dimensions:max_width=4096,max_height=4096'],
            'model' => ['required', 'string', Rule::in(Research::MODES)],
        ], [
            'image.required' => 'Pilih citra terlebih dahulu.',
            'image.uploaded' => 'Unggahan gagal. Periksa ukuran berkas dan batas unggah PHP.',
            'image.file' => 'Unggah berkas citra.',
            'image.max' => 'Ukuran maksimum 5 MB.',
            'image.mimes' => 'Pilih citra JPEG atau PNG.',
            'image.dimensions' => 'Citra tidak terbaca atau melebihi 4.096 piksel per sisi.',
            'model.*' => 'Pilih model yang tersedia.',
        ]);

        try {
            $data = $inference->predict($fields['image'], $fields['model']);

            return response()->json($data)->header('Cache-Control', 'no-store, private');
        } catch (RuntimeException $error) {
            if (! in_array($error->getCode(), [422, 502, 503], true)) {
                throw $error;
            }

            return response()->json(['message' => $error->getMessage()], $error->getCode());
        } finally {
            // PHP also removes unpersisted multipart files at the end of the request.
            $path = $fields['image']->getPathname();
            if (is_uploaded_file($path)) {
                unlink($path);
            }
        }
    }
}
