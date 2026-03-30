Buatlah sebuah implementasi lengkap untuk **Module Report & Invoicing (Report)** di dalam sistem Kasir Jagat (Laravel 11, Clean Architecture).

Modul ini adalah **ujung dari seluruh alur sistem**. Transaksi B2B/B2C di modul *Sales* dan Kedatangan Barang (PO/Inbound) di modul *Inventory* bermuara di sini untuk dihitung stabilitas untung-ruginya. Fokus utama *development* adalah **Integritas data finansial dan visualisasi performa toko**.

### PEDOMAN WAJIB (Mengacu pada `fundamental.json`):
1. **Multi-Tenancy:** Setiap tabel wajib memiliki kolom `tenant_id` (`$table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete()`). *Inject* nilai ini secara otomatis via `auth()->user()->tenant_id`, JANGAN dari payload endpoint.
2. **Primary Key UUID:** Seluruh tabel menggunakan `$table->uuid('id')->primary();`. 
3. **Controller/Logic:** Implementasikan `try-catch` *hanya* untuk *database mutations* (Create, Update, Delete). Lakukan `Log::error(...)` pada *catch block* sebelum me-return error 500.
4. **Validasi:** Letakkan `$request->validate()` di **luar** blok `try-catch` agar otomatis tertangani oleh *Exception Handler* Laravel (Response 422).
5. **Bahasa:**
   - Semua *Swagger API Annotations* (@OA) beserta dokumentasinya **WAJIB** berbahasa **Inggris**.
   - Semua pesan respons JSON seperti 'message' / 'error' dll (404, 400, 500) **WAJIB** berbahasa **Indonesia**.
6. **Struktur Modul:** Tempatkan *Routes*, *Controllers*, *Models*, dan *Migrations* di dalam `app/Modules/Report/...`. URL Prefix target: `/report/...` (Laravel 11 otomatis menambahkan `/api`, jadi tidak perlu disematkan ulang di routing).
7. **Query Optimization:** Wajib menggunakan `DB::table(...)` dengan optimasi query (pilih kolom spesifik) untuk **seluruh operasi SELECT/READ** demi kecepatan. Mengingat ini modul *reporting*, hindari masalah *N+1 Query* Eloquent sedapat mungkin.
8. **Unit Testing:** Wajib membuat *unit testing* (`tests/Feature/Report/...`) untuk seluruh API *endpoint*. Pastikan validasi matematika pelunasan berjalan dengan benar.
9. **Seeders:** Wajib membuat Seeders terpisah per tabel di `app/Modules/Report/database/seeders/...` yang mensimulasikan pelunasan hutang piutang bertahap.
10. **Implementasi ERD:** Kamu WAJIB menerangkan rancangan ERD terkait Hutang/Piutang pada *Implementation Plan* kamu secara mendetail namun logis sebelum implementasi kode.

---

### FITUR UTAMA MODULE REPORT:

**1. Invoice Generator & Thermal Print Standard**
Menyajikan faktur final untuk tagihan transaksi.
- **Solusi Printer Thermal Frontend (Flutter):** Di lingkungan *Point of Sale* modern, *backend* sangat boros CPU jika mem-*generate* file PDF setiap kali kasir mencetak struk kasir (*thermal ticket*). Bukannya mereturn PDF, siapkan sebuah layanan API khusus `GET /api/report/invoices/{order_id}/print-data`. 
- Endpoint ini mereturn format JSON super terstruktur (Data Toko, Alamat, Array of Items, Subtotal, Diskon Globals, Pajak, Total, Pembayaran Tunai, Kembalian) yang nantinya langsung di-*parsing* oleh flutter library `esc_pos_utils` atau kompatibel untuk mencetak huruf.

**2. Account Payable & Receivable (Hutang / Piutang)**
Sentralisasi sisa tagihan dari transaksi kasbon atau tempo.
- **Account Payable (Hutang):** Tercipta ketika terdapat *Stock Inbound* dari Supplier namun dibayar *Termin*. Hutang ke Toko Induk/Distributor.
- **Account Receivable (Piutang):** Tercipta dari `SalesOrder` pelanggan B2B Grosir yang belum melunasi pembayarannya ke sistem kita.

**3. Payment Registration (Pelunasan Bertahap)**
Fasilitas cicilan pelunasan faktur.
- Fitur untuk merekam penambahan angsuran dari Piutang Pelanggan (Tunai, Transfer Bank, QRIS).
- Jika angsuran mencapai/melebihi jumlah piutang (`total_paid >= amount_due`), ubah status tagihan menjadi Lunas (*Paid*).

**4. Dashboard, Analytics & Auto-Cleanup Export**
Grafik pendapatan per kuartal dan kemudahan pelaporan.
- Sediakan endpoint rangkuman harian: Laba Kotor, HPP (Harga Pokok Penjualan rerata), Item paling Laris, dan tren inventori.
- **Automated Report Engine:** Endpoint untuk fitur "Request Laporan Excel/PDF Operasional Bulan Ini". *System behavior*-nya adalah: File dihasilkan secara *AsynchronousJob* -> Link *download file temporary* dikirim ke email *User* -> File laporan temp (*temporary*) itu akan **terhapus otomatis secara permanen setelah 30 menit**. Gunakan fitur *Laravel Task Scheduling* (Cron Job `schedule:run`) untuk membersihkan *stale file* report guna meringankan *Storage* Disk Server.

### TASK (TUGAS YANG HARUS DIKERJAKAN):
Berikan saya *Source Code* lengkap yang mencakup:
1. **Rencana ERD:** Gambarkan skema `account_payables`, `account_receivables`, beserta penyelarasan tabel `payments` secara terpusat.
2. **Migrations:** Skrip pembuatan tabel hutang & piutang beserta riwayat pembayarannya berkerangka Multi-Tenant.
3. **Models:** Model Eloquent terperinci dengan metode relasi antar modul (`SalesOrder` ke `AccountReceivable`).
4. **Controllers:** Buat controller API berikut beserta `@OA` L5-Swagger lengkap:
   - `InvoiceController` (Menyediakan raw JSON khusus cetak struk Printer Thermal *Front-End* Flutter).
   - `PayableReceivableController` (Mencatat mutasi tagihan *Customer* dan *Supplier*).
   - `DashboardController` (Lumbung Logic *Analytics Query* - omzet vs profit).
   - `ExportReportController` (Memerintahkan Job pembuatan ekspor data pelaporan operasional toko).
5. **Console Commands & Jobs:** File *Command Class* misal `ReportCleanUpCommand.php` untuk melibas *file garbage collection* yg sudah menembus masa 30 menit. Dan *Queued Job* untuk eksport lalu mengirim tautan melalui *Email*.
6. **Routes:** Definisikan di dalam `app/Modules/Report/Routes/api.php` plus setel eksekusi jadwal pembersihan kron di dalam sistem Laravel 11 (`routes/console.php` atau setaranya di L11).
7. **Feature Tests:** Skrip *Feature Testing* krusial yang menstimulasi pembayaran parsial pada sebuah piutang untuk membuktikan status otomatis berubah *"Paid"* jika lunas.
