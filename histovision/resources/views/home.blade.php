<x-layout title="Beranda">
    <div class="hero-bg">
        <section class="wrap hero">
            <div class="hero-copy">
                <span class="badge"><i data-lucide="sparkles"></i>AI-Powered Histopathology</span>
                <h1>Klasifikasi Citra<br>Histopatologi dengan<br><span>Kecerdasan Buatan</span></h1>
                <p>ResNet50 dan MobileNetV2 mengenali pola jaringan paru-paru dan usus besar untuk mengelompokkan citra ke dalam lima kelas.</p>
                <div class="flex flex-wrap gap-3.5">
                    <a href="{{ route('klasifikasi') }}" class="btn primary"><i data-lucide="scan-line"></i>Mulai Klasifikasi</a>
                    <a href="{{ route('evaluasi') }}" class="btn secondary"><i data-lucide="chart-no-axes-combined"></i>Lihat Performa Model</a>
                </div>
            </div>
            <div class="specimen">
                <svg class="molecules" viewBox="0 0 600 500" fill="none" aria-hidden="true">
                    <g stroke="currentColor" stroke-width="1.5">
                        <path d="M6 205 32 140 95 126 126 65 83 17M32 140 70 193 6 205M126 65 179 61M466 399 522 378 568 419 561 470M522 378 535 320 591 303M568 419 617 407"/>
                        <g fill="currentColor">
                            @foreach([[6,205,4],[32,140,7],[95,126,4],[126,65,5],[83,17,3],[70,193,4],[179,61,3],[522,378,7],[568,419,5],[561,470,3],[535,320,4],[591,303,7]] as [$x,$y,$r])
                                <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}"/>
                            @endforeach
                        </g>
                    </g>
                </svg>
                <div class="scope">
                    <div class="orbit"><b></b><b></b><b></b><b></b></div>
                    <button type="button" class="lens" aria-pressed="false" aria-label="Perbesar sampel jaringan" title="Perbesar sampel jaringan">
                        <img src="{{ asset('samples/colonn2794.jpeg') }}" alt="Sampel jaringan usus besar normal dari LC25000" width="768" height="768" fetchpriority="high">
                        <span class="beam" aria-hidden="true"></span>
                        <span class="reticle" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                        <span class="lens-tool"><i data-lucide="zoom-in"></i><i data-lucide="zoom-out"></i></span>
                    </button>
                </div>
                <span class="floating sample"><b></b>Sampel LC25000</span>
                <div class="floating model-tag"><span class="tile purple"><i data-lucide="cpu"></i></span><div>Model tunggal terbaik<strong>{{ $best }}</strong></div></div>
            </div>
        </section>
        <dl class="wrap card stats">
            @foreach([
                ['target','teal',number_format($results[$best]['Accuracy']*100,2,',','.').'%','Akurasi '.$best],
                ['database','purple',number_format($report['n_images'],0,',','.'),'Citra setelah seleksi'],
                ['layers','blue',count($labels),'Kelas klasifikasi'],
                ['brain-circuit','teal',count($results)-1,'Model deep learning']
            ] as [$icon,$tone,$value,$label])
                <div>
                    <dt><span class="tile {{ $tone }}"><i data-lucide="{{ $icon }}"></i></span>{{ $label }}</dt>
                    <dd>{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
    <section class="wrap section text-center">
        <span class="eyebrow">Alur analisis</span>
        <h2>Cara Kerja Sistem</h2>
        <div class="grid gap-6 mt-10 md:grid-cols-3">
            @foreach([
                ['image-up','Unggah Citra','Pilih berkas JPEG atau PNG dari perangkat Anda atau gunakan sampel citra uji.'],
                ['brain-circuit','Analisis Machine Learning','Model pilihan Anda mengenali pola jaringan dan menghitung probabilitas untuk setiap kelas.'],
                ['clipboard-check','Hasil Klasifikasi','Tinjau prediksi dan probabilitas tiap kelas, lalu unduh ringkasannya dalam format PDF.']
            ] as [$icon,$title,$text])
            <article class="card step"><span class="tile {{ $loop->even ? 'purple' : 'teal' }}"><i data-lucide="{{ $icon }}"></i></span>
                <span class="number">0{{ $loop->iteration }}</span>
                <h3>{{ $title }}</h3><p>{{ $text }}</p>
            </article>
            @endforeach
        </div>
    </section>
    <section class="band">
        <div class="wrap section grid lg:grid-cols-2 items-center gap-12">
            <div><span class="eyebrow">Model klasifikasi</span>
                <h2>Dua model, satu ensemble</h2>
                <p class="mt-5">ResNet50 meraih F1 makro tertinggi di antara model tunggal. MobileNetV2 lebih ringan dan lebih cepat pada pengujian notebook. Ensemble merata-ratakan probabilitas keduanya dan menghasilkan dua kesalahan dari 3.558 citra uji.</p>
                <a class="text-link mt-6" href="{{ route('model') }}">Pelajari arsitektur model <i data-lucide="arrow-right"></i></a>
            </div>
            <div class="card p-7">
                <h3 class="mb-5">Akurasi pada data uji</h3>
                @foreach($results as $name=>$result)
                    <div class="flex justify-between py-3 text-sm font-bold"><span>{{ $name }}</span><span>{{ number_format($result['Accuracy']*100,2,',','.') }}%</span></div>
                    <progress max="1" value="{{ $result['Accuracy'] }}"></progress>
                @endforeach
            </div>
        </div>
    </section>
    <section class="wrap section">
        <div class="flex flex-wrap justify-between items-end mb-9 gap-4">
            <div><span class="eyebrow">Hasil penelitian</span><h2>Evaluasi Model</h2></div>
            <a href="{{ route('evaluasi') }}" class="text-link">Lihat seluruh evaluasi <i data-lucide="arrow-right"></i></a>
        </div>
        <x-gallery :figures="$figures"/>
        <div class="cta"><canvas class="helix" aria-hidden="true"></canvas><div><h2>Analisis citra histopatologi</h2><p>Gunakan citra Anda atau coba salah satu sampel LC25000.</p></div>
            <a class="btn primary" href="{{ route('klasifikasi') }}">Coba Klasifikasi Sekarang <i data-lucide="arrow-right"></i></a>
        </div>
    </section>
</x-layout>
