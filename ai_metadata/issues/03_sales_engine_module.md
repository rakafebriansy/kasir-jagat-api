Buatlah sebuah implementasi lengkap untuk **Module Sales Engine & Point of Sale (POS)** di dalam sistem Kasir Jagat (Laravel 11, Clean Architecture).

Setelah barang berada di gudang (dari Module Inventory), modul ini bertugas untuk mengubah barang tersebut menjadi **pendapatan (Revenue)**. Fokus utama *development* adalah **Kecepatan antarmuka kasir dan Fleksibilitas harga (Pricelist)** yang dioptimalkan untuk Toko Grosir maupun Retail/Kelontong.

### PEDOMAN WAJIB (Mengacu pada `fundamental.json`):
1. **Multi-Tenancy:** Setiap tabel wajib memiliki kolom `tenant_id` (`$table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete()`). *Inject* nilai ini secara otomatis via `auth()->user()->tenant_id`, JANGAN dari payload endpoint.
2. **Primary Key UUID:** Seluruh tabel menggunakan `$table->uuid('id')->primary();`. 
3. **Controller/Logic:** Implementasikan `try-catch` *hanya* untuk *database mutations* (Create, Update, Delete). Lakukan `Log::error(...)` pada *catch block* sebelum me-return error 500.
4. **Validasi:** Letakkan `$request->validate()` di **luar** blok `try-catch` agar otomatis tertangani oleh *Exception Handler* Laravel (Response 422).
5. **Bahasa:**
   - Semua *Swagger API Annotations* (@OA) beserta dokumentasinya **WAJIB** berbahasa **Inggris**.
   - Semua pesan respons JSON seperti 'message' / 'error' dll (404, 400, 500) **WAJIB** berbahasa **Indonesia**.
6. **Struktur Modul:** Tempatkan *Routes*, *Controllers*, *Models*, dan *Migrations* di dalam `app/Modules/Sales/...`. URL Prefix target: `/sales/...` (Laravel 11 otomatis menambahkan `/api`, jadi tidak perlu disematkan ulang di routing).
7. **Query Optimization:** Wajib menggunakan `DB::table(...)` dengan optimasi query (pilih kolom spesifik) untuk **seluruh operasi SELECT/READ** demi kecepatan. Model Eloquent murni HANYA digunakan untuk mutasi data (*Create*, *Update*, *Delete*).
8. **Unit Testing:** Wajib membuat *unit testing* (`tests/Feature/Sales/...`) untuk seluruh API *endpoint*. Pastikan 100% *success* dengan simulasi operasi sesungguhnya (bukan paslu).
9. **Seeders:** Wajib membuat Seeders terpisah per tabel di `app/Modules/Sales/database/seeders/...` dengan minimal 20 baris data yang mensimulasikan operasional transaksi POS harian.
10. **Implementasi ERD:** Kamu WAJIB menerangkan rancangan ERD pada *Implementation Plan* kamu secara mendetail namun *straightforward* sebelum membuat kodingannya. 

---

### FITUR UTAMA MODULE SALES (GROSIR & RETAIL):

**1. Pricelist Management (Pengaturan Harga Berjenjang)**
Kemampuan memberikan harga berbeda untuk jenis pelanggan atau member yang berbeda tanpa harus membuat item baru berkali-kali di Master Data.
- Mendukung pembedaan harga (contoh: Harga Normal vs Harga Member / Reseller).
- Relasikan penetapan harga ini, sehingga bila `customer_id` A berbelanja, sistem bisa secara otomatis menyesuaikan harga jual dari *Base Price* di Master Data menjadi harga *Reseller*.

**2. Point of Sale (POS) B2C - Super Cepat & *Touch Friendly***
Antarmuka transaksi harian yang digunakan oleh Kasir Toko Retail atau Kelontong.
- Didesain secara khusus untuk kecepatan. Endpoint backend berfungsi sebagai *wrapper action*.
- Sekali menekan "Bayar" di frontend, endpoint ini akan memproses secara instan di latar belakang: **Mengeksekusi Sales Order -> Mencatat Pembayaran Lunas (Paid) -> Men-trigger pengurangan fisik barang (Stock Movement OUT) dalam satu transaksi DB yang aman (atomic transaction)**.

**3. Sales Order B2B / Grosir (Pesanan Skala Besar)**
Pembuatan pesanan untuk klien grosir dari *back-office*.
- Mengakomodasi skema harga grosir dan manajemen diskon (diskon persentase atau nominal, baik per barang maupun global total nota).
- Terintegrasi dengan proses pengiriman/pengambilan barang terpisah (*Delivery Order/Fulfillment*), dan memungkinkan pembayaran termin atau belum lunas (Status tagihan Unpaid / Partial).

### TASK (TUGAS YANG HARUS DIKERJAKAN):
Berikan saya *Source Code* lengkap yang dipecah rapi, mencakup:
1. **Rencana ERD:** Jelaskan terlebih dahulu skema inti database di implementation plan (misalnya tabel `pricelists`, `pricelist_items`, `sales_orders`, `sales_order_lines`, `payments`). Asumsikan tabel eksternal (`items`, `outlets`, `customers`, `stocks`) di modul lain sudah tersedia.
2. **Migrations:** Tabel-tabel transaksi inti menggunakan UUID dan Multi-Tenant.
3. **Models:** Eloquent model dengan *relationships* dan Trait `HasUuids`. Pastikan dapat menyimpan status dokumen seperti `status` pembayaran (Paid/Unpaid) dan `status` logistik (Delivered/Pending).
4. **Controllers:** Buat controller API berikut beserta `@OA` L5-Swagger yang komprehensif:
   - `PricelistController` (Mengelola aturan tipe harga pelanggan).
   - `SalesOrderController` (Membuat Invoice B2B grosir yang bisa dicicil/tempo).
   - `PosController` (Mempunyai satu endpoint khusus misal `/api/sales/pos/checkout` untuk menampung keranjang kasir dalam hitungan detik). WAJIB terhubung/memanggil facade logic ke tabel `stocks` dan `stock_histories` di Modul Inventory untuk menguras stok secara langsung dan mencatat history tipe `sale`.
5. **Routes:** Deklarasi di dalam file `app/Modules/Sales/Routes/api.php`.
6. **Seeders:** Script seeder yang menyuntikkan setup Pricelist dan 20+ jejak transaksi POS.
7. **Feature Tests:** Script *Feature Testing* yang PALING PENTING adalah membuktikan bahwa ketika endpoint `/api/sales/pos/checkout` dijalankan, kuantitas di model `Stock` Modul Inventory benar-benar berkurang sesuai jumlah yang dibeli!
