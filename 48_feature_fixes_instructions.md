# Instruksi Perbaikan Bug & Fitur Ekspor

Dokumen ini berisi instruksi spesifik untuk mengimplementasikan solusi dari 4 masalah yang ditemukan pada modul Inventory dan Reports. Harap ikuti instruksi perbaikan ini secara seksama.

## 1. Perbaikan Behavior Field Qty di Inbound & Adjustment

**File Target:** 
- `lib/app/modules/inventory/views/inbound_view.dart`
- `lib/app/modules/inventory/views/adjustment_view.dart`

**Masalah:** Field quantity menerima nilai float (misal `1.0`), dan angka awalannya bukan `0`.

**Solusi untuk `inbound_view.dart`:**
1. Pada method `_buildHeaderForm()` atau bagian `onItemSelected` (sekitar baris 91), ubah default value `'quantity': 1.0` menjadi `'quantity': 0`.
2. Pada bagian `_buildSelectedItemsList()` (sekitar baris 269), saat mendefinisikan `qtyStr`, casting ke `int` terlebih dahulu agar tidak muncul desimal `.0`:
   `final qtyStr = (item['quantity'] as num).toInt().toString();`
3. Pada TextField input qty (sekitar baris 330), pastikan `val` di-parse sebagai integer: `int val = int.tryParse(clean) ?? 0;` dan ganti `double.tryParse` dengan `int.tryParse` jika ada.

**Solusi untuk `adjustment_view.dart`:**
1. Pada method `_addItem` (sekitar baris 62), ubah default value `'new_quantity': 0.0` menjadi `'new_quantity': 0`.
2. Pada bagian list (sekitar baris 240), hapus penggunaan `replaceAll('.0', '')` dan gunakan casting integer:
   `final newQtyStr = (item['new_quantity'] as num).toInt().toString();`
3. Pada TextField input qty (sekitar baris 285), ubah `inputFormatters` agar hanya menerima digit (hapus titik):
   `inputFormatters: [FilteringTextInputFormatter.digitsOnly],`
4. Pada fungsi `onChanged` TextField (sekitar baris 301), ubah `double val = double.tryParse(clean) ?? 0.0;` menjadi `int val = int.tryParse(clean) ?? 0;`.

---

## 2. Perbaikan Filter Tanggal Laporan

**File Target:** `lib/app/modules/reports/controllers/reports_controller.dart`

**Masalah:** Filter tanggal tidak memicu update data laporan karena kondisi `if` mensyaratkan `startDate` dan `endDate` harus tidak null. Padahal `endDate` bisa null jika pengguna hanya memilih satu tanggal.

**Solusi:**
1. Cari block `everAll([reportStartDate, reportEndDate], (_)` di method `onInit` (sekitar baris 57).
2. Ubah logikanya agar jika `reportEndDate` null, maka gunakan `reportStartDate` sebagai tanggal akhir:
   ```dart
   everAll([reportStartDate, reportEndDate], (_) {
     if (reportStartDate.value != null) {
       final startStr = DateFormat('yyyy-MM-dd').format(reportStartDate.value!);
       final endStr = reportEndDate.value != null 
           ? DateFormat('yyyy-MM-dd').format(reportEndDate.value!) 
           : startStr;
       
       fetchSummary(dateFrom: startStr, dateTo: endStr);
     } else if (reportStartDate.value == null && reportEndDate.value == null) {
       fetchSummary(); // Reset to All Time
     }
   });
   ```
3. Update method `requestExport` (sekitar baris 677) agar mengirimkan parameter filter tanggal ke payload API:
   ```dart
   Future<void> requestExport(String type, String format) async {
     // ... (bagian pengecekan offline dsb dibiarkan)
     isLoading.value = true;
     try {
       final Map<String, dynamic> payload = {
         'type': type,
         'format': format,
       };
       
       if (reportStartDate.value != null) {
         payload['start_date'] = DateFormat('yyyy-MM-dd').format(reportStartDate.value!);
         payload['end_date'] = reportEndDate.value != null 
             ? DateFormat('yyyy-MM-dd').format(reportEndDate.value!) 
             : payload['start_date'];
       }

       final res = await api.requestExport(payload);
       // ...
   ```

---

## 3 & 4. Penambahan Opsi Format Ekspor Laporan

**File Target:** `lib/app/modules/reports/views/reports_view.dart`

**Masalah:** Belum ada opsi untuk mengekspor Laporan Penjualan ke Excel dan Ringkasan Stok ke PDF.

**Solusi:**
Pada bagian `_buildDateFilter` ke bawah, temukan widget `ReportActionItem` di bawah teks `"Ekspor Data"` (sekitar baris 123-161). Tambahkan 2 opsi baru dengan menyalin struktur `ReportActionItem` yang sudah ada, sehingga total menjadi 4 opsi:

1. **Laporan Penjualan (PDF)** - (Sudah ada, memanggil `_confirmExport(context, 'sales_summary', 'pdf')`)
2. **Laporan Penjualan (Excel)** - (Tambahkan kode ini di bawah PDF):
   ```dart
   Obx(() => ReportActionItem(
     title: "Ekspor Laporan Penjualan (Excel)", 
     icon: Icons.table_view, 
     onTap: controller.isLoading.value ? () {} : () {
       if (controller.network.isOffline) { 
         AppDialogs.showAlert(context: context, title: "Mode Offline", message: "Fitur Ekspor Laporan tidak tersedia dalam mode offline.", type: AlertType.warning);
         return; 
       }
       _confirmExport(context, 'sales_summary', 'excel');
     },
     isLoading: controller.isLoading.value,
   )),
   const SizedBox(height: 8),
   ```
3. **Ringkasan Stok (Excel)** - (Sudah ada, memanggil `_confirmExport(context, 'inventory_summary', 'excel')`)
4. **Ringkasan Stok (PDF)** - (Tambahkan kode ini di bawah Excel stok):
   ```dart
   Obx(() => ReportActionItem(
     title: "Ekspor Ringkasan Stok (PDF)", 
     icon: Icons.picture_as_pdf, 
     onTap: controller.isLoading.value ? () {} : () {
       if (controller.network.isOffline) {
         AppDialogs.showAlert(context: context, title: "Mode Offline", message: "Fitur Ekspor Stok tidak tersedia dalam mode offline.", type: AlertType.warning);
         return; 
       }
       _confirmExport(context, 'inventory_summary', 'pdf');
     },
     isLoading: controller.isLoading.value,
   )),
   ```

Tugas selesai setelah 4 tahapan instruksi di atas diimplementasikan.
