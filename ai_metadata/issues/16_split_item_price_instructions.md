# Persyaratan Backend: Pemisahan Harga Beli dan Harga Jual

Dokumen ini adalah panduan bagi AI Model (Backend Developer) untuk memperbarui struktur harga pada aplikasi Kasir Jagat, khususnya memisahkan field `base_price` menjadi `cost_price` (harga beli/modal) dan `selling_price` (harga jual) pada entitas Item dan variasinya.

## 1. Konteks Masalah
Saat ini, tabel `items` dan `item_variants` hanya memiliki satu field untuk menyimpan harga, yaitu `base_price`. Dalam sistem POS dan inventaris yang sebenarnya, kita memerlukan pemisahan antara Harga Beli (modal) dan Harga Jual untuk keperluan pencatatan profit/margin yang akurat. 

## 2. Langkah Implementasi Database & Model

### A. Migrasi Database
1. Update file migrasi `app/Modules/MasterData/database/migrations/2026_03_29_000003_create_items_table.php`:
   - Hapus `$table->decimal('base_price', 15, 2)->default(0);`
   - Tambahkan:
     ```php
     $table->decimal('cost_price', 15, 2)->default(0);
     $table->decimal('selling_price', 15, 2)->default(0);
     ```

2. Lakukan hal yang sama pada file migrasi `app/Modules/MasterData/database/migrations/2026_03_29_000004_create_item_variants_table.php`.

### B. Pembaruan Eloquent Model
1. Pada `app/Modules/MasterData/Models/Item.php`:
   - Hapus `base_price` dari array `$fillable`.
   - Tambahkan `cost_price` dan `selling_price` ke dalam `$fillable`.

2. Lakukan hal yang sama pada `app/Modules/MasterData/Models/ItemVariant.php`.

## 3. Pembaruan Controller API

Modifikasi file `app/Modules/MasterData/Http/Controllers/ItemController.php`:

### A. Method `index()` dan `show()`
- Pada query builder `DB::table('items')->...->select([...])`, ganti `items.base_price` menjadi `items.cost_price`, `items.selling_price`.
- Pada sub-query untuk `variants`, ganti `item_variants.base_price` menjadi `item_variants.cost_price`, `item_variants.selling_price`.

### B. Method `store()` dan `update()`
- Pada bagian validasi form request:
  - Hapus validasi untuk `base_price`.
  - Tambahkan validasi baru:
    ```php
    'cost_price' => 'required|numeric|min:0', // Untuk update, ubah required menjadi sometimes|numeric|min:0
    'selling_price' => 'required|numeric|min:0', // Untuk update, ubah required menjadi sometimes|numeric|min:0
    ```
- Pada blok insert/update data (termasuk pada pembuatan varian default di method `store()`), sesuaikan array pemetaan data sehingga menyimpan value ke `cost_price` dan `selling_price`.

### C. Swagger Annotations
- Perbarui dokumentasi Swagger di dalam controller yang sama. Ganti properti `base_price` di setiap request body dan response object menjadi `cost_price` dan `selling_price`.

## 4. Pembaruan Validasi Bahasa

Buka file `lang/id/validation.php`:
- Pada array `attributes`, hapus atau ganti `base_price`.
- Tambahkan:
  ```php
  'cost_price' => 'harga beli',
  'selling_price' => 'harga jual',
  ```

## 5. Pembaruan Seeders & Tests (Wajib Diperiksa)
Pastikan kamu (AI Model) juga mencari dan memperbarui penggunaan `base_price` pada seluruh *Factory*, *Seeder*, dan *Feature Test* (misalnya di modul MasterData, Inventory, atau Sales) agar aplikasi dapat lulus test dan proses seeding data dummy tetap berjalan lancar. Gunakan tools pencarian di direktori `database/seeders` dan `tests/`.

## 6. Kriteria Penyelesaian
- Migrasi tabel berhasil dijalankan tanpa error.
- Endpoint `POST /api/master-data/items` menolak request jika tidak ada `cost_price` dan `selling_price` (dan memunculkan pesan bahasa indonesia dengan benar, misal "harga beli harus diisi.").
- Respons endpoint item (GET) sekarang memiliki struktur:
  ```json
  {
    "id": "...",
    "name": "...",
    "cost_price": 10000,
    "selling_price": 15000
  }
  ```
- Seluruh Unit Test pass.
