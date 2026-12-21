@props(['title'])
@php($menu = ['beranda', 'klasifikasi', 'model', 'evaluasi', 'tentang'])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="description" content="Klasifikasi citra histopatologi paru-paru dan usus besar menggunakan ResNet50 dan MobileNetV2 pada dataset LC25000.">
    <title>{{ $title }} · HistoVision AI</title>
    <link rel="icon" href="{{ asset('microscope.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
<header class="topbar">
    <div class="wrap flex items-center justify-between">
        <x-brand/>
        <nav id="nav" aria-label="Utama">
            @foreach($menu as $link)
                <a href="{{ route($link) }}" @if(request()->routeIs($link)) aria-current="page" @endif>{{ ucfirst($link) }}</a>
            @endforeach
        </nav>
        <div class="nav-tools">
            <a class="btn primary nav-action" href="{{ route('klasifikasi') }}">Mulai Analisis <i data-lucide="arrow-right"></i></a>
            <button class="icon-btn lg:hidden" aria-controls="nav" aria-expanded="false" aria-label="Menu navigasi" id="menu"><i data-lucide="menu"></i></button>
        </div>
    </div>
</header>
<main>{{ $slot }}</main>
<footer>
    <div class="wrap">
        <div class="grid gap-9 md:grid-cols-[1.4fr_1fr_1fr]">
            <div><x-brand/><p class="mt-5 max-w-sm">Klasifikasi citra histopatologi jaringan paru-paru dan usus besar menggunakan pembelajaran mendalam.</p></div>
            <div><h3>Navigasi</h3><div class="grid grid-cols-2 gap-2">
                @foreach($menu as $link)<a href="{{ route($link) }}">{{ ucfirst($link) }}</a>@endforeach
            </div></div>
            <div><h3>Pengembang Proyek</h3><p>UAP Praktikum Machine Learning<br>Rizqullah Atsir Dafa Childyasa Nusa</p></div>
        </div>
        <div class="mt-10 flex flex-wrap justify-between gap-4 border-t border-white/15 pt-6 text-xs leading-relaxed">
            <span>© {{ date('Y') }} HistoVision AI</span>
            <span>Hanya untuk penelitian dan edukasi. Hasil klasifikasi tidak menggantikan diagnosis tenaga medis profesional.</span>
        </div>
    </div>
</footer>
</body>
</html>
