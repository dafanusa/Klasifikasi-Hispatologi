@props(['figures','filter'=>false])
@if($filter)
<div class="filters flex flex-wrap gap-2 mb-7">
    @foreach(['Semua', ...array_unique(array_column($figures, 0))] as $category)
        <button data-filter="{{ $category }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $category }}</button>
    @endforeach
</div>
@endif
<div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
    @foreach($figures as $id => [$category, $name, $description])
    @php
        $path = 'build/figures/'.$id.'.png';
        $url = is_file(public_path($path)) ? asset($path) : route('grafik', $id);
    @endphp
    <article class="card figure" data-category="{{ $category }}">
        <button class="preview" data-zoom aria-label="Perbesar {{ $name }}">
            <img loading="lazy" src="{{ $url }}" alt="{{ $name }}">
            <span class="icon-btn"><i data-lucide="maximize-2"></i></span>
        </button>
        <div class="p-6">
            <div class="flex justify-between items-center gap-2">
                <h3>{{ $name }}</h3>
                <a class="icon-btn" href="{{ $url }}" download="{{ $id }}.png" aria-label="Unduh {{ $name }}"><i data-lucide="download"></i></a>
            </div>
            <p class="mt-2 text-sm">{{ $description }}</p>
        </div>
    </article>
    @endforeach
</div>
<dialog id="viewer" aria-labelledby="viewer-title">
    <div class="flex gap-2 items-center p-4 border-b border-slate-200">
        <h3 class="mr-auto" id="viewer-title"></h3>
        <button class="icon-btn" data-magnify aria-label="Ubah perbesaran"><i data-lucide="zoom-in"></i></button>
        <a download class="icon-btn" aria-label="Unduh grafik"><i data-lucide="download"></i></a>
        <form method="dialog"><button class="icon-btn" aria-label="Tutup"><i data-lucide="x"></i></button></form>
    </div>
    <div class="overflow-auto"><img alt=""></div>
</dialog>
