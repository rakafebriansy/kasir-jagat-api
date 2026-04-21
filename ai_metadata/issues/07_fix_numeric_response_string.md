# Instruksi: Perbaikan Issue Tipe Data Angka Menjadi String pada Response API

## Deskripsi
Saat aplikasi di-deploy, seringkali driver database (PDO) di server production (atau hosting) membaca semua nilai angka (integer, float, decimal) dari database sebagai tipe data `string`. Hal ini menyebabkan response JSON dari backend API tidak sesuai dengan ekspektasi frontend mobile yang mengharapkan tipe data angka asli (number), sehingga menimbulkan error parsing/handling di frontend.

Instruksi ini akan memandu Anda untuk memperbaiki masalah tersebut di level backend (Laravel) agar response API selalu mengembalikan tipe data angka (integer/float) yang benar.

---

## 1. Konfigurasi PDO di Database (Solusi Global Terpenting)
**Target File**: `config/database.php`

Cara paling efektif untuk mengatasi ini secara global adalah dengan menonaktifkan emulasi prepared statement di konfigurasi database, sehingga PDO akan menggunakan tipe data asli bawaan dari database.

**Logika:**
Cari koneksi database yang digunakan (biasanya `mysql` atau `pgsql`). Di dalam array `options`, tambahkan/sesuaikan konfigurasi PDO berikut:

```php
'mysql' => [
    'driver' => 'mysql',
    // ... konfigurasi host, port, database, username, dll ...
    'options' => extension_loaded('pdo_mysql') ? array_filter([
        PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
        PDO::ATTR_EMULATE_PREPARES => false,   // TAMBAHKAN BARIS INI
        PDO::ATTR_STRINGIFY_FETCHES => false,  // TAMBAHKAN BARIS INI
    ]) : [],
],
```
*(Catatan: Jika menggunakan PostgreSQL, sesuaikan opsi serupa di bagian koneksi `pgsql`)*

---

## 2. Definisi Casts di Model (Best Practice)
**Target File**: File Model di `app/Models/` atau `app/Modules/*/Models/` (khususnya untuk fitur transaksi, kasir, dan inventory).

Sebagai standar yang baik di Laravel, secara eksplisit definisikan tipe data untuk setiap field angka pada properti `$casts` di masing-masing model. Laravel akan memastikan tipe data tetap dijaga saat dirender ke JSON.

**Contoh Implementasi pada Model:**
```php
class CartItem extends Model
{
    // ...

    protected $casts = [
        'id' => 'integer',
        'item_id' => 'integer',
        'qty' => 'integer',
        'price' => 'float', // atau 'decimal:2' tergantung kebutuhan
        'total' => 'float',
        'is_active' => 'boolean',
    ];
}
```

> **Instruksi Khusus:** Identifikasi dan tambahkan `$casts` pada model-model vital yang merespons data ke frontend. Pastikan semua ID relasi (seperti `outlet_id`, `category_id`), nilai uang (`price`, `subtotal`, `discount`), dan kuantitas (`qty`, `stock`) sudah di-cast dengan benar.

---

## 3. Pengecekan API Resources (Opsional)
**Target File**: File API Resource di `app/Http/Resources/` atau `app/Modules/*/Http/Resources/`

Jika Anda secara manual menyusun response array di dalam method `toArray()` pada API Resource, pastikan Anda menggunakan explicit casting jika data asal berpotensi string.

**Contoh:**
```php
public function toArray($request)
{
    return [
        'id' => (int) $this->id,
        'item_id' => (int) $this->item_id,
        'price' => (float) $this->price,
        'qty' => (int) $this->qty,
        'name' => $this->name, // String biarkan normal
    ];
}
```
*(Gunakan teknik ini secara spesifik jika cara #1 dan #2 di atas masih menyisakan masalah pada endpoint tertentu).*

---

## 4. Checklist Setelah Implementasi

- [ ] Parameter `PDO::ATTR_EMULATE_PREPARES => false` ditambahkan di `config/database.php`
- [ ] Parameter `PDO::ATTR_STRINGIFY_FETCHES => false` ditambahkan di `config/database.php`
- [ ] Field bertipe angka (harga, kuantitas, ID) pada Model yang vital (misal: Product, Outlet, CartItem, Transaction) sudah dimasukkan ke dalam properti `$casts`
- [ ] Lakukan testing API untuk memastikan response JSON sudah mengembalikan angka sebagai `number` (contoh: `"price": 1000` tanpa tanda kutip) dan bukan `string` (contoh: `"price": "1000"`)
