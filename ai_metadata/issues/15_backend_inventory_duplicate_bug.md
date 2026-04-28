# Persyaratan Backend: Perbaikan Bug Duplikasi Stok pada Inventory

Dokumen ini adalah panduan bagi AI Model (Backend Developer) untuk memperbaiki bug di mana endpoint `/inventory/stocks` mengembalikan data stok ganda (duplikat) untuk satu item yang sama setelah pengguna melakukan penyesuaian stok (Adjustment).

## Analisis Akar Masalah (Root Cause)

Berdasarkan pengecekan, fungsi `index` pada `StockController` tidak melakukan operasi JOIN yang menyebabkan duplikasi (tidak ada JOIN dengan history). Oleh karena itu, akar masalahnya murni karena ada **baris ganda (duplicate rows)** di dalam tabel `stocks` untuk `item_id` dan `outlet_id` yang sama.

Mengapa bisa terjadi baris ganda?
Fungsi `store` pada `StockAdjustmentController` dan `InboundController` menggunakan metode `Stock::firstOrNew()`:
```php
$stock = Stock::firstOrNew([
    'tenant_id' => $tenantId,
    'outlet_id' => $validated['outlet_id'],
    'item_id' => $itemData['item_id'],
    'item_variant_id' => $itemData['item_variant_id'] ?? null,
]);
```
Jika frontend (aplikasi mobile) mengirimkan `item_variant_id` saat melakukan **Inbound** (karena mengambil dari data varian default), stok akan tercatat dengan `item_variant_id` yang spesifik (misal UUID). 
Namun, jika saat melakukan **Adjustment**, frontend *tidak* mengirimkan `item_variant_id` (sehingga nilainya `null`), `firstOrNew` akan mencari stok dengan `item_variant_id IS NULL`. Karena tidak ditemukan, backend akan melakukan INSERT baris baru dengan `item_variant_id = null`. 

Hasilnya: Tabel `stocks` akan memiliki dua baris untuk item yang sama:
1. `item_id` = X, `item_variant_id` = UUID
2. `item_id` = X, `item_variant_id` = NULL

Hal ini menyebabkan UI menampilkan *card* duplikat karena API `/inventory/stocks` mengembalikan keduanya.

## Instruksi Perbaikan untuk AI Model (Backend)

Silakan implementasikan perbaikan berikut:

1. **Perbaikan Endpoint Adjustment (`StockAdjustmentController.php`) & Inbound (`InboundController.php`)**
   - Sebelum melakukan `firstOrNew`, jika `item_variant_id` bernilai `null`, cari secara otomatis varian default dari item tersebut di tabel `item_variants`.
   - Hal ini karena setiap `Item` yang dibuat di `ItemController` selalu dibuatkan satu `ItemVariant` berstatus "Default".
   - Contoh modifikasi logika:
     ```php
     $variantId = $itemData['item_variant_id'] ?? null;
     if (!$variantId) {
         $defaultVariant = \App\Modules\MasterData\Models\ItemVariant::where('item_id', $itemData['item_id'])->first();
         if ($defaultVariant) {
             $variantId = $defaultVariant->id;
         }
     }
     
     $stock = Stock::firstOrNew([
         // ...
         'item_variant_id' => $variantId,
     ]);
     ```

2. **Data Cleanup (Migration / Command Opsional)**
   - Buatlah migration atau *console command* sederhana untuk membersihkan (cleanup) tabel `stocks` dari data ganda yang sudah terlanjur masuk.
   - Logikanya: Cari baris stok yang memiliki `item_variant_id IS NULL`. Jika untuk `item_id` dan `outlet_id` tersebut sudah ada baris stok lain yang memiliki `item_variant_id`, tambahkan `quantity`-nya ke baris yang valid, lalu hapus baris yang `NULL` tersebut.

3. **Konsistensi Data**
   - Pastikan juga di `PosCheckoutController` atau modul lain yang memanipulasi stok (seperti retur/cancel), logika pencarian varian default ini juga diterapkan untuk mencegah masalah yang sama di masa depan.
