# PanganKoe
PHP native + MySQLi (XAMPP), HTML/CSS/JS tanpa framework.

## Menjalankan
1. Salin folder ini ke `htdocs/pangankoe`, nyalakan Apache dan MySQL.
2. phpMyAdmin: impor `database.sql` (membuat database `pangankoe`, resep, bahan, dan akun admin).
3. Buka `http://localhost/pangankoe/`. Admin: `admin@pangankoe.id` / `admin123` (segera ganti).
4. Opsional chat AI penuh (Gemini): buat key gratis di https://aistudio.google.com/apikey, lalu salin `includes/config.local.example.php` menjadi `includes/config.local.php` dan isi key-nya. Restart Apache tidak perlu. Tanpa key, chat memakai jawaban lokal. Key juga bisa ditempel per-pengguna di panel "Pengaturan API Key AI" (tersimpan di browser saja).

## Struktur dan pembagian tugas
```
includes/  config (+config.local.php rahasia, cacert.pem untuk SSL cURL), db (helper prepared statement), auth, helpers, header, footer     A
           mealplan_lib (generator + belanja)  C | ai (cURL)  D | admin_nav  E
register.php login.php logout.php dashboard.php                                      A
members.php preferences.php calculator.php                                           B
mealplan.php shopping.php                                                            C
report.php chat.php                                                                  D
admin/ index recipes ingredients users   assets/ css, js, img, fonts                 E
docs/  ERD, Page Map, Flowchart   database.sql
```

## Asumsi (mohon disahkan tim)
- Budget (Rp 300rb-2jt) berlaku untuk plan 7 hari seluruh keluarga; biaya = harga resep per porsi x jumlah anggota.
- Target kalori = rata-rata kebutuhan anggota (BMR Mifflin-St Jeor x faktor aktivitas); bila kosong 2000 kkal.
- Nilai gizi dan harga resep seed adalah estimasi; harga resep dihitung otomatis dari bahan (dibulatkan ke Rp 500).
- Alergi "kacang" hanya memfilter bahan bertanda kacang tanah, bukan kacang hijau.
- Chat: kuota 10 per hari dihitung dari chat yang berhasil dijawab; kegagalan API tidak memotong kuota.
- Proyek React/Express sebelumnya tidak dibawa; aset (logo, maskot, font) dan tema warna dipakai ulang.
