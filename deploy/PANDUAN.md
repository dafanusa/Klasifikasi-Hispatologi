# HistoVision di Hostinger

## Jika TensorFlow.js sudah terpasang

Untuk memperbarui pemuat model saja, cadangkan `public_html/build`, lalu ekstrak `dist/hostinger-cache-tfjs.zip` **di dalam `public_html`**. Gabungkan folder `build`, timpa `build/manifest.json` dan pertahankan folder `build/figures` serta `tfjs`. Bersihkan cache CDN untuk halaman klasifikasi dan muat ulang halaman. Paket kecil ini memerlukan model yang sudah terpasang.

Browser menyimpan bagian model yang sudah diperiksa di Cache Storage jika tersedia. Saat tab dibuka kembali, browser tetap membaca metadata dan menyiapkan model di memori. Data gambar tidak masuk ke cache model. Browser dapat menghapus cache saat ruang penyimpanan terbatas. Pengguna yang membersihkan data situs, membuka profil baru atau memakai mode privat mungkin perlu mengunduh model lagi.

## Pembaruan TensorFlow.js untuk website yang sudah terpasang

Pakai **`dist/hostinger-tfjs.zip`**. Paket ini sudah menyertakan perbaikan format sampel, JavaScript, WebAssembly, dan bobot ResNet50 serta MobileNetV2. Prediksi, Grad-CAM, dan PDF berjalan di browser. Pengunjung dapat mengunduh bobot. Tidak perlu menjalankan Python, Space, atau memasukkan token di hosting.

1. Cadangkan kode situs dan konfigurasi saat ini. Buka folder domain yang berisi **`histovision` dan `public_html`**. Unggah ZIP di sana dan ekstrak. Gabungkan kedua folder dan timpa file yang namanya sama. Pastikan tidak ada folder pembungkus tambahan. Paket pembaruan tidak menyertakan `.env` ataupun `vendor`.
2. Pastikan ada `public_html/tfjs/metadata.json`, `public_html/tfjs/ResNet50/model.json`, `public_html/tfjs/MobileNetV2/model.json`, dan `public_html/build/manifest.json`. File `.bin` berada di sebelah masing-masing `model.json`.
3. Pertahankan `histovision/laravel/.env`. Mode bawaan sudah `browser`. Jika terdapat `INFERENCE_DRIVER=server`, ubah menjadi `INFERENCE_DRIVER=browser`. Jika memakai cache Laravel, jalankan `php artisan config:clear`, `php artisan route:clear`, dan `php artisan view:clear` dari folder `histovision/laravel`. Bersihkan cache CDN jika aktif.
4. Muat ulang `/klasifikasi` dengan Ctrl+F5. Pastikan ada pesan TensorFlow.js. Pilih sampel lalu coba MobileNetV2 terlebih dahulu (sekitar 9 MB). Periksa hasil, Grad-CAM dan PDF. Coba ResNet50 (94 MB) dan Ensemble (total 103 MB). Tab Network akan menampilkan unduhan model saat pertama digunakan tanpa POST gambar.
5. Jika gagal memuat model, cek apakah file `.bin`, `.json` dan `.wasm` bisa diakses dan tidak mengembalikan halaman HTML. Jika JPEG diubah oleh CDN, kecualikan `/sampel/*` dari optimasi gambar.

Untuk membuat ulang paket dari direktori induk, jalankan `python deploy/build.py --browser-only` setelah menyiapkan dependensi proyek. Untuk pemasangan baru, buat paket lengkap dengan `python deploy/build.py` dan ikuti bagian 4 dengan `APP_URL` yang sesuai. Bagian Spaces berikut hanya diperlukan bila memilih pemrosesan server.

## Alternatif opsional dengan Hugging Face Spaces

Atur `INFERENCE_DRIVER=server` di `histovision/laravel/.env` hanya bila memilih FastAPI.

Laravel di Hostinger menerima unggahan, memvalidasi citra, lalu memanggil FastAPI lewat HTTPS.
Space privat menjalankan ResNet50, MobileNetV2 dan Grad-CAM. Browser hanya berhubungan dengan Laravel.
Pakai sampel LC25000 untuk demo. Jangan unggah data pasien atau gambar yang memuat identitas.

### Jika website sudah terpasang dan akan memakai Space

