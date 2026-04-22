# Instruksi Perbaikan Backend (Laravel - Kasir Jagat API)

## Daftar Masalah & Tujuan Perbaikan

### 1. Validasi Stok Minus Saat Checkout
**File Target:** Controller Checkout POS (misal: `PosController` atau `SalesOrderController`)
- **Masalah:** Saat proses *end-user testing*, aplikasi masih mengizinkan checkout meskipun stok barang sudah minus atau tidak mencukupi.
- **Instruksi:** Tambahkan validasi ketersediaan stok sebelum transaksi diproses. Tolak permintaan checkout dan kembalikan *response error* (misal: HTTP 400 atau 422 dengan pesan yang jelas) jika ada item yang quantity-nya melebihi stok yang tersedia.

### 2. Pencegahan Penjualan dengan Histori Stok Minus
**File Target:** Logic / Service Histori Transaksi dan Stok
- **Masalah:** Di histori, terekam pergerakan stok (*sale*) yang mengakibatkan stok menjadi minus, yang mana mustahil secara operasional.
- **Instruksi:** Perketat integritas data pada *database transactions*. Validasi kembali perhitungan akhir stok sebelum menyimpan log history. Cegah *insert* ke tabel histori jika *balance* akhir bernilai kurang dari nol.

### 3. Transaksi Tidak Muncul di Riwayat
**File Target:** API endpoint riwayat pesanan/transaksi
- **Masalah:** Transaksi yang dilakukan di POS tidak dimunculkan saat aplikasi mengambil data riwayat transaksi.
- **Instruksi:** Periksa query Eloquent pada method yang melayani endpoint *Order History*. Pastikan tidak ada kesalahan pada relasi, kriteria *filter*, atau *where clause* yang menyebabkan data transaksi baru tidak terambil.

### 4. Stok Tidak Berkurang Setelah Checkout
**File Target:** Logic pengurangan stok di proses Checkout
- **Masalah:** Setelah checkout sukses, histori masuk namun nominal stok barang di *inventory* tidak berkurang secara riil.
- **Instruksi:** Perbaiki proses pembaruan (pengurangan) stok utama. Pastikan terdapat logika untuk mengurangi stok di tabel `inventory` atau `products` (misalnya menggunakan metode `decrement()`) yang dieksekusi bersamaan dengan suksesnya proses checkout. Gunakan `DB::transaction` untuk menjaga integritas data.

### 5. Cek & Implementasi Endpoint Piutang / Hutang
**File Target:** Controller Laporan Keuangan (Reports)
- **Masalah:** Frontend membutuhkan data Laporan Hutang dan Piutang.
- **Instruksi:** Periksa apakah endpoint yang merangkum data Piutang dan Hutang sudah dibuat. Jika belum, buatkan API endpoint yang mengalkulasi, merangkum, dan mengembalikan riwayat piutang dan hutang berdasarkan transaksi pelanggan/supplier.

### 6. Relasi Tenant dan User (Satu-ke-Satu)
**File Target:** `app/Modules/Core/Models/Tenant.php`
- **Masalah:** Aturan bisnis menetapkan bahwa satu akun user dengan role tenant hanya memiliki satu tenant (bukan banyak).
- **Instruksi:** Tambahkan relasi `hasOne` ke model `User` di dalam model `Tenant` untuk merepresentasikan hubungan ini.
  ```php
  public function user()
  {
      return $this->hasOne(User::class);
  }
  ```
  Pastikan validasi lain di backend juga mengacu pada limitasi 1 user = 1 tenant ini.
