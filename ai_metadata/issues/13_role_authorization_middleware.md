# Instruksi Implementasi Middleware Hak Akses User (Role Authorization)

Tolong implementasikan sistem otorisasi (Role-Based Access Control) melalui Middleware pada project backend Laravel. Terdapat dua role utama: **Karyawan (Kasir)** dan **Owner (Manajer)**. Terapkan batasan akses endpoint API berdasarkan rincian berikut:

## 🟢 1. Fitur yang Bisa Diakses Karyawan & Owner (Operasional Harian)
Karyawan (Kasir) bertugas murni untuk operasional penjualan dan pelayanan pelanggan. Pastikan endpoint-endpoint terkait fitur ini dapat diakses oleh role `Karyawan` maupun `Owner`.

**Instruksi:**
- **Modul POS (Point of Sales):** 
  - Izinkan akses untuk endpoint pencarian barang, penambahan barang ke keranjang, dan proses Checkout.
  - Izinkan akses ke endpoint pemilihan metode pembayaran serta pencetakan/cetak ulang struk.
- **Modul Inventory (Hanya Lihat / Read-Only):**
  - Izinkan akses (hanya method `GET`) untuk melihat daftar stok dan sisa stok barang (dibutuhkan untuk menjawab pertanyaan pelanggan).
- **Modul Mitra (Hanya Pelanggan):**
  - Izinkan akses untuk melihat daftar pelanggan (Customer) dan endpoint penambahan pelanggan baru saat proses checkout.
- **Riwayat Transaksi (Dibatasi):**
  - Izinkan akses melihat riwayat transaksi. 
  - **Saran Implementasi:** Di level Controller atau Global Scope, batasi data transaksi yang dikembalikan agar Karyawan hanya bisa melihat riwayat transaksi pada *hari itu saja* atau *pada shift mereka bekerja*, guna membatasi akses berlebih namun tetap mendukung kebutuhan cetak ulang struk.

## 🔴 2. Fitur Eksklusif HANYA untuk Owner (Manajerial & Rahasia)
Fitur-fitur ini sangat rawan jika diberikan kepada karyawan biasa karena menyangkut data sensitif (keuntungan, harga modal) dan integritas data stok. Terapkan Middleware agar endpoint-endpoint ini **HANYA** bisa diakses oleh role `Owner`. Jika `Karyawan` mencoba mengakses, kembalikan response HTTP `403 Forbidden`.

**Instruksi:**
- **Modul Dashboard & Laporan (Reports):**
  - Blokir akses Karyawan ke endpoint yang menampilkan omzet bulanan, total keuntungan, grafik penjualan, laporan keuangan (Hutang, Piutang, Pembayaran Tempo), dan ekspor laporan ke PDF.
  - *Alasan:* Data laba dan arus kas adalah rahasia dapur perusahaan.
- **Manajemen Master Data:**
  - Hanya izinkan Owner untuk endpoint menambah (`POST`), mengubah (`PUT/PATCH`), atau menghapus (`DELETE`) Barang (Item), Kategori, dan Satuan.
  - Hal yang sama berlaku untuk pengaturan Skema Harga (Pricelists).
  - *Alasan:* Mencegah Karyawan iseng menurunkan harga jual untuk temannya sendiri atau menghapus jejak barang.
- **Manajemen Stok Lanjutan (Inventory - Inbound & Adjustment):**
  - Blokir Karyawan dari endpoint Pencatatan Stok Masuk (Inbound / Kulakan) dan Penyesuaian Stok (Stock Opname / Adjustment).
  - *Alasan:* Ini adalah titik kecurangan paling sering terjadi. Mencegah kasir mengambil barang secara fisik lalu mengurangi stok di aplikasi secara diam-diam.
- **Pengaturan Sistem (Settings):**
  - Hanya izinkan Owner untuk mengakses manajemen Karyawan (menambah/mengubah password karyawan lain) dan manajemen Cabang (Outlet).
- **Manajemen Supplier:**
  - Hanya izinkan Owner untuk melihat dan mengubah data pemasok (Supplier).

## 🟡 3. Fitur "Abu-abu" (Perlu Konfigurasi / Kebijakan Toko)
Fitur ini membutuhkan otorisasi khusus (validasi PIN Owner) jika Kasir ingin menggunakannya.

**Instruksi:**
- **Memberikan Diskon Manual:** 
  - Kasir tidak boleh memberikan diskon bebas. Terapkan batasan di backend (misal max diskon 5%).
  - Jika request diskon dari Kasir melebihi batas, backend harus memvalidasi adanya otorisasi (PIN Owner) pada request payload, atau tolak dengan error yang memicu pop-up PIN di sisi Frontend.
- **Void / Pembatalan Transaksi:** 
  - Endpoint pembatalan (Void) transaksi yang sudah dibayar dan mengembalikan stok harus divalidasi dengan otorisasi PIN Owner.
  - *Alasan:* Mencegah kasir mengklaim transaksi batal, padahal barang telah keluar, lalu uangnya dimasukkan ke kantong pribadi.
- **B2B Sales (Penjualan Grosir/Tempo):** 
  - Endpoint pembuatan transaksi dengan status hutang/tempo ke pelanggan grosir wajib memvalidasi izin (hanya Owner atau otorisasi PIN Owner) sebelum disetujui.

## Catatan:
- Pastikan menggunakan penamaan middleware yang intuitif (misal: `middleware('role:owner')`) pada `routes/api.php`.
- Pastikan response API untuk request yang tidak terotorisasi diformat seragam (contoh: `{"message": "Forbidden", "status": 403}`) agar aplikasi Flutter dapat menangkap exception tersebut dengan benar menggunakan `SafeControllerMixin`.
