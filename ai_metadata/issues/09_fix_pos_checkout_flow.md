# Instruksi Perbaikan Alur Checkout POS (Frontend - Flutter)

## Masalah Saat Ini
1. **Kebingungan Alur (UX)**: Saat ini, ketika pengguna menekan tombol "BAYAR" di halaman utama POS, sistem *langsung* memproses checkout ke database (menggunakan metode *Cash* dengan nominal pas) dan seketika memunculkan dialog `ReceiptPreviewDialog` ("Konfirmasi Cetak Struk"). 
   - Karena tidak ada indikator "Sukses Disimpan", pengguna mengira transaksi **belum** tersubmit ke database dan dialog cetak struk dianggap sebagai dialog konfirmasi checkout.
2. **UI Tombol Tutup**: Pada `ReceiptPreviewDialog`, tombol "Tutup / Nanti" menggunakan `TextButton` polos, sehingga secara visual tidak terlihat seperti tombol aksi yang jelas, membingungkan pengguna.

## Tujuan Implementasi
1. Memisahkan proses "Klik Bayar" dengan proses "Submit ke Database" melalui perantara **Dialog Pembayaran (CheckoutPaymentDialog)**.
2. Memberikan notifikasi sukses yang jelas setelah data tersimpan di database.
3. Memperbaiki desain UI pada dialog struk agar lebih intuitif.

## Langkah-langkah Detail

### 1. Buat Widget Baru: `CheckoutPaymentDialog`
Buat file baru di `lib/app/modules/pos/widgets/checkout_payment_dialog.dart`.
- Dialog ini harus menerima parameter `total` tagihan.
- Berisi *Dropdown* untuk memilih **Metode Pembayaran** (Cash, QRIS, Transfer). Default: Cash.
- Berisi *TextField* (angka) untuk memasukkan **Jumlah Uang yang Dibayar** (`amountPaid`).
- Berisi tombol "Proses Transaksi".
- **Aksi**: Saat tombol diproses ditekan, validasi apakah `amountPaid` >= `total`. Jika ya, panggil `controller.checkout(outletId, paymentMethod, amountPaid)`.

### 2. Modifikasi Halaman Utama POS (`pos_view.dart`)
Pada tombol "BAYAR" di bagian bawah layar POS (sekitar baris 460-470):
- **Hapus** pemanggilan langsung `controller.checkout(...)`.
- **Ganti** dengan memunculkan dialog baru: `Get.dialog(CheckoutPaymentDialog(total: controller.total));`.

### 3. Modifikasi Logika Controller (`pos_controller.dart`)
Di dalam metode `checkout()`:
- Setelah baris `final res = await api.checkout(payload);` berhasil dieksekusi, tambahkan *Snackbar* atau *Alert* sukses yang jelas:
  ```dart
  Get.snackbar(
    "Sukses", 
    "Transaksi berhasil disimpan ke database!",
    backgroundColor: Colors.green,
    colorText: Colors.white,
  );
  ```
- Baru setelah pesan sukses muncul, panggil `ReceiptPreviewDialog`. Ini akan mempertegas bahwa dialog cetak struk adalah langkah *setelah* transaksi sukses.

### 4. Perbaiki UI Dialog Struk (`ReceiptPreviewDialog.dart`)
- Ubah judul dialog dari "Konfirmasi Cetak Struk" menjadi **"Transaksi Berhasil! Cetak Struk?"** agar pengguna paham konteksnya.
- Ubah `TextButton` pada teks "Tutup / Nanti" menjadi `OutlinedButton` atau `ElevatedButton` dengan gaya sekunder (misalnya teks abu-abu/hitam dengan *border* tipis) agar benar-benar terlihat seperti tombol yang dapat diklik.

## Hasil Akhir yang Diharapkan
Alur POS menjadi:
`Pilih Barang` -> `Klik Bayar` -> `Muncul Form Input Uang & Metode (Dialog)` -> `Klik Proses` -> `Tersimpan ke DB` -> `Muncul Pesan Sukses` -> `Muncul Pilihan Cetak Struk (Dialog)`.
