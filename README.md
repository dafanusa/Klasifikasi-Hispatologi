<h1 align="center">
  <img src="assets/readme/histovision.svg" width="100%" alt="HistoVision AI — Klasifikasi citra histopatologi paru-paru dan usus besar">
</h1>

<p align="center">
  <a href="#demo">Demo</a> ·
  <a href="#hasil-pengujian">Hasil pengujian</a> ·
  <a href="#dataset">Dataset</a> ·
  <a href="#metode">Metode</a> ·
  <a href="#instalasi">Instalasi</a> ·
  <a href="#verifikasi">Verifikasi</a> ·
  <a href="UAP%20ML-Klasifikasi%20Citra%20Hispatologi.ipynb">Notebook</a>
</p>

**HistoVision AI** mengelompokkan citra jaringan paru-paru dan usus besar ke dalam lima kelas. Di halaman klasifikasi, kamu bisa membandingkan prediksi **ResNet50** dan **MobileNetV2**, menggabungkan skor keduanya dengan **ensemble**, lalu melihat bagian citra yang memengaruhi prediksi lewat **Grad-CAM**.

Pada pengujian internal LC25000, ensemble mengklasifikasikan **3.556 dari 3.558 citra** dengan benar. [Dua kesalahannya](#ketika-model-berbeda-pendapat) terjadi pada pasangan kelas yang sama.

> **Batas penggunaan** — Proyek ini ditujukan untuk penelitian dan edukasi. Model selalu memilih satu dari lima kelas, termasuk saat menerima gambar yang tidak relevan. Hasilnya tidak dapat digunakan untuk diagnosis klinis.

## Demo

![Beranda HistoVision AI dengan pratinjau jaringan dan ringkasan penelitian](assets/readme/beranda.png)

Setelah [menjalankan aplikasi](#instalasi), buka [Klasifikasi](http://127.0.0.1:8000/klasifikasi). Klik sampel ketiga, [lungaca2721.jpeg](histovision/public/samples/lungaca2721.jpeg), pilih **Ensemble**, lalu tekan **Analisis Citra**. Coba ganti tab model pada bagian Grad-CAM untuk membandingkan kedua peta.

### Satu citra, dua peta Grad-CAM

Kedua model memilih **adenokarsinoma paru-paru** (`lung_aca`). Skor ensemble untuk kelas ini mencapai **99,25%**. Tabel berikut menampilkan peta dari masing-masing model saat dijalankan sendiri.

<table>
  <thead>
    <tr>
      <th rowspan="2">Input model<br>224 × 224</th>
      <th colspan="2">ResNet50 · 99,97%</th>
      <th colspan="2">MobileNetV2 · 98,53%</th>
    </tr>
    <tr><th>Peta panas</th><th>Gabungan</th><th>Peta panas</th><th>Gabungan</th></tr>
  </thead>
  <tbody>
    <tr>
      <td><img src="assets/readme/input.png" width="160" alt="Citra lungaca2721 setelah diubah ukurannya"></td>
      <td><img src="assets/readme/resnet50-heatmap.png" width="160" alt="Peta panas ResNet50 untuk lung_aca"></td>
      <td><img src="assets/readme/resnet50-overlay.png" width="160" alt="Gabungan citra dan Grad-CAM ResNet50"></td>
      <td><img src="assets/readme/mobilenetv2-heatmap.png" width="160" alt="Peta panas MobileNetV2 untuk lung_aca"></td>
      <td><img src="assets/readme/mobilenetv2-overlay.png" width="160" alt="Gabungan citra dan Grad-CAM MobileNetV2"></td>
    </tr>
  </tbody>
</table>

Warna hangat menandai area yang memberi kontribusi positif lebih kuat terhadap skor kelas terpilih. Setiap peta memiliki skala relatif sendiri. Merah pada satu peta tidak berarti model itu lebih yakin. Gambar gabungan menampilkan peta dengan opasitas 40% agar struktur jaringan tetap terlihat.

<details>
<summary><strong>Lihat hasil lengkap di aplikasi dan cara mengunduhnya</strong></summary>

![Halaman klasifikasi dengan pratinjau sampel, hasil ensemble, Grad-CAM dan probabilitas lima kelas](assets/readme/klasifikasi.png)

- Klik citra input, peta panas, atau gambar gabungan untuk memperbesar dan menyimpan PNG.
- Pilih **Unduh Hasil** untuk membuat PDF di browser. Centang **Sertakan citra dan Grad-CAM dalam PDF** jika ingin menambahkan gambar.
- Untuk citra sendiri, gunakan JPEG atau PNG statis tanpa identitas pasien, maksimal 5 MB dan 4.096 piksel per sisi. Aplikasi memproses unggahan sementara tanpa menyimpan salinan permanen.

</details>

## Hasil pengujian

Klik nama model untuk membuka laporan per kelas. Presisi, recall, dan F1 di bawah menggunakan rata-rata makro sehingga setiap kelas memiliki bobot yang sama.

| Model | Akurasi | Presisi | Recall | F1 | Salah |
| :--- | ---: | ---: | ---: | ---: | ---: |
| [ResNet50](reports/classification_report_ResNet50.csv) | 99,92% | 99,92% | 99,92% | 99,92% | 3 |
| [MobileNetV2](reports/classification_report_MobileNetV2.csv) | 99,07% | 99,09% | 99,07% | 99,07% | 33 |
| [**Ensemble**](reports/classification_report_Ensemble.csv) | **99,94%** | **99,94%** | **99,94%** | **99,94%** | **2** |

**ResNet50** mencatat akurasi tertinggi di antara model tunggal, yaitu 99,92% seperti yang tampil di beranda. **MobileNetV2** hanya membutuhkan 21,9 MB. Menjalankan keduanya memberi satu prediksi benar tambahan dibandingkan ResNet50 pada keseluruhan data uji.

<details>
<summary><strong>Bandingkan ukuran, waktu pelatihan, dan inferensi</strong></summary>

| Model | Parameter | Ukuran | Pelatihan | Inferensi per citra |
| :--- | ---: | ---: | ---: | ---: |
| ResNet50 | 23.597.957 | 210,8 MB | 17,1 menit | 6,48 ms |
| MobileNetV2 | 2.264.389 | 21,9 MB | 7,4 menit | 4,83 ms |
| Ensemble | 25.862.346 | 232,7 MB | 24,5 menit | 11,31 ms |

Angka ensemble merupakan penjumlahan biaya kedua model. Notebook mengukur inferensi secara berkelompok. Waktu untuk satu unggahan di aplikasi dapat berbeda sesuai perangkat dan beban kerja.

[Lihat data perbandingan](reports/perbandingan_model.csv) · [Baca ringkasan eksperimen](reports/ringkasan.json)

</details>

### Ketika model berbeda pendapat

Ensemble memperbaiki ketiga kesalahan ResNet50, tetapi keliru pada [dua citra lain](reports/misclassified.csv) yang sebelumnya diprediksi benar oleh ResNet50. Keduanya, `lungaca3136.jpeg` dan `lungaca1913.jpeg`, berlabel adenokarsinoma paru-paru (`lung_aca`) dan diprediksi sebagai karsinoma sel skuamosa (`lung_scc`). Grafik berikut memperlihatkan hasil inferensi ulang untuk citra pertama.

![Pada lungaca3136.jpeg, ResNet50 memberi 85,04% untuk lung_aca, MobileNetV2 memberi 98,31% untuk lung_scc, dan ensemble memilih lung_scc dengan 56,63%](assets/readme/lungaca3136.svg)

ResNet50 memberi skor **85,04%** untuk `lung_aca`, sedangkan MobileNetV2 hanya memberi **1,68%**. Rata-ratanya menjadi **43,36%**, di bawah skor `lung_scc` sebesar **56,63%**. Selisih keyakinan kedua model inilah yang mengubah pilihan kelas.

<details>
<summary><strong>Galeri eksperimen · confusion matrix, kurva pelatihan, ROC, dan t-SNE</strong></summary>

<p align="center">
  <img src="figures/cm_Ensemble.png" width="620" alt="Matriks kebingungan ensemble dengan dua kesalahan lung_aca menjadi lung_scc">
</p>

| Analisis | Visualisasi dari notebook |
| :--- | :--- |
| Pelatihan | [ResNet50](figures/kurva_ResNet50.png) · [MobileNetV2](figures/kurva_MobileNetV2.png) |
| Evaluasi | [F1 per kelas](figures/12_f1_per_kelas.png) · [Kurva ROC](figures/13_roc_curve.png) · [Distribusi keyakinan](figures/14_distribusi_confidence.png) |
| Representasi fitur | [Proyeksi t-SNE](figures/15_tsne_fitur.png) · [Grad-CAM lima kelas](figures/16_gradcam_perbandingan.png) |
| Kesalahan model tunggal | [ResNet50](figures/salah_prediksi_ResNet50.png) · [MobileNetV2](figures/salah_prediksi_MobileNetV2.png) |

[Jelajahi seluruh 21 visualisasi](figures/)

</details>

## Dataset

[LC25000](https://www.kaggle.com/datasets/andrewmvd/lung-and-colon-cancer-histopathological-images) dari Borkowski dkk. berisi 25.000 citra JPEG RGB berukuran 768 × 768 piksel. Setelah 1.280 duplikat identik disisihkan berdasarkan MD5, tersisa **23.720 citra**. Pembagian berstrata menggunakan rasio 70% latih, 15% validasi, dan 15% uji dengan `seed=42`.

| Sampel | [Kode kelas](models/class_names.json) | Jaringan | Latih | Validasi | Uji |
| :---: | :--- | :--- | ---: | ---: | ---: |
| <img src="histovision/public/samples/colonca439.jpeg" alt="colon_aca" width="54"> | `colon_aca` | Adenokarsinoma usus besar | 3.327 | 713 | 713 |
| <img src="histovision/public/samples/colonn133.jpeg" alt="colon_n" width="54"> | `colon_n` | Jaringan usus besar jinak | 3.340 | 716 | 716 |
| <img src="histovision/public/samples/lungaca2721.jpeg" alt="lung_aca" width="54"> | `lung_aca` | Adenokarsinoma paru-paru | 3.309 | 709 | 709 |
| <img src="histovision/public/samples/lungn1922.jpeg" alt="lung_n" width="54"> | `lung_n` | Jaringan paru-paru jinak | 3.321 | 711 | 712 |
| <img src="histovision/public/samples/lungscc1267.jpeg" alt="lung_scc" width="54"> | `lung_scc` | Karsinoma sel skuamosa paru-paru | 3.307 | 709 | 708 |
| | | **Total** | **16.604** | **3.558** | **3.558** |

> **Cara membaca akurasi** — LC25000 dikembangkan dari 1.250 citra asli melalui augmentasi. Pemeriksaan MD5 menghapus berkas identik, tetapi varian dari citra asal yang sama masih bisa tersebar di beberapa subset. Akurasi uji internal belum membuktikan kinerja pada pasien atau laboratorium baru.

## Metode

```mermaid
flowchart LR
    A["Citra RGB"] --> B["224 × 224"]
    B --> C["ResNet50"]
    B --> D["MobileNetV2"]
    C --> E["Rata-rata probabilitas"]
    D --> E
    E --> F["Kelas terpilih"]
    F --> G["Grad-CAM per model"]
    style C fill:#ccfbf1,stroke:#0d9488,color:#134e4a
    style D fill:#ede9fe,stroke:#8b5cf6,color:#4c1d95
    style F fill:#102e41,stroke:#14b8a6,color:#ffffff
```

1. **Prapemrosesan.** TensorFlow [mengubah ukuran citra](figures/08_tahapan_preprocessing.png) dengan interpolasi bilinear. Input tetap `float32` berskala 0–255. Di dalam model, ResNet50 mengubah RGB ke BGR dan mengurangi rerata ImageNet, sedangkan MobileNetV2 memetakan nilai ke rentang −1 hingga 1.
2. **Pelatihan.** Kedua backbone memakai bobot awal ImageNet, diikuti *global average pooling*, dropout 0,3 dan lapisan softmax lima kelas. Notebook membekukan backbone selama 8 epoch, lalu menyetel 30 lapisan terakhir selama 6 epoch. Adam memakai laju belajar 0,001 dan 0,00001 untuk masing-masing tahap dengan ukuran batch 32.
3. **Ensemble.** Untuk setiap kelas, aplikasi menghitung `(skor ResNet50 + skor MobileNetV2) / 2` sebelum pembulatan. Kelas dengan skor rata-rata tertinggi menjadi prediksi. Mode ini menggunakan kedua [model terlatih](models/) tanpa berkas model ketiga.
4. **Grad-CAM.** Aplikasi menghitung gradien skor kelas terpilih terhadap aktivasi `conv5_block3_out` pada ResNet50 dan `out_relu` pada MobileNetV2. Dalam mode ensemble, kedua peta menjelaskan kelas pemenang yang sama. Peta ini tidak menentukan batas lesi.

[Notebook pelatihan dan evaluasi](UAP%20ML-Klasifikasi%20Citra%20Hispatologi.ipynb) · [Implementasi inferensi](histovision/inference/) · [Antarmuka Blade](histovision/resources/views/) · [Rute Laravel](histovision/routes/web.php)

## Instalasi

Aplikasi memakai **Laravel 12** untuk antarmuka dan validasi unggahan, serta **FastAPI** untuk inferensi TensorFlow/Keras. Perintah berikut menggunakan PowerShell di Windows. Siapkan Git LFS, PHP 8.2+, Composer 2, Node.js 22 atau 24 dengan npm, serta Python 64-bit versi 3.11 atau 3.12.

### 1. Unduh proyek dan bobot model

```powershell
git lfs install
git clone https://github.com/dafanusa/Klasifikasi-Hispatologi.git
Set-Location Klasifikasi-Hispatologi
git lfs pull
git lfs ls-files
```

Jika proyek sudah ada, jalankan dua perintah terakhir dari root repositori setelah mengaktifkan Git LFS. Pastikan `models/ResNet50.keras` dan `models/MobileNetV2.keras` sudah diunduh. Kelima sampel demo tersedia di [public/samples](histovision/public/samples/) sehingga kamu bisa mencoba klasifikasi tanpa mengunduh seluruh dataset.

### 2. Siapkan aplikasi satu kali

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
```

### 3. Jalankan website

Dari folder `histovision`, cukup jalankan perintah ini setiap kali membuka aplikasi.

```powershell
php artisan serve
```

Artisan menjalankan FastAPI secara otomatis. Tunggu pesan **Grad-CAM aktif**, lalu buka [beranda](http://127.0.0.1:8000) atau [halaman klasifikasi](http://127.0.0.1:8000/klasifikasi). Tekan `Ctrl+C` untuk berhenti. Konfigurasi bawaan menggunakan sesi dan cache berbasis berkas sehingga tidak perlu migrasi database.

<details>
<summary><strong>Jika model, tampilan, atau Grad-CAM belum muncul</strong></summary>

- **Model gagal dimuat** — Jalankan `git lfs pull` di root, lalu periksa ukuran kedua berkas `.keras`. Berkas berukuran beberapa ratus byte masih berupa penunjuk Git LFS.
- **Grad-CAM belum tersedia** — Periksa alamat FastAPI di terminal dan [status layanan pada port bawaan](http://127.0.0.1:8001/health). Pastikan [dependensi Python](histovision/requirements.txt) terpasang di `histovision/.venv`, lalu jalankan ulang Artisan.
- **Tampilan belum diperbarui** — Jalankan `npm.cmd run build` di folder `histovision` setelah mengubah CSS, JavaScript, atau kelas Tailwind di Blade.

[Panduan teknis aplikasi](histovision/README.md) membahas konfigurasi port, pemilihan interpreter Python, batas unggahan, dan cara menjalankan kedua layanan secara terpisah.

</details>

## Verifikasi

Jalankan pengujian Laravel dari folder `histovision` untuk memeriksa halaman, laporan, validasi unggahan, dan penanganan gangguan layanan.

```powershell
php artisan test
```

Untuk mencocokkan hasil aplikasi dengan notebook, biarkan website berjalan dan buka terminal kedua di folder yang sama. Pengujian tambahan ini memerlukan `data/split_test.csv`, citra uji lokal, dan [laporan prediksi](reports/). Folder `data/` dikecualikan dari Git.

```powershell
.\.venv\Scripts\python.exe tests/verify_notebook.py
```

[Skrip verifikasi](histovision/tests/verify_notebook.py) membandingkan 7 citra × 3 mode dengan hasil notebook. Skrip memeriksa label, skor dengan toleransi absolut 0,0001, rata-rata probabilitas ensemble, serta isi PNG Grad-CAM.

---

Link Website : https://histovision.arthabuanaprimacoal.com/
---

<p align="center">
  <strong>Rizqullah Atsir Dafa Childyasa Nusa</strong><br>
  UAP Praktikum Machine Learning · Laboratorium Informatika<br>
  Universitas Muhammadiyah Malang
</p>
