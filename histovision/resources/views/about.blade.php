<x-layout title="Tentang">
    <x-intro icon="microscope" label="UAP Machine Learning" title="Tentang HistoVision AI">Aplikasi penelitian untuk mengeksplorasi cara model pembelajaran mendalam mengenali pola jaringan pada citra histopatologi.</x-intro>
    <div class="wrap content space-y-9">
        <section class="grid gap-8 lg:grid-cols-2 items-center">
            <div class="prose-card">
                <span class="eyebrow">Latar belakang dan tujuan</span>
                <h2>Membaca pola jaringan</h2>
                <p>Dalam praktikum ini, klasifikasi histopatologi berarti mengelompokkan foto mikroskopis jaringan dengan pewarnaan H&amp;E ke dalam satu dari lima kelas berdasarkan pola visualnya.</p>
                <p>Penelitian membandingkan ketepatan dan efisiensi ResNet50 serta MobileNetV2, menguji penggabungan prediksi keduanya, dan menelaah bagian citra yang berpengaruh melalui Grad-CAM.</p>
                <a class="text-link mt-6" href="{{ route('model') }}">Lihat metode penelitian <i data-lucide="arrow-right"></i></a>
            </div>
            <div class="card panel">
                <h3>Urutan kelas keluaran</h3>
                @foreach($labels as $code=>$label)
                    <div class="flex items-center gap-4 mt-4 text-sm">
                        <img class="size-12 rounded-xl" alt="" src="{{ asset('samples/'.['colonca439','colonn133','lungaca2721','lungn1922','lungscc1267'][$loop->index].'.jpeg') }}">
                        <div><strong>{{ $label }}</strong><p>{{ $loop->index }} · {{ $code }}</p></div>
                    </div>
                @endforeach
            </div>
        </section>
        <div class="grid md:grid-cols-2 gap-6">
            <section class="card panel prose-card">
                <h3>Dataset LC25000</h3>
                <p>Dataset Borkowski dkk. (2019) berisi 25.000 JPEG RGB berukuran 768 × 768 piksel. Notebook menghapus 1.280 duplikat persis berdasarkan MD5 sebelum membagi 23.720 citra menjadi data latih, validasi, dan uji.</p>
                <a class="text-link mt-5" href="https://www.kaggle.com/datasets/andrewmvd/lung-and-colon-cancer-histopathological-images" target="_blank" rel="noopener noreferrer">Sumber dataset di Kaggle <i data-lucide="external-link"></i></a>
            </section>
            <section class="card panel prose-card">
                <h3>Keterbatasan penelitian</h3>
                <p>Pembuat dataset mengaugmentasi 1.250 citra awal. Meski duplikat persis sudah dihapus, variasi citra yang serupa dapat muncul pada data latih dan uji. Performa di laboratorium atau pasien baru belum diuji.</p>
                <p>Model selalu memilih satu dari lima kelas, termasuk untuk gambar di luar dataset. Skor keyakinan yang tinggi tidak menjamin prediksi benar.</p>
            </section>
            <section class="card panel prose-card">
                <h3>Teknologi</h3>
                <p>Laravel dan Blade menyajikan antarmuka dengan Tailwind CSS, JavaScript, Lucide, dan Chart.js.
                    @if(config('inference.driver') === 'server')
                        FastAPI menghubungkan aplikasi dengan model TensorFlow/Keras di Python.
                    @else
                        TensorFlow.js menjalankan model dan menghitung Grad-CAM di browser.
                    @endif
                </p>
            </section>
            <section class="card panel prose-card">
                <h3>Proyek dan pengembang</h3>
                <p>UAP Praktikum Machine Learning<br>Rizqullah Atsir Dafa Childyasa Nusa</p>
                @if(config('app.developer'))
                    <p>Pengembang<br><strong>{{ config('app.developer') }}</strong></p>
                @endif
            </section>
        </div>
    </div>
</x-layout>
