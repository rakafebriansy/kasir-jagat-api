Buatlah sebuah implementasi lengkap untuk **Module Master Data** (Katalog Item Universal) di dalam sistem Kasir Jagat (Laravel 11, Clean Architecture).

Berbeda dengan sekadar Menu Kafe berskala kecil, modul ini harus fleksibel untuk mendefinisikan *segala* entitas bisnis yang bisa dibeli, dijual, atau disimpan oleh berbagai jenis penyewa/tenant (Grosir, Ritel, Jasa, Course Online, dll). 

### PEDOMAN WAJIB (Mengacu pada `fundamental.json`):
1. **Multi-Tenancy:** Setiap data wajib menggunakan isolasi kolom `tenant_id` (`$table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete()`). Jangan pernah mengambil `tenant_id` dari input *request*, melainkan *inject* secara otomatis via `auth()->user()->tenant_id`.
2. **Primary Key UUID:** Seluruh tabel menggunakan `$table->uuid('id')->primary();`. 
3. **Controller/Logic:** Implementasikan `try-catch` *hanya* untuk *database mutations* (Create, Update, Delete) di dalam Controller. Lakukan `Log::error(...)` pada *catch block*.
4. **Validasi:** Letakkan `$request->validate()` di **luar** blok `try-catch` agar otomatis tertangani oleh *Exception Handler* Laravel (Response 422). Gunakan return 404 custom JSON API response untuk not found check.
5. **Bahasa:**
   - Semua *Swagger API Annotations* (@OA) beserta dokumentasinya **WAJIB** berbahasa **Inggris**.
   - Semua pesan respons JSON seperti 'message' / 'error' (contoh: return 404, 500, atau *success message*) **WAJIB** berbahasa **Indonesia**.
6. **Struktur Modul:** Tempatkan *Routes*, *Controllers*, *Models*, dan *Migrations* di dalam `app/Modules/MasterData/...`. URL Prefix untuk route harus menggunakan konvensi tanpa pemanggilan duplikat `/api` (karena Laravel 11 sudah auto-apply). Prefix rute target: `/master-data/...`.
7. **Query Optimization:** Wajib menggunakan `DB::table(...)` beserta query yang *"optimized"* (seperti `select` kolom spesifik) untuk **seluruh operasi SELECT** guna mempercepat performa. Model Eloquent murni hanya boleh digunakan untuk mutasi data (*Create*, *Update*, *Delete*).
8. **Unit Testing:** Wajib membuat *unit testing* di dalam folder `tests/Feature/...` untuk seluruh API *endpoint* yang di-generate. Pastikan seluruh struktur tes ini 100% *success* sebelum tugas dianggap selesai.

---

### KRITERIA KHUSUS MODULE MASTER DATA:

**1. Item Typology (Tipe Item)**
   Buat tabel `items` yang memiliki kolom untuk mengidentifikasi klasifikasi utamanya (contoh: *enum* tipe untuk `storable_product`, `consumable`, atau `service`). 
   Sistem Anda harus mendukung kustomisasi lebih lanjut via JSON field atau kolom tersendiri di dalam database, yang *flagging* item tersebut agar mampu merepresentasikan jenis bisnis modern. Pastikan struktur tipe tersebut sanggup mengakomodir identifikasi untuk jenis produk ini:
   - Link Pembayaran
   - Produk Fisik (Beta)
   - Digital Download
   - Kelas Online
   - Kelas Cohort / Bootcamp
   - Webinar
   - Event / Acara
   - Coaching / Mentoring
   - Penggalangan Dana
   - Membership & SaaS
   - E-Book
   - Podcast
   - Audiobook
   - Lisensi Software
   - Tulisan / Tulisan Blog
   - Web Komik
   - Produk Berbasis Credit

**2. Dynamic Attributes (Atribut Fleksibel)**
   Desain *database tabel* menggunakan kolom tipe `json` (atau implementasi Pola EAV - Entity Attribute Value) untuk menyimpan variasi produk secara dinamis *tanpa mengubah skema tabel utama*. 
   - Contoh untuk grosir baju: `{"ukuran": "XL", "warna": "merah"}`
   - Contoh untuk bisnis kafe: `{"sugar_level": "50%", "ice_level": "less"}`
   Pastikan di Controller Anda juga memvalidasi data dinamis ini saat Create/Update.

**3. Unit of Measure (UoM) Conversion (Konversi Satuan)**
   Sebuah item harus dapat dibeli/disimpan/dijual dalam metrik satuan ganda.
   Rancang struktur agar item memiliki pengaturan *mapping satuan*. Misalnya: Base unit adalah `Pcs` (sebagai patokan terkecil sistem). Namun memiliki setup konversi `1 Karton = 24 Pcs`, `1 Lusin = 12 Pcs`. 
   Buat migrasi/tabel *Unit of Measure* (`uoms`) dan *Item UoM Conversions` yang jelas.

### TASK (TUGAS YANG HARUS DIKERJAKAN):
Berikan saya *Source Code* lengkap yang mencakup:
1. **Migrations:** Semua *script* pembentukan tabel (`items`, `uoms`, `item_uom_conversions`) yang efisien, berelasi, dengan tipe data UUID dan ada relasi integrasi Multi-Tenant.
2. **Models:** Definisi Model Eloquent lengkap beserta *relationships*, enkapsulasi JSON casts (bila pakai tipe json attribute), dan `HasUuids`. Jangan pasang validasi *rules* di Model.
3. **Controller:** Satu buah `ItemController` dengan standar Resource Method (Index, Store, Show, Update, Destroy). Buat anotasi (L5-Swagger) Swagger lengkap berbahasa Inggris untuk kelima fungsi ini. Serta WAJIB menggunakan `DB::table` untuk pengambilan data.
4. **Routes:** Deklarasi di dalam file `app/Modules/MasterData/Routes/api.php` memetakan Endpoints-Endpoints API di atas.
5. **Feature Tests:** Script API *Feature Testing* (menggunakan tipe Pest atau PHPUnit) yang mencakup skenario C-R-U-D secara *end-to-end*.

Jangan memberi saya penjelasan panjang lebar atau basa-basi—langsung berikan *script code* blok terstruktur. Tunjukkan bahwa kamu paham mengenai Multi-Tenancy dan penggunaan UUID.
