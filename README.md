# 💼 Penilaian Karyawan Metode VIKOR

Aplikasi berbasis PHP untuk membantu proses penilaian dan pengambilan keputusan karyawan terbaik menggunakan metode **VIKOR** (VIseKriterijumska Optimizacija I Kompromisno Resenje). Dikembangkan untuk mempermudah HR dalam melakukan seleksi karyawan secara objektif dan terukur.

---

## ✨ Fitur Utama

- **Manajemen Karyawan**  
  CRUD data karyawan secara mudah.

- **Manajemen Kriteria Penilaian**  
  Tambah, edit, dan hapus kriteria serta bobot penilaian.

- **Perhitungan Metode VIKOR Otomatis**  
  Sistem menghitung dan menampilkan hasil ranking secara real-time.

- **Dashboard Statistik**  
  Visualisasi hasil penilaian dan performa karyawan.

- **Autentikasi Login**  
  Sistem login untuk menjaga keamanan data.

---

## 🖼️ Preview

![dashboard screenshot](assets/dashboard-example.png)

---

## 🚀 Cara Instalasi

1. **Clone repository ini**
    ```bash
    git clone https://github.com/username/nama-repo.git
    cd nama-repo
    ```

2. **Copy file konfigurasi contoh**
    ```bash
    cp config.sample.php config.php
    ```
    Edit konfigurasi database di `config.php` sesuai dengan environment kamu.

3. **Import Database**  
    Import file SQL yang tersedia ke MySQL.
    ```bash
    phpmyadmin / mysql -u root -p < database.sql
    ```

4. **Jalankan aplikasi**  
    Pastikan server Apache & MySQL berjalan, lalu akses aplikasi di browser:
    ```
    http://localhost/nama-repo/
    ```

---

## 🔑 Kredensial Demo

| Username | Password  |
|----------|-----------|
| admin    | admin123  |

---


---

## 📚 Teknologi

- PHP 7.x / 8.x
- MySQL
- HTML, CSS, JavaScript

---

## 📌 Referensi

- [Metode VIKOR - Wikipedia](https://id.wikipedia.org/wiki/Metode_VIKOR)
- [PHP Official Docs](https://www.php.net/manual/en/)

---

## 🙏 Kontribusi

Pull request & issue sangat terbuka untuk pengembangan aplikasi ini.  
Jangan lupa **star** repositori jika aplikasi ini bermanfaat!

---

© 2025 |Ichi


