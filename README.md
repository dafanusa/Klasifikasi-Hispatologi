# Sistem Klasifikasi Citra Histopatologi Kanker Paru-Paru dan Usus Besar Berbasis Web Menggunakan Model ResNet50 dan MobileNetV2

![Python](https://img.shields.io/badge/Python-3.10+-3776AB?style=for-the-badge&logo=python&logoColor=white)
![TensorFlow](https://img.shields.io/badge/TensorFlow-Keras-FF6F00?style=for-the-badge&logo=tensorflow&logoColor=white)
![ResNet50](https://img.shields.io/badge/Model-ResNet50-0EA5E9?style=for-the-badge)
![MobileNetV2](https://img.shields.io/badge/Model-MobileNetV2-10B981?style=for-the-badge)
![Dataset](https://img.shields.io/badge/Dataset-LC25000%20(25k%20Images)-8B5CF6?style=for-the-badge)

Aplikasi web untuk mengklasifikasikan citra histopatologi jaringan paru-paru (*lung*) dan usus besar (*colon*) ke dalam 5 kelas menggunakan arsitektur Deep Learning **ResNet50** dan **MobileNetV2**.

---

## Fitur Utama

- **Pilihan Mode Inferensi**: Jalankan prediksi menggunakan model **ResNet50**, **MobileNetV2**, atau **Bandingkan Keduanya** secara berdampingan.
- **Input Fleksibel**: Unggah citra histopatologi (`.jpg`, `.jpeg`, `.png`) atau pilih sampel langsung dari folder `data/` lokal.
- **Visualisasi Probabilitas**: Menampilkan label diagnosis medis, status jaringan (*Normal/Jinak* atau *Ganas*), tingkat keyakinan (*confidence score*), waktu inferensi (`ms`), serta grafik distribusi probabilitas 5 kelas menggunakan Plotly.
- **Dukungan Bobot Model Terlatih**: Otomatis mendeteksi file model `.keras` atau `.h5` di folder `models/`, atau unggah langsung melalui sidebar aplikasi.

---

## Dataset

Proyek ini menggunakan dataset citra histopatologi **LC25000** (*Lung and Colon Cancer Histopathological Images*) yang terdiri dari **25.000 citra** berukuran `768 × 768` piksel (RGB JPEG) dan terbagi merata ke dalam 5 kelas (masing-masing 5.000 citra):

<p align="center">
  <img src="assets/dataset_samples.png" alt="Sampel Citra Dataset Histopatologi LC25000" width="100%" />
</p>

| Kode Kelas | Nama Diagnosis | Organ | Status | Jumlah Citra |
| :--- | :--- | :--- | :--- | :---: |
| `colon_aca` | Adenokarsinoma Usus Besar | Usus Besar | Ganas (*Malignant*) | 5.000 |
| `colon_n` | Jaringan Usus Besar Normal | Usus Besar | Normal / Jinak (*Benign*) | 5.000 |
| `lung_aca` | Adenokarsinoma Paru-Paru | Paru-Paru | Ganas (*Malignant*) | 5.000 |
| `lung_n` | Jaringan Paru-Paru Normal | Paru-Paru | Normal / Jinak (*Benign*) | 5.000 |
| `lung_scc` | Karsinoma Sel Skuamosa Paru-Paru | Paru-Paru | Ganas (*Malignant*) | 5.000 |

> **Catatan Repository (`.gitignore`)**: Folder `data/` dan arsip `lung_colon_image_set.zip` sudah dikecualikan di dalam file `.gitignore` agar dataset berukuran besar tidak ikut ter-push ke Git/GitHub.

---

## Struktur Direktori

```text
klasifikasi_citra_hispatologi/
├── assets/
│   └── dataset_samples.png      # Pratinjau sampel 5 kelas dataset LC25000
├── data/                        # Dataset LC25000 (diabaikan oleh .gitignore)
│   ├── colon_aca/
│   ├── colon_n/
│   ├── lung_aca/
│   ├── lung_n/
│   └── lung_scc/
├── models/                      # Opsional: simpan bobot model terlatih (.keras / .h5)
├── src/
│   └── app.py                   # Entry point aplikasi web (siap diimplementasikan)
├── .gitignore                   # Pengecualian dataset, cache Python, dan file sementara
└── README.md                    # Dokumentasi proyek
```

---

## Arsitektur Model

1. **ResNet50**
   - Menggunakan *residual learning* (skip connection) dengan 50 lapisan untuk menangkap fitur morfologi sel jaringan yang kompleks dan mengurangi masalah *vanishing gradient*.
2. **MobileNetV2**
   - Menggunakan *depthwise separable convolution* dan *inverted residual block* sehingga memiliki jumlah parameter lebih kecil serta waktu inferensi lebih cepat dan ringan.

---

## Instalasi dan Persiapan

1. **Clone repository** (jika sudah diunggah ke Git):
   ```bash
   git clone <url-repository-anda>
   cd klasifikasi_citra_hispatologi
   ```

2. **Siapkan environment Python** (disarankan Python 3.10+) dan instal dependensi utama:
   ```bash
   pip install streamlit tensorflow pillow numpy pandas plotly
   ```

3. **Siapkan model terlatih (opsional untuk inferensi terkalibrasi)**:
   Letakkan file model hasil training (`.keras` atau `.h5`) ke dalam folder `models/` dengan salah satu nama berikut:
   - ResNet50: `resnet50_histopatologi.keras`, `resnet50_histopatologi.h5`, `resnet50_model.keras`, `resnet50_model.h5`, `resnet50.keras`, atau `resnet50.h5`
   - MobileNetV2: `mobilenetv2_histopatologi.keras`, `mobilenetv2_histopatologi.h5`, `mobilenetv2_model.keras`, `mobilenetv2_model.h5`, `mobilenetv2.keras`, atau `mobilenetv2.h5`

   > Jika file model belum tersedia di folder `models/`, aplikasi tetap dapat dijalankan dalam **mode preview arsitektur** atau Anda dapat mengunggah file `.keras`/`.h5` langsung dari sidebar aplikasi.

---

## Cara Menjalankan Aplikasi Web

Jalankan perintah berikut dari root direktori proyek:

```bash
streamlit run src/app.py
```

Setelah dijalankan, buka browser ke alamat lokal yang ditampilkan oleh Streamlit (umumnya `http://localhost:8501`).

---

## Penafian (*Disclaimer*)

Sistem ini dikembangkan untuk tujuan penelitian, praktikum, dan pembelajaran akademik. Hasil klasifikasi tidak dimaksudkan untuk menggantikan diagnosis medis profesional oleh dokter atau ahli patologi anatomi.
