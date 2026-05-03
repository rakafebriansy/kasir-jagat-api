# Backend Implementation Instructions: POS Add-ons and Profit Calculations

## 1. POS Dynamic Additional Charges (Add-ons)
**Best Practice Approach:** 
Hindari membuat kolom spesifik seperti `ongkir`, `packaging`, atau membuat tabel relasi (`add_ons_table`) yang terlalu kompleks untuk kebutuhan yang sifatnya hanya pencatatan dinamis per transaksi. Pendekatan terbaik dan paling fleksibel adalah menggunakan kolom **JSON/JSONB** pada tabel `sales_orders`.

**Instruksi Implementasi:**
- **Database Migration:** Buat migration baru untuk menambahkan kolom `additional_charges` bertipe JSON pada tabel `sales_orders`.
  ```php
  $table->json('additional_charges')->nullable()->after('discount_amount');
  ```
- **Eloquent Model (`SalesOrder.php`):** 
  Tambahkan `additional_charges` ke dalam array `$fillable` dan pastikan untuk meng-cast kolom tersebut sebagai array di properti `$casts`.
  ```php
  protected $casts = [
      'additional_charges' => 'array',
  ];
  ```
- **Controller & Validation (`SalesController.php`):**
  - Update `rules()` pada saat membuat pesanan untuk memvalidasi `additional_charges`. Pastikan ia menerima array of objects (setiap object memiliki string `name` dan numeric `amount`).
  - Saat kalkulasi Grand Total di backend (sebagai validasi ganda/pengaman), iterasi array `additional_charges` ini dan jumlahkan nominalnya ke `total_amount` transaksi.

## 2. Profit and Loss (Laba/Rugi) Calculation
**Instruksi Implementasi:**
- **Historical Cost Price:** Laba dihitung berdasarkan harga beli (modal) item *pada saat transaksi terjadi*. Pastikan tabel pivot `sales_order_items` memiliki kolom `cost_price` selain `price` (harga jual).
- Jika kolom `cost_price` belum ada di `sales_order_items`, buat migration untuk menambahkannya, sehingga saat master `cost_price` berubah di masa depan, riwayat laba transaksi lama tidak ikut berubah.
- **Reporting API (`/api/reports/summary`):** 
  Update logic kalkulasi `gross_profit`. Kalkulasi harus secara ketat menggunakan rumus: 
  `SUM(selling_price * qty) - SUM(cost_price * qty)` untuk seluruh item yang terjual pada transaksi yang valid.
- **Indikator Kerugian:** Pastikan tipe data balikan dari API mendukung angka negatif (signed numeric/decimal). Jika total modal > total penjualan, API harus mengembalikan nilai negatif, sehingga frontend bisa mengidentifikasi dan menampilkan label "Kerugian".
