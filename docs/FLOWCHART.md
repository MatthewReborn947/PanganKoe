# Flowchart Meal Planner (Dokumen C)
```mermaid
flowchart TD
  A[User klik Buat Meal Plan] --> B[Ambil anggota, diet, alergi, budget]
  B --> C[Filter resep: diet dan alergi]
  C --> D{Tiap jenis makan punya resep?}
  D -- Tidak --> E[Tampilkan pesan error]
  D -- Ya --> F[Untuk 7 hari x 4 waktu makan: skor kalori, harga, pengulangan]
  F --> G[Pilih skor terendah]
  G --> H[Simpan plan dan item dalam transaksi]
  H --> I[Tampilkan plan, tandai selesai]
  I --> J[Daftar belanja = jumlah bahan x porsi]
  I --> K[Laporan gizi dari item selesai]
```
