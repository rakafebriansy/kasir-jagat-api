# Panduan Implementasi Harga Reseller (Pricelist) pada B2B Order

Dokumen ini berisi instruksi lengkap untuk mengimplementasikan fitur harga khusus (reseller/schema) pada halaman B2B Order, sesuai dengan schema pelanggan yang dipilih.

## 1. Instruksi Frontend (Flutter)

File utama yang akan dimodifikasi: 
- `lib/app/modules/sales/controllers/sales_controller.dart` (atau controller B2B terkait)
- `lib/app/modules/sales/views/b2b_order_view.dart`

### A. State Management & API Fetching (`sales_controller.dart`)

1. **Tambahkan State Schema**:
   Buat state baru untuk menyimpan daftar schema harga (pricelists) dan schema yang sedang aktif.
   ```dart
   final RxList<dynamic> pricelists = <dynamic>[].obs;
   final RxString selectedSchemaId = "".obs;
   ```

2. **Fetch Daftar Schema**:
   Buat fungsi untuk mengambil seluruh pricelists dari backend menggunakan endpoint `GET /api/sales/pricelists`. Simpan hasilnya di dalam state `pricelists`.

3. **Fetch Detail Schema & Update Harga Item**:
   Buat fungsi `applySchema(String schemaId)` yang bertugas:
   - Memanggil API backend: `GET /api/sales/pricelists/{schemaId}`.
   - Mengambil array `items` dari response.
   - Mengiterasi `selectedItems` (item keranjang B2B saat ini), lalu mencocokkan `item_id` dengan daftar harga dari schema.
   - Memperbarui field `price` pada `selectedItems` menjadi harga schema jika item terdaftar pada schema, atau mengembalikan ke harga normal (`selling_price` master data) jika tidak.

4. **Auto-Apply saat Ganti Pelanggan**:
   Saat `selectedCustomerId` berubah, periksa apakah `customer` tersebut memiliki `pricelist_id`.
   - Jika ada: panggil fungsi `applySchema(customer.pricelist_id)` dan set `selectedSchemaId.value = customer.pricelist_id`.
   - Jika tidak ada: reset `selectedSchemaId.value = ""` dan kembalikan seluruh item di keranjang ke harga normal.

### B. Pembaruan UI (`b2b_order_view.dart`)

1. **Modifikasi Tombol Pilih Pelanggan & Tambah Tombol Pilih Schema**:
   - Di bawah field "Pilih Pelanggan", tambahkan field serupa untuk "Pilih Schema" (Reseller Schema). Tampilkan nama schema yang sedang aktif atau tulisan "Pilih Schema" jika kosong.
   
2. **Gunakan Bottom Sheet Standar**:
   - Saat field "Pilih Pelanggan" atau "Pilih Schema" di tap, gunakan `AppBottomSheetLayout` dan `AppBottomSheetItem` (bukan dialog default) agar desain selaras.
   - *Contoh Implementasi Bottom Sheet*:
     ```dart
     Get.bottomSheet(
       AppBottomSheetLayout(
         title: "Pilih Pelanggan",
         child: ListView.builder(
           itemCount: customers.length,
           itemBuilder: (context, index) {
             final customer = customers[index];
             return AppBottomSheetItem(
               title: customer.name,
               isSelected: selectedCustomerId.value == customer.id,
               onTap: () {
                 // Set selected customer, panggil applySchema, dan Get.back()
               },
             );
           }
         )
       )
     );
     ```

3. **Logika Mode Offline**:
   Gunakan state `dashboardController.isOffline.value` untuk mengatur status interaksi UI:
   - **Tombol "Pilih Pelanggan" dan "Pilih Schema"**: 
     Beri kondisi pada properti `onTap`. Jika offline, set menjadi `null` (tak bisa diklik) dan beri indikator visual seperti warna latar/border yang lebih pudar (abu-abu).
   - **Tombol "Proses Sekarang"**: 
     Biarkan tombol tetap dapat diklik, tetapi di awal fungsi aksinya tambahkan validasi untuk menampilkan error:
     ```dart
     if (dashboardController.isOffline.value) {
       AppDialogs.showErrorDialog("Tidak dapat memproses pesanan B2B dalam mode offline.");
       return;
     }
     ```

## 2. Instruksi Backend (Laravel)

Sistem backend saat ini **sudah siap** dan menyediakan semua endpoint yang dibutuhkan untuk menjalankan logika di atas, sehingga modifikasi backend tidak diwajibkan:
- `CustomerController` sudah mereturn data pelanggan lengkap beserta field `pricelist_id`.
- `PricelistController` memiliki `GET /api/sales/pricelists` (untuk list schema) dan `GET /api/sales/pricelists/{id}` (untuk mendapatkan daftar harga item dalam schema tersebut).
- `SalesOrderController@store` mengambil besaran harga dari parameter `price_unit` yang dikirim oleh Frontend.

*Catatan Ekstra Backend (Best Practice/Opsional di Masa Depan)*:
Jika di tahap selanjutnya diinginkan validasi harga murni dari server-side (menghindari manipulasi request `price_unit` dari client), maka pada `SalesOrderController@store`, backend bisa ditambahkan logika pengecekan: 
Membaca `customer_id` -> mencari `pricelist_id` -> mengoverride `price_unit` dengan harga pricelist sebelum disimpan. Namun untuk saat ini, pengiriman `price_unit` yang akurat dari frontend (berdasar schema) sudah cukup untuk mencatat harga reseller dengan benar.
