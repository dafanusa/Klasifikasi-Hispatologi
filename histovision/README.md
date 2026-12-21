# HistoVision AI

Untuk memasang pembaruan TensorFlow.js di Hostinger, lihat [panduan hosting](../deploy/PANDUAN.md). Mode bawaan menjalankan prediksi di browser tanpa Hugging Face Spaces.

Aplikasi Laravel untuk UAP Praktikum Machine Learning, Laboratorium Informatika UMM. Pengembang **Rizqullah Atsir Dafa Childyasa Nusa**.

## Demo lokal dengan TensorFlow.js

Mode bawaan `INFERENCE_DRIVER=browser` memakai Web Worker dengan TensorFlow.js, WebAssembly dan cadangan CPU. Browser mengambil model saat analisis pertama. MobileNetV2 memerlukan sekitar 9 MB, ResNet50 94 MB, dan Ensemble 103 MB. Setiap model dipakai ulang selama halaman terbuka. Citra tetap di perangkat pengguna. Bobot inferensi tersedia untuk diunduh pengunjung.

Jika `public/tfjs/metadata.json` dan `public/build/manifest.json` sudah tersedia, jalankan perintah berikut dari direktori induk.

```powershell
Set-Location histovision
php artisan serve
```

Buka [Klasifikasi](http://127.0.0.1:8000/klasifikasi). Untuk instalasi baru, ikuti bagian instalasi di bawah. Setelah memasang dependensi, ekspor model dari direktori `histovision` dengan `python -m inference.export_tfjs`. Ekspor memerlukan Python dan kedua model Keras. Hasil ekspor disimpan di `public/tfjs` dan tidak masuk Git. Jalankan ulang ekspor setelah mengganti bobot.

Untuk menguji build dengan Chrome, pasang Playwright di lingkungan pengujian dan jalankan `python tests/verify_browser.py` dari `histovision`. Uji ini memeriksa kelas dan skor lima sampel untuk ketiga mode, visualisasi, unggahan PNG, penolakan berkas rusak, analisis ulang, dan PDF tanpa mengirim citra ke server. Dekoder JPEG browser dan TensorFlow dapat memberikan nilai piksel berbeda, sehingga skor dan peta bisa sedikit berbeda dari notebook.

## Mode FastAPI opsional

Untuk mengaktifkan kembali backend Python, atur `INFERENCE_DRIVER=server` di `.env` dan jalankan `php artisan config:clear`. Mode ini mengaktifkan endpoint POST dan dukungan startup FastAPI.

Dari direktori yang berisi notebook, masuk ke folder Laravel lalu jalankan Artisan. Jika terminal sudah berada di `histovision`, cukup jalankan perintah kedua.

```powershell
Set-Location histovision
php artisan serve
```

Artisan menjalankan FastAPI secara otomatis. Tunggu pesan `Model siap: ResNet50, MobileNetV2` dan alamat Laravel, lalu buka [HistoVision AI](http://127.0.0.1:8000). Pilih **Klasifikasi**, klik salah satu dari lima sampel Grad-CAM atau unggah citra, pilih model, lalu klik **Analisis Citra**. PDF dibuat di browser.

Tekan Ctrl+C untuk menghentikan server. Artisan memeriksa [status FastAPI](http://127.0.0.1:8001/health) sebelum menggunakan layanan yang sudah aktif. Jika layanan lama hanya menyediakan prediksi tanpa Grad-CAM, Artisan menjalankan versi baru di port lokal sementara dan mengarahkan Laravel ke sana selama sesi tersebut. Alamat layanan ditampilkan di terminal. Tunggu pesan **Grad-CAM aktif**. Perintah lama `npm.cmd start` juga memanggil Artisan.

## Grad-CAM pada hasil klasifikasi

Di browser, model mengeluarkan aktivasi terakhir backbone dan probabilitas. Worker menghitung turunan softmax terhadap aktivasi menggunakan bobot Dense dan rata-rata spasial. Untuk Ensemble, kedua peta memakai kelas pemenang bersama. Skala warna mengikuti tabel jet yang diekspor bersama model.

Setelah analisis, klik **Citra input**, **Peta panas**, atau **Gabungan** untuk memperbesar dan mengunduh gambar PNG. Citra input adalah gambar RGB 224 × 224 yang benar-benar diterima model. Gabungan memakai opasitas peta 40%. Centang **Sertakan citra dan Grad-CAM dalam PDF** untuk menambah halaman visualisasi. Secara bawaan PDF hanya memuat hasil numerik dan label.

Grad-CAM mengikuti bagian 10 notebook. TensorFlow menghitung gradien probabilitas kelas prediksi terhadap aktivasi terakhir backbone, yaitu `conv5_block3_out` untuk ResNet50 dan `out_relu` untuk MobileNetV2. Gradien dirata-ratakan pada dimensi spasial untuk membobot kanal fitur. Hasil penjumlahan melewati ReLU, normalisasi, dan interpolasi bilinear. Palet jet memakai skala relatif per gambar seperti imshow dalam notebook. Bila peta konstan, aplikasi menampilkan keterangan bahwa pola tidak tersedia.

Mode ensemble memperluas visualisasi notebook dengan menghitung gradien **probabilitas rata-rata untuk kelas pemenang ensemble** terhadap setiap backbone. Pilih tombol model untuk membandingkan kedua peta. Intensitas warna antarpeta tidak menyatakan besarnya probabilitas. Peta hanya membantu menelaah pola yang memengaruhi prediksi, dan tidak menentukan batas kelainan.

FastAPI yang dimulai oleh Artisan memuat ulang perubahan berkas Python di `inference/`. Untuk proses lama yang belum mendukung fitur ini, jalankan ulang `php artisan serve`. Pastikan Matplotlib dari `requirements.txt` tersedia di lingkungan Python yang dipakai.

## Instalasi baru

Gunakan PHP 8.2 atau lebih baru dengan ekstensi Laravel, termasuk curl, fileinfo, mbstring, openssl, XML dan zip, Composer 2, Node.js 22 atau 24 dengan npm, dan Python 64-bit. Lingkungan yang diuji menggunakan PHP 8.2.29, Node 24.12.0, Python 3.10.6, TensorFlow 2.21.0 dan Keras 3.12.4. Untuk lingkungan baru disarankan Python 3.11 atau 3.12. Pastikan batas PHP `upload_max_filesize` minimal 5M dan `post_max_size` minimal 8M.

Pertahankan struktur direktori berikut. Aplikasi menggunakan berkas penelitian di direktori induk tanpa mengubahnya.

```text
proyek/
  UAP ML-Klasifikasi Citra Hispatologi.ipynb
  models/        ResNet50.keras, MobileNetV2.keras, class_names.json
  figures/       21 visualisasi PNG
  reports/       ringkasan.json, classification_report_*.csv, predictions_*.csv
  data/          split_test.csv dan lima direktori kelas untuk uji konsistensi
  histovision/   Laravel, resources/, public/samples/, inference/, tests/
```

Dari root proyek jalankan langkah berikut satu kali. Pertahankan kunci yang sudah ada bila aplikasi sudah dikonfigurasi.

```powershell
Set-Location histovision
composer install
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
npm.cmd ci
npm.cmd run build
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install --upgrade pip
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m inference.export_tfjs
php artisan serve
```

Dalam mode server, Artisan otomatis memilih Python dari `.venv` di folder Laravel atau menggunakan `python` dari PATH. Untuk memilih interpreter lain, isi `INFERENCE_PYTHON` di `.env` dengan lokasi executable. Sesi dan cache Laravel menggunakan berkas. Tidak perlu migrasi database. Aset antarmuka, font Plus Jakarta Sans, ikon Lucide dan pustaka JavaScript disajikan lokal. Jalankan ulang `npm.cmd run build` setelah mengubah CSS, JavaScript, kelas Tailwind di Blade, atau PNG sumber.

Untuk menjalankan secara terpisah, atur `INFERENCE_AUTOSTART=false` di `.env` dan gunakan satu terminal per layanan dari direktori `histovision`.

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

```powershell
.\.venv\Scripts\python.exe -m uvicorn inference.app:app --host 127.0.0.1 --port 8001
```

Jika port berubah, sesuaikan `APP_URL` dan `INFERENCE_URL` dalam `.env` lalu jalankan `php artisan config:clear`. Batas waktu koneksi Laravel 3 detik, batas permintaan `INFERENCE_TIMEOUT` 45 detik, dan batas browser 60 detik. Pertahankan FastAPI pada loopback dan gunakan satu worker agar hanya ada satu salinan kedua model. Gunakan `histovision/public` sebagai document root jika menggunakan Laragon. Jangan publikasikan root penelitian atau API inferensi.

## Implementasi

- `routes/web.php` menghubungkan lima halaman Blade ke `ResearchController`. `App\Services\Research` membaca ringkasan, keluaran kelas dan laporan CSV. `config/figures.php` memetakan nama berkas, kategori, judul, dan interpretasi. Build Vite menyalin PNG utuh, dengan rute Laravel sebagai cadangan.
- Mode browser menggunakan `resources/js/predict.worker.js` untuk prediksi dan Grad-CAM. Endpoint POST dinonaktifkan. Kedua mode menerima JPEG atau PNG statis hingga 5 MB dan 4.096 piksel per sisi.
- Dalam mode server, `AnalysisController` memvalidasi model lalu meneruskan isi berkas ke FastAPI. PHP menghapus berkas sementara. Gambar Grad-CAM dibuat dalam memori dan dikirim melalui respons privat tanpa cache. Gunakan gambar tanpa identitas pasien.
- `inference/app.py` memuat model sekali saat startup. Model yang gagal dimuat tidak dipakai. Ensemble memerlukan keduanya. Keras 3.12 dapat menolak opsi Dense kosong dari arsip Keras 3.13.2. Jalur kompatibilitas mengabaikan hanya opsi `quantization_config: null` itu di memori dan memuat bobot dari arsip yang sama.
- Inferensi mengikuti `make_ds` pada bagian 4.4 notebook. TensorFlow mendekode RGB, melakukan resize bilinear ke 224 × 224 × 3 dan mempertahankan float32 pada skala 0–255. ResNet50 mengubah RGB menjadi BGR dan mengurangi rerata ImageNet melalui lapisan terdaftar `uap>ResNetPreprocess`. MobileNetV2 memakai Rescaling ke [−1, 1]. Tidak ada pembagian 255, augmentasi, scaler atau ekstraktor fitur tambahan.
- Urutan label dari `class_names.json` adalah `colon_aca`, `colon_n`, `lung_aca`, `lung_n`, `lung_scc`. Prediksi memakai argmax hasil softmax tanpa ambang. Ensemble menggunakan rata-rata aritmetis kedua vektor. Waktu inferensi mengukur eksekusi model dan agregasi, di luar transfer, pemuatan dan prapemrosesan gambar.
- [LC25000 di Kaggle](https://www.kaggle.com/datasets/andrewmvd/lung-and-colon-cancer-histopathological-images) sesuai sumber yang disebut notebook. Dari 25.000 citra, 1.280 duplikat persis dihapus. Pembagian berstrata menghasilkan 16.604 citra latih, 3.558 validasi dan 3.558 uji. ResNet50 memiliki F1 makro terbaik di antara model tunggal. Ensemble mencatat dua kesalahan, ResNet50 tiga, dan MobileNetV2 33 pada data uji.
- Sebagian berkas penelitian diabaikan Git oleh proyek induk. Jika memindahkan aplikasi, sertakan sendiri `models/`, `reports/` dan `figures/`. Dua model asli diperlukan untuk seluruh mode. Salinan enam citra uji di `public/samples/` mendukung beranda dan demo tanpa dataset lengkap.

## Verifikasi

Jalankan `php artisan test` dan `python tests/verify_browser.py` untuk mode browser. Untuk menguji integrasi FastAPI, aktifkan mode server dan jalankan perintah berikut.

```powershell
php artisan test
python tests/verify_notebook.py
```

Tes Laravel memeriksa halaman, visualisasi, konsistensi laporan, validasi dan kegagalan layanan. Tes kedua memerlukan kedua server berjalan, NumPy, seluruh laporan prediksi dan data uji lokal di direktori induk. Tes memeriksa MD5 dari `split_test.csv`, mengunggah tujuh berkas melalui HTTP Laravel dengan sesi dan CSRF, lalu mencocokkan kelas dan skor maksimum terhadap `predictions_*.csv` dengan toleransi absolut 0,0001. Sampel mencakup citra prapemrosesan, lima citra Grad-CAM berdasarkan seed 42, dan satu kesalahan ensemble. Tes juga membandingkan seluruh probabilitas ensemble dengan rerata keluaran kedua model. Tunggu satu menit sebelum mengulangi rangkaian jika terkena pembatasan 30 permintaan per menit.

Tes juga memeriksa target Grad-CAM, jumlah peta, format PNG, dimensi, variasi nilai piksel, serta komposisi citra gabungan pada setiap sampel.

## Batas penggunaan

LC25000 berasal dari augmentasi 1.250 citra. Varian yang mirip dapat masuk ke subset berbeda walau duplikat persis sudah dibuang. Akurasi uji internal belum membuktikan performa pada pasien atau laboratorium baru. Model selalu memilih satu kelas meskipun gambar tidak relevan. Sistem ini hanya untuk penelitian dan edukasi, serta tidak menggantikan diagnosis tenaga medis profesional.