1. Pasang pembaruan kode sesuai langkah di atas. Pertahankan `.env` yang sudah ada di server dan pilih driver `server`.
2. Siapkan Space di bagian 2 dan isi pengaturan inferensi dari bagian 3 di `histovision/laravel/.env` pada hosting. Pertahankan `APP_KEY` situs. Pastikan `INFERENCE_AUTOSTART=false`, `INFERENCE_API_KEY` sama dengan secret di Space, dan `HF_TOKEN` memiliki izin baca Space tersebut.
3. Jika memakai cache Laravel, jalankan `php artisan config:clear`, `php artisan route:clear` dan `php artisan view:clear` dari `histovision/laravel`. Bersihkan cache halaman di CDN jika aktif. Muat ulang halaman klasifikasi.
4. Di Network browser, periksa `/sampel/lungn1922`. Respons harus berupa `image/jpeg` dengan `Cache-Control` yang memuat `no-transform`. Jika CDN tetap mengubahnya, kecualikan `/sampel/*` dari optimasi gambar. Lanjutkan tes di bagian 5.

## 1. Siapkan file di folder `dist` untuk instalasi baru

| File | Tujuan |
| --- | --- |
| `histovision-space.zip` | Ekstrak di komputer. Unggah **isinya** ke Space privat. Bobot diunduh saat build. |
| `histovision-api.zip` | Alternatif jika unduhan dari Hub gagal. Paket ini sudah memuat kedua model. |
| `hostinger-premium.zip` | Unggah ke folder domain di Hostinger, satu tingkat di atas `public_html`. |
| `hostinger.env` | Konfigurasi privat Laravel. Simpan juga salinannya di tempat aman. |

Jangan unggah `hostinger.env` ke Space, Git, chat, atau `public_html`. Kunci Laravel dan kunci API sudah dibuat secara acak saat pengemasan. File `histovision/.env` di proyek asli tetap dipakai untuk pengembangan lokal.

## 2. Pasang model di Hugging Face

