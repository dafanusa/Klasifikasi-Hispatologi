<x-layout title="Model">
    <x-intro icon="brain-circuit" label="Transfer learning" title="Model Klasifikasi">Dua jaringan saraf konvolusional dengan bobot awal ImageNet dan satu metode untuk menggabungkan prediksinya.</x-intro>
    <div class="wrap content space-y-12">
        <section class="grid gap-5 lg:grid-cols-3">
            @foreach([
                'ResNet50'=>['layers','Koneksi residual meneruskan informasi antarlapisan pada jaringan 50 lapis. Lapisan awal mengubah RGB menjadi BGR dan mengurangi rerata kanal ImageNet.'],
                'MobileNetV2'=>['cpu','Konvolusi depthwise separable dan blok inverted residual mengurangi jumlah parameter. Lapisan Rescaling mengubah piksel ke rentang −1 hingga 1 dengan rumus x / 127,5 − 1.'],
                'Ensemble'=>['combine','Soft voting menghitung rata-rata probabilitas kedua jaringan untuk setiap kelas. Metode gabungan ini mencapai F1 makro tertinggi pada data uji yang sama.']
            ] as $name=>[$icon,$description])
            <article class="card panel">
                <div class="flex items-center gap-3">
                    <span class="tile {{ $loop->even ? 'purple' : 'teal' }}"><i data-lucide="{{ $icon }}"></i></span>
                    @if($name===$best)<span class="badge">Model Terbaik</span>@endif
                </div>
                <h3 class="mt-5 text-xl">{{ $name }}</h3>
                <p class="mt-3 text-sm">{{ $description }}</p>
            </article>
            @endforeach
        </section>
        <section>
            <h2 class="mb-5">Perbandingan model</h2>
            <x-metrics :results="$results" efficiency/>
            <p class="caption">Predikat Model Terbaik membandingkan F1 makro dua model tunggal pada 3.558 citra uji yang sama. Waktu berasal dari notebook dan dapat berbeda di perangkat lain. Angka biaya ensemble merupakan penjumlahan kedua model.</p>
        </section>
        <section>
            <h2 class="mb-6">Alur klasifikasi</h2>
            <ol class="flow">
                @foreach([['image','Citra RGB','JPEG atau PNG'],['scan','Ubah ukuran','224 × 224 × 3'],['sliders-horizontal','Normalisasi','Di dalam model'],['network','Ekstraksi fitur','CNN dan GAP'],['chart-column','Softmax','5 probabilitas'],['target','Prediksi','Skor tertinggi']] as [$icon,$title,$text])
                    <li><i data-lucide="{{ $icon }}"></i><strong>{{ $title }}</strong><span>{{ $text }}</span></li>
                @endforeach
            </ol>
            <p class="caption">TensorFlow mengubah ukuran dengan interpolasi bilinear. Masukan float32 tetap pada skala 0–255. Global Average Pooling (GAP) merangkum fitur spasial sebelum dropout dan Dense. Pada ensemble, pemilihan kelas dilakukan setelah soft voting.</p>
        </section>
        <div class="grid md:grid-cols-2 gap-6">
            <section class="card panel prose-card">
                <h3>Pembagian dataset LC25000</h3>
                <p>Pengambilan sampel berstrata dengan seed 42 menjaga proporsi lima kelas setelah penghapusan duplikat persis.</p>
                <div class="split" aria-hidden="true"><span></span><span></span><span></span></div>
                @foreach(['train'=>'Latih','val'=>'Validasi','test'=>'Uji'] as $key=>$label)
                <div class="flex justify-between text-sm mt-3"><strong>{{ $label }}</strong><span>{{ number_format($report['split'][$key],0,',','.') }} citra · {{ round(100*$report['split'][$key]/$report['n_images']) }}%</span></div>
                @endforeach
            </section>
            <section class="card panel prose-card">
                <h3>Konfigurasi pelatihan</h3>
                <p>Adam, batch 32, dropout 0,3 dan sparse categorical crossentropy. Pelatihan dimulai dengan backbone beku selama 8 epoch pada laju belajar 0,001.</p>
                <p>Fine-tuning membuka 30 lapisan terakhir selama 6 epoch pada laju awal 0,00001. Early stopping dan ReduceLROnPlateau memantau loss validasi. Tuning dan augmentasi tambahan dinonaktifkan.</p>
            </section>
        </div>
        <a class="btn primary" href="{{ route('evaluasi') }}">Lihat Evaluasi <i data-lucide="arrow-right"></i></a>
    </div>
</x-layout>
