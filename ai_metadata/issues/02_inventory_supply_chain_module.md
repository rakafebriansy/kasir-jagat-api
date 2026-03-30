Buatlah sebuah implementasi lengkap untuk **Module Inventory** di dalam sistem Kasir Jagat (Laravel 11, Clean Architecture).

Modul ini dibuat khusus untuk **Toko Grosir dan Retail** sehingga harus dirancang **SESEDERHANA MUNGKIN namun TETAP AKURAT**. Pengguna aplikasi ini adalah pemilik toko biasa dan kasir, bukan perusahaan manufaktur besar. Hindari konsep yang rumit seperti *Double Entry Inventory* atau tahapan *Purchase Order* (PO) berlapis.

### PEDOMAN WAJIB (Mengacu pada `fundamental.json`):
1. **Multi-Tenancy:** Setiap tabel wajib memiliki kolom `tenant_id` (`$table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete()`). *Inject* nilai ini secara otomatis via `auth()->user()->tenant_id`, JANGAN dari payload endpoint.
2. **Primary Key UUID:** Seluruh tabel menggunakan `$table->uuid('id')->primary();`. 
3. **Controller/Logic:** Implementasikan `try-catch` *hanya* untuk *database mutations* (Create, Update, Delete). Lakukan `Log::error(...)` pada *catch block* sebelum me-return error 500.
4. **Validasi:** Letakkan `$request->validate()` di **luar** blok `try-catch` agar otomatis tertangani oleh *Exception Handler* Laravel (Response 422).
5. **Bahasa:**
   - Semua *Swagger API Annotations* (@OA) beserta dokumentasinya **WAJIB** berbahasa **Inggris**.
   - Semua pesan respons JSON seperti 'message' / 'error' dll (404, 400, 500) **WAJIB** berbahasa **Indonesia**.
6. **Struktur Modul:** Tempatkan *Routes*, *Controllers*, *Models*, dan *Migrations* di dalam `app/Modules/Inventory/...`. URL Prefix target: `/inventory/...` (Laravel 11 otomatis menambahkan `/api`, jadi tidak perlu disematkan ulang di routing).
7. **Query Optimization:** Wajib menggunakan `DB::table(...)` dengan optimasi query (pilih kolom spesifik) untuk **seluruh operasi SELECT/READ** demi kecepatan. Model Eloquent murni HANYA digunakan untuk mutasi data (*Create*, *Update*, *Delete*).
8. **Unit Testing:** Wajib membuat *unit testing* (`tests/Feature/Inventory/...`) untuk seluruh API *endpoint*. Pastikan 100% *success* dengan simulasi operasi sesungguhnya (bukan paslu).
9. **Seeders:** Wajib membuat Seeders terpisah per tabel di `app/Modules/Inventory/database/seeders/...` dengan minimal 20 baris data yang mensimulasikan operasional harian Toko Grosir.
10. **Implementasi ERD:** Kamu WAJIB menerangkan rancangan ERD pada *Implementation Plan* kamu secara mendetail namun *straightforward* sebelum membuat kodingannya. 

---

### FITUR UTAMA MODULE INVENTORY (UNTUK RETAIL/GROSIR):

**1. Saldo Stok Per Outlet (`stocks`)**
Mencatat jumlah stok fisik barang saat ini. Karena toko bisa punya banyak cabang, stok harus melekat pada Cabang (Outlet).
- Tabel `stocks` menghubungkan suatu item (`item_id` dan opsional `item_variant_id`) dengan suatu cabang (`outlet_id`).
- Memiliki kolom `quantity` (jumlah stok saat ini).

**2. Penerimaan Barang / Kulakan (`stock_inbounds`)**
Proses sederhana untuk menambah barang ke toko (misalnya barang dari supplier atau restock).
- Cukup satu aksi "Terima Barang" (tidak perlu PO -> Validasi -> Receive).
- Menyebutkan `outlet_id`, `supplier_id` (opsional), barang apa saja, dan jumlahnya.
- Saat di-submit, otomatis **menambah** angka `quantity` di tabel `stocks` dan mencatat di history.

**3. Stock Opname / Penyesuaian Fisik (`stock_adjustments`)**
Fitur ini krusial untuk mencocokkan stok di sistem dengan stok nyata di etalase/gudang toko.
- Pengguna melaporkan bahwa aktual barang ada berapa (misal: di sistem tertera 50, aslinya rusak 2, jadi 48).
- Sistem akan me-replace stok akhir di `stocks` menjadi 48.
- Otomatis mencatat riwayat selisih (-2) ke history beserta "Alasan" (Reason: "Barang expired/rusak").

**4. Kartu Stok / Riwayat Mutasi (`stock_histories`)**
Tabel log yang sangat transparan untuk melacak arus keluar masuk barang.
- Mencatat semua kejadian: IN (Penerimaan), OUT (Penjualan), ADJUSTMENT (Opname).
- Mencakup informasi `quantity_change` (+ atau -) dan relasi ke transaksi referensinya supaya pemilik toko tahu histori lengkap per barang.

### TASK (TUGAS YANG HARUS DIKERJAKAN):
Berikan saya *Source Code* lengkap yang dipecah rapi, mencakup:
1. **Rencana ERD:** Jelaskan terlebih dahulu skema database sederhana ini di implementation plan. Asumsikan tabel `items`, `item_variants`, `outlets`, dan `suppliers` sudah ada di modul lain.
2. **Migrations:** Tabel-tabel inti (`stocks`, `stock_inbounds`, `stock_inbound_lines`, `stock_adjustments`, `stock_adjustment_lines`, `stock_histories`). Semua UUID dan berelasi Multi-Tenant.
3. **Models:** Eloquent model dengan *relationships* dan Trait `HasUuids`.
4. **Controllers:** Buat controller API berikut beserta `@OA` L5-Swagger yang super lengkap:
   - `StockController` (Info saldo barang, List Kartu Stok `DB::table()`). 
   - `StockInboundController` (Endpoint untuk menambah barang masuk / Inbound).
   - `StockAdjustmentController` (Endpoint untuk melakukan Stock Opname).
5. **Routes:** Deklarasi *endpoint* rapi di `app/Modules/Inventory/Routes/api.php`.
6. **Seeders:** Script seeder yang menyuntikkan data *inbound*, lalu data mutasi riwayat simulasi toko grosir.
7. **Feature Tests:** Script *Feature Testing* untuk membuktikan *business logic* bahwa ketika Inbound disimpan, tabel `stocks` bertambah dan tercatat di `stock_histories`!