1. Masuk ke [Create a new Space](https://huggingface.co/new-space). Beri nama misalnya `histovision-api`, pilih SDK **Docker**, template **Blank**, perangkat **CPU Basic** dan visibilitas **Private**. Periksa biaya yang ditampilkan sebelum membuat Space.
2. Buka `dist/hostinger.env` secara lokal. Salin hanya nilai setelah `INFERENCE_API_KEY=`. Pada **Settings → Variables and secrets** di Space, buat **Secret** bernama `INFERENCE_API_KEY` dengan nilai itu. Jangan gunakan kolom variable publik.
3. Ekstrak `histovision-space.zip`. Buka **Files → Add file → Upload files** di Space. Unggah semua isi hasil ekstraksi sekaligus, termasuk kedua folder. Ganti README bawaan dengan README dari paket. Simpan perubahan dan tunggu proses build sampai **Running**. Saat build, `fetch_models.py` mengunduh ResNet50 dan MobileNetV2 dari [Histovision_Models](https://huggingface.co/Rizqullah22/Histovision_Models/tree/1887ebfb001f5c32bc876422313d1afa5371c9ab) dan memeriksa SHA-256. Untuk memakai bobot dari Hub, pastikan tidak ada salinan `.keras` lama di folder `models` Space.

   ```text
   Dockerfile
   README.md
   fetch_models.py
   requirements.txt
   histovision/inference/app.py
   models/class_names.json
   ```

4. Buka aplikasi Space di tab baru saat login. Salin alamat asli yang berakhir dengan `.hf.space`, misalnya `https://namaakun-histovision-api.hf.space`. Halaman utama dan `/health` harus menampilkan kedua nama model dan `"gradcam":true`.
5. Di [pengaturan token Hugging Face](https://huggingface.co/settings/tokens), buat token **fine-grained** yang hanya diberi akses baca ke Space privat ini. Simpan token di `HF_TOKEN` pada file konfigurasi Laravel saja. Token ini berbeda dari `INFERENCE_API_KEY`.

## 3. Lengkapi konfigurasi Laravel

Untuk mode Space, edit pengaturan berikut di `dist/hostinger.env`. Gunakan alamat sebenarnya, tanpa tanda kutip atau garis miring di akhir.

```dotenv
APP_URL=https://domain-kamu.com
INFERENCE_DRIVER=server
INFERENCE_URL=https://namaakun-histovision-api.hf.space
HF_TOKEN=hf_GANTI_DENGAN_TOKEN_BACA
```

Jangan isi `INFERENCE_URL` dengan halaman `huggingface.co/spaces/...` atau menambahkan `/health` maupun `/predict`. Biarkan `APP_KEY` dan `INFERENCE_API_KEY` yang sudah dibuat. Pertahankan `APP_DEBUG=false` dan `INFERENCE_AUTOSTART=false`.

## 4. Pasang website di Hostinger

1. Pilih website PHP di hPanel. Gunakan PHP 8.3 dengan cURL, Fileinfo, Mbstring, OpenSSL, XML dan ZIP. Atur `upload_max_filesize` minimal 5M dan `post_max_size` minimal 8M. Aktifkan SSL dan paksa HTTPS karena cookie sesi dikirim melalui HTTPS.
2. Gunakan domain kosong atau cadangkan situs sebelumnya. Di File Manager, buka folder domain yang berisi `public_html`. Jika hanya melihat isinya, pilih pengelola untuk semua file paket hosting dan buka `domains/nama-domain`.
3. Unggah `hostinger-premium.zip` **di samping** `public_html` dan ekstrak di sana. Jika panel membuat satu folder pembungkus, pindahkan `histovision` ke samping `public_html` lalu gabungkan isi folder publik ke `public_html` milik domain. Pastikan tidak ada `index.html` bawaan yang mengambil alih halaman utama. Periksa juga file tersembunyi `.htaccess`.
4. Unggah `hostinger.env` ke **histovision/laravel** lalu ganti nama persis menjadi **.env** tanpa ekstensi tambahan. Pastikan susunannya seperti berikut.

   ```text
   domains/nama-domain/
   ├── histovision/
   │   ├── laravel/
   │   │   ├── .env
   │   │   ├── app/
   │   │   ├── bootstrap/
   │   │   ├── storage/
   │   │   └── vendor/
   │   ├── models/class_names.json
   │   └── reports/
   └── public_html/
       ├── .htaccess
       ├── index.php
       ├── build/
       └── samples/
   ```

5. Pastikan PHP dapat menulis ke `storage` serta `bootstrap/cache`. Laravel sudah dilengkapi vendor produksi dan aset Vite. Tidak perlu menjalankan Composer, npm, migrasi database atau `php artisan serve` di hosting.

## 5. Tes sebelum presentasi

1. Buka domain melalui HTTPS. Cek grafik pada halaman Evaluasi.
2. Buka **Klasifikasi**, pilih sampel, pilih **Ensemble**, lalu klik **Analisis Citra**. Pastikan muncul lima probabilitas, kelas prediksi dan visualisasi Grad-CAM untuk kedua model. Uji pula masing-masing model tunggal.
3. Jika Space sedang tidur, buka Space saat login dan tunggu sampai model siap sebelum mengulang analisis.

| Gejala | Pemeriksaan |
| --- | --- |
| Halaman awal 500 | Cek nama dan posisi `.env`, versi PHP, lokasi `vendor`, izin tulis dan `histovision/laravel/storage/logs/laravel.log`. Jangan aktifkan debug publik. |
| Beranda bisa dibuka tetapi halaman lain 404 | Pastikan `public_html/.htaccess` ikut diekstrak. |
| Sesi berakhir atau 419 | Gunakan HTTPS, periksa domain dan izin tulis `storage/framework/sessions`, lalu muat ulang halaman. |
| Akses layanan AI gagal | Cocokkan URL Space, izin baca token dan nilai secret di kedua server. |
| Layanan AI belum siap atau waktu tunggu habis | Periksa apakah pemberitahuan Hugging Face tampil di halaman Klasifikasi. Jika tidak, cek `INFERENCE_URL` di server dan cache konfigurasi. Alamat lokal `127.0.0.1` menunjuk ke mesin hosting itu sendiri. Pastikan Space berjalan dan `/health` memuat kedua model. |
| Build Space gagal | Baca log build dan runtime. Periksa posisi file, koneksi ke Hub dan secret sebelum memulai ulang. |

## Membuat ulang paket setelah mengubah kode

Dari direktori induk proyek yang memiliki dependensi Composer, npm dan Python, jalankan perintah berikut. Verifikasi memerlukan dataset lokal dan hasil prediksi notebook.

```powershell
python deploy/build.py
python deploy/verify.py
```

Build memperbarui ZIP dan mempertahankan `dist/hostinger.env` yang sudah ada. Verifikasi menjalankan salinan paket lengkap melalui HTTP lokal dengan kunci uji sementara. Tes ini tidak mengakses akun hosting.

Rujukan resmi tersedia di [Laravel pada Hostinger](https://www.hostinger.com/support/6152127-how-to-deploy-laravel-at-hostinger/), [Docker Spaces](https://huggingface.co/docs/hub/spaces-sdks-docker), [visibilitas dan secret Space](https://huggingface.co/docs/hub/spaces-overview) dan [autentikasi Space privat](https://huggingface.co/docs/hub/spaces-agents).
