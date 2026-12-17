@php($views = ['input' => 'Citra input', 'heatmap' => 'Peta panas', 'overlay' => 'Gabungan'])
<section class="cam-panel" aria-labelledby="cam-title">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 id="cam-title" class="flex items-center gap-2"><i data-lucide="layers"></i>Grad-CAM</h3>
        <div id="cam-models" class="cam-switch" role="group" aria-label="Pilih model untuk peta Grad-CAM" hidden></div>
    </div>
    <p id="cam-message" class="mt-3 text-sm" hidden></p>
    <div id="cam-visuals" hidden>
        <div class="cam-grid">
            @foreach($views as $key => $label)
                <button type="button" data-cam="{{ $key }}" aria-label="Perbesar {{ strtolower($label) }}">
                    <img alt="{{ $label }}" width="224" height="224">
                    <i data-lucide="maximize-2"></i>
                    <span>{{ $label }}</span>
                </button>
            @endforeach
        </div>
        <div class="cam-scale"><span>Rendah</span><span aria-hidden="true"></span><span>Tinggi</span></div>
        <p class="cam-note">Warna hangat menunjukkan kontribusi positif yang lebih kuat untuk kelas prediksi. Skala bersifat relatif pada tiap peta.</p>
    </div>
    <dialog id="cam-dialog" aria-labelledby="cam-heading">
        <div class="flex gap-2 items-center">
            <h3 class="mr-auto" id="cam-heading"></h3>
            <a class="icon-btn" id="cam-download" download aria-label="Unduh gambar PNG" title="Unduh PNG"><i data-lucide="download"></i></a>
            <button class="icon-btn" id="cam-close" type="button" aria-label="Tutup"><i data-lucide="x"></i></button>
        </div>
        <p id="cam-target" class="mt-2 text-sm"></p>
        <img alt="" id="cam-large">
        <div class="cam-switch" role="group" aria-label="Tampilan gambar">
            @foreach($views as $key => $label)
                <button type="button" data-view="{{ $key }}">{{ $label }}</button>
            @endforeach
        </div>
    </dialog>
</section>
