<x-layout title="Klasifikasi">
    <x-intro title="Klasifikasi Citra" icon="scan-line" label="Analisis AI">Lihat prediksi kelas jaringan dan jelajahi area yang memengaruhi prediksi model melalui Grad-CAM.</x-intro>
    <div class="wrap content">
        <div class="grid gap-6 lg:grid-cols-2">
            @php($browser = config('inference.driver') !== 'server')
            <form class="card panel" id="analysis" @if($browser) data-model-base="{{ asset('tfjs') }}" @else action="{{ route('analisis') }}" method="post" enctype="multipart/form-data" @endif>
                @unless($browser)
                    @csrf
                @endunless
                <fieldset>
                    <h2 class="panel-title"><i data-lucide="image-up"></i>Unggah Citra</h2>
                    @if ($browser)
                        <p class="text-sm mb-4">TensorFlow.js memproses citra di browser ini. Gambar tetap di perangkat kamu.</p>
                    @elseif (str_starts_with((string) config('inference.url'), 'https://'))
                        <p class="text-sm mb-4">Saat kamu menekan Analisis Citra, gambar dikirim ke Hugging Face Spaces untuk diproses. Gunakan sampel uji atau citra tanpa identitas pasien.</p>
                    @endif
                    <input class="hidden" type="file" id="image" accept="image/jpeg,image/png">
                    <div id="drop">
                        <div id="prompt">
                            <span class="tile teal"><i data-lucide="cloud-upload"></i></span>
                            <h3>Tarik dan lepas citra di sini</h3>
                            <p class="text-sm mt-2 mb-4">JPEG atau PNG · Maks. 5 MB dan 4.096 piksel per sisi</p>
                            <button type="button" data-pick class="btn secondary">Pilih Gambar</button>
                        </div>
                        <div id="selection" hidden>
                            <img id="photo" alt="Pratinjau citra">
                            <div class="flex items-center justify-between gap-2 mt-3 text-sm">
                                <div class="truncate text-left"><strong id="filename"></strong><p id="size"></p></div>
                                <button class="text-link ml-auto" type="button" data-pick>Ganti</button>
                                <button class="icon-btn text-red-600" type="button" id="remove" aria-label="Hapus gambar"><i data-lucide="trash-2"></i></button>
                            </div>
                        </div>
                    </div>
                    <p class="text-sm my-3">Atau gunakan sampel uji LC25000</p>
                    <div class="flex gap-3 mb-6">
                    @foreach($samples as $sample)
                        <button class="sample-btn" type="button" data-sample title="{{ $sample }}.jpeg"><img src="{{ route('sampel', $sample) }}" alt="Pilih sampel {{ $sample }}"></button>
                    @endforeach
                    </div>
                    <label class="font-bold text-sm" for="model">Model klasifikasi</label>
                    <select name="model" class="mt-2 w-full" id="model">
                        @foreach($modes as $mode)<option value="{{ $mode }}">{{ $mode === 'Ensemble' ? 'Ensemble (ResNet50 + MobileNetV2)' : $mode }}</option>@endforeach
                    </select>
                    @if ($browser)
                        <p class="text-sm mt-2" id="model-size"></p>
                    @endif
                    <p id="error" class="text-sm text-red-700 mt-3" role="alert" hidden></p>
                    <button type="submit" class="btn primary mt-5 w-full" disabled><i data-lucide="scan-line"></i>Analisis Citra</button>
                </fieldset>
            </form>
            <section class="card panel flex flex-col" id="output" aria-live="polite">
                <h2 class="panel-title"><i data-lucide="chart-column"></i>Hasil Analisis</h2>
                <div class="empty" id="empty">
                    <div class="illustration"><i data-lucide="microscope"></i></div>
                    <h3>Belum ada hasil analisis</h3>
                    <p>Unggah citra, pilih model, lalu tekan <strong>Analisis Citra</strong> untuk melihat prediksi dan peta Grad-CAM.</p>
                </div>
                <div class="empty" hidden id="loading">
                    <div class="scanner" aria-hidden="true">
                        <div class="scan-field">
                            <img id="scan-photo" alt="">
                            <span class="beam"></span>
                        </div>
                    </div>
                    <h3>Sedang menganalisis citra...</h3>
                    <p id="analysis-status" role="status">Menghitung probabilitas dan peta Grad-CAM.</p>
                </div>
                <div id="result" hidden>
                    <div class="rounded-2xl bg-teal-50 p-5">
                        <span class="eyebrow">Kelas prediksi</span><h3 id="winner" class="mt-2"></h3>
                        <p class="text-teal-800 text-sm mt-2">Skor keyakinan <strong id="confidence"></strong></p>
                    </div>
                    <div class="flex justify-between flex-wrap gap-2 mt-5 text-sm"><span id="used"></span><span id="time"></span></div>
                    <x-gradcam/>
                    <h3 class="mt-6">Probabilitas kelas</h3>
                    <div id="bars"></div>
                    <label id="cam-export" class="flex items-center gap-2 mt-6 text-sm text-slate-600" hidden>
                        <input type="checkbox" id="include-cam" class="size-4 accent-teal-700">
                        Sertakan citra dan Grad-CAM dalam PDF
                    </label>
                    <div class="flex gap-3 mt-5 flex-wrap">
                        <button id="repeat" class="btn secondary flex-1"><i data-lucide="rotate-ccw"></i>Analisis Ulang</button>
                        <button id="pdf" class="btn primary flex-1"><i data-lucide="download"></i>Unduh Hasil</button>
                    </div>
                </div>
            </section>
        </div>
        <p class="notice"><i data-lucide="shield-check"></i>Gunakan citra tanpa identitas pasien. Berkas diproses sementara dan tidak disimpan oleh aplikasi. Hasil hanya untuk penelitian dan edukasi, serta tidak menggantikan diagnosis tenaga medis profesional.</p>
    </div>
</x-layout>
