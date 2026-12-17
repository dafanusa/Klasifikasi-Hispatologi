@props(['icon','title','label'])
<div class="intro">
    <canvas class="helix" aria-hidden="true"></canvas>
    <div class="wrap">
        <span class="badge"><i data-lucide="{{ $icon }}"></i>{{ $label }}</span>
        <h1>{{ $title }}</h1>
        <p>{{ $slot }}</p>
    </div>
</div>
