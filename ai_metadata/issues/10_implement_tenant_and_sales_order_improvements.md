# Instruksi Penyempurnaan Backend (Tenant & Sales Order)

## Masalah Saat Ini
1. **Enforcement 1-User-1-Tenant (`TenantController.php`)**:
   - Belum ada validasi yang mencegah user yang sudah memiliki `tenant_id` untuk membuat tenant baru.
   - Setelah tenant berhasil dibuat, `tenant_id` pada akun user belum diperbarui secara otomatis, sehingga tenant tidak "menempel" ke user.
2. **Penyempurnaan Riwayat Transaksi (`SalesOrderController.php`)**:
   - Query pada method `index()` masih menggunakan query builder manual (`DB::table`), belum memanfaatkan relasi Eloquent.
   - API belum mengembalikan data relasi secara lengkap (seperti detail `lines` / item yang dibeli dan detail `customer`), sehingga frontend tidak bisa menampilkan rincian pesanan.

*(Catatan: Fitur validasi stok real-time pada `PosController.php` dan integritas relasi `user()` pada model `Tenant.php` sudah terimplementasi dengan baik dan **tidak perlu diubah**).*

## Tujuan Implementasi
1. Memastikan aturan 1-User-1-Tenant berjalan dengan benar dengan mencegah pembuatan tenant ganda dan langsung mengaitkan tenant yang baru dibuat ke akun user yang sedang login.
2. Memperbaiki query riwayat pesanan agar mengikuti standar Eloquent dan menyertakan struktur data relasional (nested JSON) yang lengkap untuk kebutuhan UI frontend.

## Langkah-langkah Detail

### 1. Modifikasi `TenantController.php` (Enforcement 1-User-1-Tenant)
Buka file `app/Modules/Core/Http/Controllers/TenantController.php`. Pada method `store(Request $request)` lakukan perubahan berikut:
- **Ambil User Auth**: Dapatkan data user yang sedang login menggunakan `$user = auth()->user();`.
- **Tambahkan Validasi Ganda**: Sebelum melakukan insert data, periksa apakah `$user` memiliki `tenant_id` yang tidak null. Jika sudah ada, langsung return JSON error status `400` dengan pesan "User sudah memiliki tenant dan tidak bisa membuat tenant baru."
- **Terapkan DB Transaction**: Bungkus proses di dalam `DB::beginTransaction()`.
- **Update Profil User**: Setelah `Tenant::create($validatedData)` berhasil dieksekusi, assign id tenant tersebut ke user: 
  ```php
  $user->tenant_id = $tenant->id;
  $user->save();
  ```
- Lakukan `DB::commit()` dan berikan respon sukses 201. Jangan lupa sertakan blok `catch` untuk `DB::rollBack()` jika ada error.

### 2. Modifikasi `SalesOrderController.php` (Penyempurnaan Riwayat Transaksi)
Buka file `app/Modules/Sales/Http/Controllers/SalesOrderController.php`. Pada method `index(Request $request)` lakukan perubahan berikut:
- **Ubah ke Eloquent Model**: Ganti deklarasi `$query = DB::table('sales_orders')...` menggunakan model Eloquent `SalesOrder::query()`.
- **Eager Loading Relasi**: Tambahkan metode `with()` untuk melampirkan relasi secara lengkap. Sertakan relasi lines dan detail item/customernya. Contoh: 
  ```php
  ->with(['lines.item', 'lines.variant', 'customer', 'user'])
  ```
- **Penyesuaian Filter**: Ubah klausa *where* agar merujuk ke tabel langsung, misalnya `->where('tenant_id', $tenantId)` alih-alih `sales_orders.tenant_id`. Lakukan hal serupa pada filter `customer_id`.
- **Sorting**: Pertahankan (atau pastikan ada) logika sorting `->orderBy('created_at', 'desc')` agar transaksi terurut secara akurat sampai ke level jam/detik.
- Return `$query->paginate(20)` seperti aslinya.

## Hasil Akhir yang Diharapkan
- Celah keamanan terkait pembuatan lebih dari 1 tenant per user berhasil ditutup.
- Endpoint `/api/sales/orders` mengembalikan respons JSON bersarang yang berisi seluruh informasi item belanjaan (lines) untuk memudahkan rendering detail riwayat transaksi di aplikasi Flutter.
