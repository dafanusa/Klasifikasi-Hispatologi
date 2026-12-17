<?php

namespace App\Http\Controllers;

use App\Services\Research;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResearchController extends Controller
{
    public function home(Research $research): View
    {
        return view('home', $research->summary() + ['figures' => array_slice(config('figures'), 0, 3)]);
    }

    public function classification(): View
    {
        return view('classification', ['modes' => Research::MODES]);
    }

    public function models(Research $research): View
    {
        return view('models', $research->summary());
    }

    public function evaluation(Research $research): View
    {
        return view('evaluation', $research->summary() + [
            'figures' => config('figures'),
            'tables' => $research->perClass(),
        ]);
    }

    public function about(Research $research): View
    {
        return view('about', $research->summary());
    }

    public function figure(string $id): BinaryFileResponse
    {
        abort_unless(isset(config('figures')[$id]), 404);
        $file = base_path("../figures/{$id}.png");
        abort_unless(is_file($file), 404);

        return response()->file($file, ['Cache-Control' => 'public, max-age=86400']);
    }
}
