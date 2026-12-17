<?php

// File stem => [category, title, interpretation from the notebook].
return [
    'cm_Ensemble' => ['Matriks konfusi', 'Matriks konfusi ensemble', 'Dua dari 709 citra lung_aca diprediksi sebagai lung_scc. Empat kelas lainnya dikenali seluruhnya.'],
    'kurva_ResNet50' => ['Pelatihan', 'Akurasi dan loss ResNet50', 'Loss validasi naik saat fine-tuning dimulai, lalu turun hingga 0,0075 pada epoch terakhir.'],
    '15_tsne_fitur' => ['Interpretasi', 'Peta fitur t-SNE', 'Proyeksi fitur Global Average Pooling dari 1.500 citra uji memperlihatkan pengelompokan lima kelas.'],
    'cm_ResNet50' => ['Matriks konfusi', 'Matriks konfusi ResNet50', 'Ada tiga kesalahan, masing-masing satu pada colon_n, lung_aca, dan lung_scc.'],
    'cm_MobileNetV2' => ['Matriks konfusi', 'Matriks konfusi MobileNetV2', 'Dari 33 kesalahan, 25 merupakan citra lung_aca yang masuk kelas lung_scc.'],
    'kurva_MobileNetV2' => ['Pelatihan', 'Akurasi dan loss MobileNetV2', 'Akurasi latih sempat turun di awal fine-tuning. Akurasi validasi akhir mencapai 99,21%.'],
    '11_perbandingan_model' => ['Performa', 'Performa dan efisiensi', 'ResNet50 unggul pada F1 makro di antara model tunggal. MobileNetV2 lebih kecil dan lebih cepat pada pengujian notebook.'],
    '12_f1_per_kelas' => ['Performa', 'Skor F1 per kelas', 'Selisih F1 paling terlihat pada kelas lung_aca dan lung_scc. Ketiga metode mencapai F1 sebesar 1 pada lung_n.'],
    '13_roc_curve' => ['Performa', 'Kurva ROC per kelas', 'Setiap kelas dibandingkan dengan empat kelas lainnya menggunakan metode one-vs-rest pada dua model tunggal.'],
    '14_distribusi_confidence' => ['Performa', 'Distribusi keyakinan model', 'Histogram berskala logaritmik membedakan prediksi benar dan salah. Sebagian prediksi salah memiliki skor tinggi.'],
    '16_gradcam_perbandingan' => ['Interpretasi', 'Peta aktivasi Grad-CAM', 'Citra uji dari setiap kelas ditampilkan bersama peta aktivasi dan hasil tumpang tindih untuk kedua model.'],
    'salah_prediksi_ResNet50' => ['Interpretasi', 'Kesalahan ResNet50', 'Ketiga kesalahan dari 3.558 citra uji ditampilkan dengan kelas aktual dan hasil prediksi.'],
    'salah_prediksi_MobileNetV2' => ['Interpretasi', 'Kesalahan MobileNetV2', 'Delapan contoh pertama dari 33 kesalahan memperlihatkan pola jaringan yang sulit dibedakan oleh model.'],
    '01_distribusi_kelas' => ['Dataset', 'Distribusi kelas awal', 'Sebelum pembersihan, setiap kelas memiliki 5.000 citra. Tiga kelas paru-paru mencakup 60% dataset.'],
    '02_contoh_gambar' => ['Dataset', 'Sampel histopatologi', 'Lima contoh per kelas menunjukkan variasi warna dan pola jaringan paru-paru serta usus besar.'],
    '03_statistik_piksel' => ['Dataset', 'Kecerahan dan kontras', 'Statistik 300 sampel per kelas menunjukkan rerata kecerahan tertinggi pada colon_n.'],
    '04_histogram_warna' => ['Dataset', 'Histogram warna RGB', 'Distribusi intensitas tiap kanal dihitung dengan 64 interval untuk setiap kelas.'],
    '05_rata_rata_citra' => ['Dataset', 'Rerata citra per kelas', 'Rerata piksel pada resolusi 128 × 128 memperlihatkan perbedaan rona antarkelas.'],
    '06_korelasi_fitur' => ['Dataset', 'Korelasi fitur piksel', 'Kecerahan berkorelasi kuat dengan intensitas kanal hijau pada sampel eksplorasi.'],
    '07_distribusi_split' => ['Dataset', 'Distribusi data setelah pembersihan', 'Pembagian berstrata mempertahankan proporsi tiap kelas pada data latih, validasi, dan uji.'],
    '08_tahapan_preprocessing' => ['Dataset', 'Prapemrosesan citra', 'Perbandingan citra dan histogram sebelum dan sesudah perubahan ukuran serta normalisasi khusus tiap model.'],
];
