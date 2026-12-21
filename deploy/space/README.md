---
title: HistoVision API
emoji: 🔬
colorFrom: blue
colorTo: green
sdk: docker
app_port: 7860
models:
  - Rizqullah22/Histovision_Models
---

# HistoVision API

Layanan klasifikasi untuk demonstrasi HistoVision. Gunakan Space privat.
Tambahkan secret `INFERENCE_API_KEY` dari konfigurasi Laravel sebelum menjalankan Space.
Jangan unggah file konfigurasi Laravel ke repositori ini.

Saat build, `fetch_models.py` mengunduh bobot yang belum tersedia dari
[Histovision_Models](https://huggingface.co/Rizqullah22/Histovision_Models)
dan memeriksa SHA-256 sebelum menyimpan berkas. Repositori model publik
dapat diakses tanpa token. Gambar hanya diproses oleh FastAPI di Space.

`GET /health` menampilkan model yang siap. Laravel mengirim citra JPEG atau PNG
melalui `POST /predict/{mode}` dengan header `X-Inference-Key`.
Mode yang tersedia adalah ResNet50, MobileNetV2 dan Ensemble.
Gunakan sampel pendidikan tanpa identitas pasien.
