# 🔍 Audit Lengkap: Kasir Jagat (API + Frontend)

> **Tanggal Audit:** 29 April 2026  
> **Scope:** `kasir-jagat-api` (Laravel) & `kasir_jagat_app` (Flutter)  
> **Fokus:** Compile/Runtime Error, Bug Logika, Integrasi, Rekomendasi

---

## Daftar Isi

1. [🔴 CRITICAL — Bug yang Menyebabkan Crash/Data Corrupt](#1--critical--bug-yang-menyebabkan-crashdata-corrupt)
2. [🟠 MAJOR — Bug Logika yang Menyebabkan Data Salah](#2--major--bug-logika-yang-menyebabkan-data-salah)
3. [🟡 INTEGRATION — Ketidakcocokan Frontend ↔ Backend](#3--integration--ketidakcocokan-frontend--backend)
4. [🔵 MINOR — Masalah Kecil / Code Smell](#4--minor--masalah-kecil--code-smell)
5. [💡 Rekomendasi Strategis](#5--rekomendasi-strategis)

---

## 1. 🔴 CRITICAL — Bug yang Menyebabkan Crash/Data Corrupt

### C-01: OTP Cancellation Endpoint Mismatch (404 Runtime Error)

**File:**
- Frontend: `lib/app/data/providers/api_client.dart` (line 263)
- Backend: `app/Modules/Sales/Routes/api.php` (line 27)

**Masalah:**  
Frontend memanggil `POST /sales/orders/{id}/send-otp`, tetapi backend mendaftarkan route `POST /sales/orders/{id}/request-cancel-otp`. Ini akan selalu menghasilkan **HTTP 404**.

**Solusi:**  
Ubah path di `api_client.dart` dari `/sales/orders/{id}/send-otp` menjadi `/sales/orders/{id}/request-cancel-otp`.

---

### C-02: Checkout Menggunakan Outlet Pertama, Bukan Outlet Terpilih

**File:**
- `lib/app/modules/pos/widgets/checkout_payment_dialog.dart` (line 144-146)
- `lib/app/modules/pos/controllers/pos_controller.dart` (line 162-163)

**Masalah:**  
`CheckoutPaymentDialog` selalu mengirim `outlets.first['id']` sebagai `outletId`, **mengabaikan** `selectedOutletId` dari `DashboardController`. Kemudian di `PosController.checkout()`, ada fallback ke `inventoryCtrl?.selectedOutletId` yang bisa juga kosong. Akibatnya, transaksi bisa tercatat di outlet yang salah.

**Solusi:**  
Ganti `dashboardController.outlets.first['id']` di dialog menjadi `dashboardController.selectedOutletId.value`, dan pastikan `PosController.checkout()` juga menggunakan `DashboardController.selectedOutletId.value` sebagai sumber utama.

---

### C-03: `int.tryParse()` pada UUID Menghasilkan `null`

**File:**
- `lib/app/modules/pos/controllers/pos_controller.dart` (line 166-167)
- `lib/app/modules/inventory/controllers/inventory_controller.dart` (line 273-294)
- `lib/app/data/models/cart_item.dart` (line 19-20)

**Masalah:**  
Backend menggunakan UUID (string) untuk semua ID. Namun frontend menjalankan `int.tryParse(targetOutletId)` yang akan selalu menghasilkan `null` untuk UUID, lalu fallback ke string aslinya. Meskipun saat ini "kebetulan aman", ini adalah kode yang sangat rapuh.

Di `CartItem.toJson()`, `'id': int.tryParse(item.id ?? '-') ?? item.id` — field `id` tidak diperlukan oleh API (API mengharapkan `item_id`), sehingga ini mengirim field yang tidak diperlukan.

**Solusi:**  
Hapus semua `int.tryParse()` wrapper pada UUID fields. Kirim UUID string apa adanya. Bersihkan `CartItem.toJson()` agar hanya mengirim field yang dibutuhkan API: `item_id`, `quantity`, `price_unit`.

---

### C-04: `DashboardController.fetchOutlets()` Menghapus `selected_outlet_id` dari Cache

**File:** `lib/app/modules/dashboard/controllers/dashboard_controller.dart` (line 123-125)

**Masalah:**  
Saat `fetchOutlets()` berhasil, kode menjalankan `storage.clearBox(BOX_OUTLETS)` lalu `storage.saveMany()`. Masalahnya, `selected_outlet_id` juga disimpan di `BOX_OUTLETS` (line 119), sehingga `clearBox` akan **menghapus pilihan outlet user**. Setelah restart, outlet yang terpilih akan hilang.

**Solusi:**  
Simpan `selected_outlet_id` di box terpisah (misalnya `BOX_SETTINGS`) agar tidak terhapus saat outlet data di-refresh. Atau simpan ulang `selected_outlet_id` setelah `clearBox` + `saveMany`.

---

### C-05: `DashboardController.summary()` Potensial Null Pointer pada `profitData`

**File:** `kasir-jagat-api/app/Modules/Report/Http/Controllers/DashboardController.php` (line 100)

**Masalah:**  
```php
'gross_profit' => (float)($profitData->total_sales - $profitData->total_cost),
```
Jika tidak ada data `sales_order_lines` dalam periode, `total_sales` dan `total_cost` akan `null`. PHP menangani `null - null` sebagai `0`, tapi jika ada edge case database issue, ini bisa crash.

**Solusi:**  
Tambahkan null coalescing:
```php
'gross_profit' => (float)(($profitData->total_sales ?? 0) - ($profitData->total_cost ?? 0)),
```

---

### C-06: Owner Cancellation Tidak Membuat Record `SaleCancellation`

**File:** `kasir-jagat-api/app/Modules/Sales/Http/Controllers/SaleCancellationController.php` (line 103-106)

**Masalah:**  
Saat owner (`role === 'tenant'`) membatalkan pesanan, kode hanya menjalankan `processCancellation()` tanpa membuat record di tabel `sale_cancellations`. Hanya employee yang recordnya dibuat (line 123-130). Ini berarti **tidak ada audit trail** untuk pembatalan oleh owner.

**Solusi:**  
Tambahkan `SaleCancellation::create(...)` juga di blok owner cancellation, dengan `requested_by` dan `approved_by` sama-sama user owner.

---

### C-07: `ExportReportController` — OA Block Orphan di Akhir Class

**File:** `kasir-jagat-api/app/Modules/Report/Http/Controllers/ExportReportController.php` (line 146-163)

**Masalah:**  
Ada OpenAPI annotation block untuk `download` yang ditempatkan **setelah** method `download()` yang sudah ada di atas. Block ini berada tepat sebelum closing brace class tanpa method body. Ini bisa menyebabkan parsing error pada swagger/OpenAPI doc generation tools.

**Solusi:**  
Pindahkan OA annotation block ke atas method `download()` (line 114) yang sudah ada.

---

## 2. 🟠 MAJOR — Bug Logika yang Menyebabkan Data Salah

### M-01: POS Checkout Tidak Mengirim `item_variant_id`

**File:** `lib/app/data/models/cart_item.dart` (line 18-24)

**Masalah:**  
`CartItem.toJson()` tidak mengirim `item_variant_id`. Backend POS checkout akan melakukan fallback ke varian pertama dari item tersebut (line 88-96 di `PosController.php`). Ini **bermasalah** jika item memiliki banyak varian — varian yang salah akan terpilih dan stoknya yang berkurang.

**Solusi:**  
Tambahkan field `itemVariantId` di `CartItem` dan sertakan dalam `toJson()`. Pastikan `PosView` atau `addToCart()` menangani pemilihan varian.

---

### M-02: POS Tax Dihitung di Frontend tapi Tidak Dikirim ke Backend

**File:**
- Frontend: `lib/app/modules/pos/controllers/pos_controller.dart` (line 89-95)
- Backend: `kasir-jagat-api/app/Modules/Sales/Http/Controllers/PosController.php` (line 126-143)

**Masalah:**  
Frontend menghitung `taxAmount` (PPN 11%) dan menambahkannya ke `total`. Namun, backend menghitung `totalAmount = subtotal + totalAdditionalCharges` **tanpa tax**. `amount_paid` yang dikirim frontend sudah termasuk tax, sehingga ada **inkonsistensi** antara `total_amount` yang disimpan di database dan jumlah yang sebenarnya dibayar customer.

**Solusi:**  
Pilih salah satu pendekatan:
1. Kirim tax sebagai salah satu `additional_charges` (e.g., `{name: "PPN 11%", amount: taxAmount}`) — paling sederhana.
2. Atau, tambahkan field `tax_amount` di API dan database.

---

### M-03: POS Quantity Melebihi Stok Bisa Lolos (Frontend Tanpa Validasi)

**File:** `lib/app/modules/pos/controllers/pos_controller.dart`

**Masalah:**  
Frontend tidak memvalidasi apakah quantity di cart melebihi stok yang tersedia. Validasi hanya terjadi di backend. User experience buruk karena mereka akan mendapat error setelah menekan "BAYAR".

**Solusi:**  
Tambahkan validasi stok di `addToCart()` dan `updateQuantity()` dengan membandingkan quantity cart terhadap `InventoryController.stocks` untuk outlet terpilih.

---

### M-04: `SalesController.fetchOrders()` Mengabaikan Struktur Paginated Response

**File:** `lib/app/modules/sales/controllers/sales_controller.dart` (line 81-87)

**Masalah:**  
```dart
final List data = res.data!;
```
Backend `SalesOrderController.index()` mengembalikan `{success, data: [...], meta: {...}}`. `BaseResponse` memetakan seluruh body ke `data`, sehingga `res.data` sebenarnya adalah `{data: [...], meta: {...}}`, bukan array langsung. Ini bisa crash dengan `type '_Map' is not a subtype of type 'List'`.

**Solusi:**  
Parse response sama seperti `ReportsController.fetchOrders()` yang sudah menangani kedua format (List vs Map with 'data' key).

---

### M-05: `updateReceivable`/`updatePayable` — Status Kalkulasi Bisa Tertimpa

**File:** `kasir-jagat-api/app/Modules/Report/Http/Controllers/PayableReceivableController.php` (line 406-419, 534-546)

**Masalah:**  
Kode mengatur `$receivable->amount_due` dan `$receivable->status` secara manual, lalu memanggil `$receivable->update($validated)`. Method `update()` melakukan `fill() + save()`, yang bisa menimpa `amount_due` dan `status` yang baru dihitung jika field tersebut ada di `$validated`.

**Solusi:**  
Gunakan `$receivable->fill($validated)` terlebih dahulu, lalu atur `amount_due` dan `status`, kemudian panggil `$receivable->save()`.

---

### M-06: Double Stock Query di POS Checkout (Race Condition)

**File:** `kasir-jagat-api/app/Modules/Sales/Http/Controllers/PosController.php` (line 105-109 dan 170-174)

**Masalah:**  
Stok di-query dua kali: pertama dengan `lockForUpdate()` untuk validasi, kedua tanpa lock untuk decrement. Antara kedua query ini, lock sudah dilepas, sehingga ada **race condition** pada concurrent checkout.

**Solusi:**  
Simpan objek `$stock` yang sudah di-lock dari iterasi pertama di array `$itemDetails`, dan gunakan langsung untuk decrement. Atau gabungkan kedua loop menjadi satu.

---

### M-07: `additional_charges` Tidak Ada di Invoice Print Data

**File:** `kasir-jagat-api/app/Modules/Report/Http/Controllers/InvoiceController.php` (line 84-88)

**Masalah:**  
Response `getPrintData()` hanya mengirim `subtotal`, `discount`, dan `grand_total` di `totals`, tapi **tidak mengirim** `additional_charges` yang tersimpan di `sales_orders.additional_charges`. Frontend `HistoryReceiptPreviewDialog` membutuhkan data ini.

**Solusi:**  
Tambahkan ke response:
```php
'additional_charges' => json_decode($order->additional_charges ?? '[]'),
```

---

### M-08: Print Receipt Menggunakan `globalDiscount` dan `taxPercent` Saat Ini, Bukan Snapshot

**File:** `lib/app/modules/pos/controllers/pos_controller.dart` (line 251-258)

**Masalah:**  
`_printCurrentReceipt()` menggunakan `globalDiscount.value` dan `taxPercent.value` yang bisa saja sudah berubah sejak checkout (karena cart sudah di-clear). Meskipun dialog receipt menggunakan snapshot, fungsi print menggunakan state controller saat ini.

**Solusi:**  
Pass semua nilai sebagai parameter eksplisit (snapshot) ke `_printCurrentReceipt()` alih-alih membaca dari state controller.

---

## 3. 🟡 INTEGRATION — Ketidakcocokan Frontend ↔ Backend

### I-01: `getStockHistory()` Tidak Mendukung Pagination di Frontend

**File:**
- Frontend: `api_client.dart` (line 188) — tidak mengirim parameter `page`/`limit`
- Backend: `StockController.php` (line 130) — mengembalikan paginated response

**Masalah:**  
Frontend selalu mengambil halaman pertama saja (default 20 items). Tidak ada infinite scroll atau "load more" untuk riwayat stok.

**Solusi:**  
Tambahkan parameter `@Query('page')` dan `@Query('limit')` di `getStockHistory()`, atau tingkatkan default limit di backend.

---

### I-02: Outlet Index di API Dilindungi `role:owner`, Tapi Employee Butuh Data Ini

**File:** `kasir-jagat-api/app/Modules/Core/Routes/api.php` (line 32)

**Masalah:**  
Route `GET /core/outlets` berada di dalam group `middleware('role:owner')`. Namun, `OutletController.index()` sudah menangani logika role: owner lihat semua outlet, employee lihat hanya yang accessible. Ini berarti **employee tidak bisa akses endpoint ini** karena terblokir middleware.

**Solusi:**  
Pindahkan `Route::get('/outlets', ...)` keluar dari group `role:owner`, tapi tetap di dalam group `auth:sanctum`.

---

### I-03: `SyncService` Memanggil `getEmployees()` yang Butuh `role:owner`

**File:** `lib/app/data/services/sync_service.dart` (line 77-84)

**Masalah:**  
`syncAllData()` selalu memanggil `api.getEmployees()` untuk semua user. Endpoint `GET /core/employees` dilindungi `role:owner` — akan menghasilkan **403 Forbidden** untuk employee.

**Solusi:**  
Tambahkan pengecekan role sebelum sync employees.

---

### I-04: `CartItem.toJson()` Mengirim `discount` yang Tidak Diproses Backend

**File:**
- Frontend: `lib/app/data/models/cart_item.dart` (line 23)
- Backend: `PosController.php` — tidak memvalidasi field `discount` per item

**Masalah:**  
`CartItem` mengirim key `discount` dalam payload, tapi API POS checkout tidak punya field `discount` per item di validasi. Discount per item diabaikan.

**Solusi:**  
Jika fitur discount per item dibutuhkan, tambahkan ke validasi POS dan perhitungan. Jika tidak, hapus dari `CartItem`.

---

### I-05: Dashboard Summary Query Parameter Inconsistency

**File:**
- Frontend: `api_client.dart` (line 192-196) — mengirim `date_from`, `date_to`
- Backend: `DashboardController.php` (line 24-25) — menerima `start_date`/`date_from`

**Masalah:**  
Backend mendukung kedua format, jadi ini **berfungsi**. Namun, inkonsistensi penamaan membingungkan.

**Solusi:**  
Standardisasi ke satu format di semua endpoint.

---

### I-06: `BaseResponse` Parsing untuk Paginated Endpoints Inconsistent

**File:** `lib/app/data/models/base_response.dart`

**Masalah:**  
Beberapa endpoint mengembalikan data langsung di `data`, yang lain membungkusnya dalam `{data: [...], meta: {...}}`. Frontend harus selalu parse secara manual. Ini inkonsisten dan rawan bug.

**Solusi:**  
Standardisasi semua API response dengan format seragam dan buat utility parsing yang konsisten.

---

## 4. 🔵 MINOR — Masalah Kecil / Code Smell

### m-01: DiagnosticMiddleware Masih Aktif di Production Route

**File:** `kasir-jagat-api/app/Modules/Core/Routes/api.php` (line 13)

Setiap request authenticated melewati `DiagnosticMiddleware` yang menulis log verbose. Overhead di production.

**Solusi:** Hapus atau conditional-kan hanya di environment `local`.

---

### m-02: Dummy Migration `create_inventory_tables`

**File:** `database/migrations/2026_03_30_105355_create_inventory_tables.php`

Migration kosong membuat tabel `inventory_tables` yang tidak dipakai.

**Solusi:** Hapus file ini.

---

### m-03: File Non-Source di Root Flutter Project

File `analysis_output.txt`, `errors.txt`, `scratch.dart`, `patch_file.dart`, `flutter_01.png`, `backend_pos_addons_profit_updates.md` sebaiknya tidak di-commit.

**Solusi:** Tambahkan ke `.gitignore`.

---

### m-04: `amountController` di `CheckoutPaymentDialog` Tidak Di-Dispose

**File:** `lib/app/modules/pos/widgets/checkout_payment_dialog.dart` (line 43)

`dispose()` di-comment out. Memory leak kecil setiap kali dialog dibuka-tutup.

**Solusi:** Un-comment `amountController.dispose()`.

---

### m-05: Supplier Routes Tidak Terisolasi per-Method RBAC

**File:** `kasir-jagat-api/app/Modules/Partner/Routes/api.php` (line 12)

Seluruh `apiResource('suppliers')` dilindungi `role:owner`, termasuk `GET` (index/show). Jika employee perlu lihat supplier, mereka akan diblokir.

**Solusi:** Pisahkan `index` dan `show` dari group owner jika employee butuh akses baca.

---

## 5. 💡 Rekomendasi Strategis

### R-01: Perbaiki Database Transaction Locking di POS Checkout

Gabungkan loop validasi stok dan loop decrement di `PosController.checkout()` menjadi satu loop yang menggunakan `lockForUpdate()` secara konsisten untuk mencegah race condition pada concurrent POS transactions.

### R-02: Pertimbangkan Offline Queue untuk POS Checkout

Saat ini checkout **tidak bisa offline**. Untuk bisnis retail, pertimbangkan offline queue di Hive yang auto-sync saat online kembali.

### R-03: Tambahkan Audit Trail untuk Semua Mutasi Keuangan

Semua operasi keuangan (payment, cancellation, adjustment) sebaiknya memiliki audit trail lengkap — siapa, kapan, dari mana, berapa.

### R-04: Standardisasi Response Format API

Buat semua endpoint menggunakan format seragam:
```json
{"success": bool, "message": string, "data": any, "meta?": pagination}
```

### R-05: Validasi Tenant Isolation di Semua Controller

Audit apakah semua controller selalu filter by `tenant_id`. Jika tidak, ada risiko **data leak antar tenant**.

### R-06: Implementasi Soft Delete

Entitas penting sebaiknya menggunakan `SoftDeletes` agar data historis tidak hilang dan referential integrity terjaga.

### R-07: Tambahkan Unit/Integration Test

Minimal tambahkan feature test untuk: POS checkout flow, Sale cancellation + stock revert, A/R payment + status update.

### R-08: Implementasi Varian Selection di POS UI

POS UI saat ini tidak menangani pemilihan varian. Jika item memiliki banyak varian, user harus bisa memilih sebelum menambah ke cart.

### R-09: Rate Limiting pada Auth Endpoints

`POST /core/auth/login` tidak memiliki rate limiting. Tambahkan `throttle` middleware.

### R-10: Hapus Kode Debug & File Temporary dari Production

Bersihkan `DiagnosticMiddleware`, file temporary, dan verbose logging.

---

## Ringkasan Prioritas

| Prioritas | ID | Deskripsi Singkat |
|---|---|---|
| 🔴 P0 | C-01 | OTP endpoint 404 |
| 🔴 P0 | C-02 | Checkout outlet salah |
| 🔴 P0 | C-03 | `int.tryParse` pada UUID |
| 🔴 P0 | I-02 | Employee tidak bisa akses outlet |
| 🟠 P1 | M-01 | Varian tidak dikirim saat checkout |
| 🟠 P1 | M-02 | Tax tidak sinkron frontend-backend |
| 🟠 P1 | M-04 | Sales fetch crash paginated response |
| 🟠 P1 | M-05 | Update AR/AP status overwrite |
| 🟠 P1 | M-06 | Race condition stok concurrent checkout |
| 🟠 P1 | C-04 | Selected outlet terhapus dari cache |
| 🟠 P1 | C-06 | Owner cancellation tanpa audit trail |
| 🟡 P2 | I-03 | Sync employee error untuk non-owner |
| 🟡 P2 | M-07 | Additional charges hilang di invoice |
| 🟡 P2 | I-04 | Discount per item diabaikan |
| 🟡 P2 | M-08 | Print receipt pakai state bukan snapshot |
| 🔵 P3 | m-01 - m-05 | Code cleanup & hygiene |
