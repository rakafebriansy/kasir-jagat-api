# Instruksi Perbaikan Kasir Jagat (Frontend & Backend)

Tolong baca dan implementasikan perbaikan-perbaikan berikut pada aplikasi Kasir Jagat sesuai dengan daftar masalah dan kebutuhan di bawah ini. Harap perhatikan file target dan lakukan modifikasi dengan tepat.

## 1. Konsistensi Data Riwayat POS dan Laporan
- **Masalah:** Data riwayat POS dan Laporan tidak konsisten. Contoh kasus: pada riwayat POS tanggal 28 datanya tidak ada, namun pada laporan tercatat terdapat 9 riwayat.
- **File Target:**
  - `kasir_jagat_app/lib/app/modules/reports/views/order_history_view.dart`
  - `kasir_jagat_app/lib/app/modules/reports/views/reports_view.dart`
- **Instruksi:** Lakukan pengecekan pada logika *query* atau *fetch* data di masing-masing controller. Pastikan parameter tanggal, status, dan sumber data yang dipakai konsisten sehingga data yang ditampilkan pada Riwayat POS dan Laporan sinkron.

## 2. Pengecekan Internet dan Fetch Spesifik Controller Saat Masuk Menu
- **Masalah:** Membutuhkan *refresh* data secara spesifik untuk halaman yang sedang dibuka saat aplikasi *online*, dengan tetap memberikan *feedback* visual berupa *loading* indikator.
- **Instruksi:** Setiap kali masuk ke menu-menu di bawah ini, jalankan pengecekan internet. Jika internet menyala (online), langsung lakukan proses fetch data **hanya** untuk *controller* yang dipakai di *view* tersebut (bukan *refresh all data*). Tetap pastikan untuk menampilkan indikator hijau *loading* di bawah *app bar*.
- **File Target:**
  - `kasir_jagat_app/lib/app/modules/dashboard/views/outlet_view.dart`
  - `kasir_jagat_app/lib/app/modules/inventory/views/inventory_view.dart`
  - `kasir_jagat_app/lib/app/modules/pos/views/pos_view.dart`
  - `kasir_jagat_app/lib/app/modules/master_data/views/master_data_view.dart`
  - `kasir_jagat_app/lib/app/modules/partners/views/partners_view.dart`
  - `kasir_jagat_app/lib/app/modules/sales/views/b2b_order_view.dart`
  - `kasir_jagat_app/lib/app/modules/reports/views/order_history_view.dart`
  - `kasir_jagat_app/lib/app/modules/reports/views/reports_view.dart`
  - `kasir_jagat_app/lib/app/modules/reports/views/finance_reports_view.dart`
  - `kasir_jagat_app/lib/app/modules/dashboard/views/settings_view.dart`

## 3. Izin Lokasi dan Maps Dipindahkan ke Setelah Login
- **Masalah:** Permintaan akses lokasi/maps mungkin muncul terlalu awal.
- **Instruksi:** Pindahkan dan sesuaikan *trigger* logika permintaan izin (request permission) untuk lokasi dan *maps* agar **hanya diminta saat pertama kali membuka aplikasi setelah user berhasil login**.

## 4. Limitasi 5 Data Teratas di Laporan Keuangan Secara Lokal
- **File Target:**
  - `kasir_jagat_app/lib/app/modules/reports/views/finance_reports_view.dart`
  - `kasir_jagat_app/lib/app/modules/reports/controllers/finance_detail_controller.dart`
- **Instruksi:** Pada file `finance_reports_view.dart`, Anda diharuskan untuk menampilkan **minimal 5 data teratas**. Gunakan *filtering local* (jangan melakukan *fetch* baru dari API). Ambil 5 data teratas tersebut secara langsung dari list `items` yang berada pada `finance_detail_controller.dart`.

## 5. Pembaruan Teks Informasi Mode Offline pada Dashboard
- **File Target:** `kasir_jagat_app/lib/app/modules/dashboard/views/dashboard_view.dart`
- **Instruksi:** Ganti kalimat `"Mode Offline: Menampilkan data lokal"` menjadi kalimat informatif yang memberitahukan *user* bahwa data yang saat ini dilihat bukanlah data terbaru (contoh: `"Mode Offline: Menampilkan data terakhir (bukan data terbaru)"` atau sesuaikan dengan gaya bahasa aplikasi).

## 6. Penanganan Tombol Filter Tanggal Saat Offline
- **File Target:**
  - `kasir_jagat_app/lib/app/modules/reports/views/order_history_view.dart`
  - `kasir_jagat_app/lib/app/modules/reports/views/finance_reports_view.dart`
- **Instruksi:** Saat aplikasi sedang dalam mode offline, **jangan di-disable** tombol filter tanggal pada kedua *view* tersebut. Namun, jika tombol diklik, berikan *error alert offline* dengan memanggil `AppDialogs.showAlert` lalu segera `return;`. Gunakan struktur *code* persis seperti berikut (sesuaikan *message*-nya sesuai konteks jika diperlukan, tapi ikuti contoh struktur ini):
  ```dart
  AppDialogs.showAlert(
    context: Get.overlayContext ?? Get.context!,
    title: "Offline",
    message: "Tidak dapat melakukan checkout dalam mode offline.", 
    type: AlertType.warning,
  );
  return;
  ```

## 7. Implementasi Alert Error Offline pada Fitur Hutang & Piutang
- **File Target:** `kasir_jagat_app/lib/app/modules/reports/views/finance_reports_view.dart` (termasuk pada komponen *modal*-nya)
- **Instruksi:** Gunakan dan implementasikan logika *error alert offline* persis seperti poin ke-6 untuk mencegah interaksi jika tidak ada koneksi internet pada bagian-bagian berikut:
  - Tombol **Tambah Hutang**
  - Tombol **Tambah Piutang**
  - Tombol **Simpan** pada setiap modal pembayaran hutang & piutang (modal yang muncul saat mengklik tiap baris data untuk mengecek detail).

## 8. Pengurutan Response Backend & Limitasi Cache Hive di Frontend
- **Instruksi untuk Backend:**
  - Pada file **`kasir-jagat-api/app/Modules/Sales/Http/Controllers/SalesOrderController.php`**: Pastikan backend mengirim data yang diurutkan (*order by*) berdasarkan **tanggal transaksi**.
  - Pada file **`kasir-jagat-api/app/Modules/Report/Http/Controllers/PayableReceivableController.php`**: Pastikan backend mengirim data yang diurutkan (*order by*) berdasarkan **tanggal due date (jatuh tempo)**.
- **Instruksi untuk Frontend:**
  - **File Target:**
    - `kasir_jagat_app/lib/app/modules/reports/views/order_history_view.dart`
    - `kasir_jagat_app/lib/app/modules/reports/views/finance_detail_view.dart`
    - (Serta *Controller* terkait yang menangani simpanan data ke lokal).
  - Pastikan bahwa aplikasi frontend **hanya menyimpan maksimal 20 data teratas** dari *response* backend ke dalam Hive (penyimpanan lokal). Tujuannya adalah ketika aplikasi memasuki mode offline, sistem hanya akan memuat dan menampilkan ke-20 data terbaru tersebut saja.
