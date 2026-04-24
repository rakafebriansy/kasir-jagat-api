# Instruksi Perbaikan Backend Laravel (Kasir Jagat App)

Tolong implementasikan perbaikan berikut pada project backend Laravel:

## 1. Sinkronisasi Data Inventory setelah Checkout POS
**Masalah:** Data histori inventory (inbound/outbound) tidak bertambah ketika ada checkout dari POS.
**Instruksi:**
- Pastikan endpoint untuk proses checkout POS secara otomatis membuat record `InventoryMovement` atau `InventoryOutbound` untuk setiap item yang terjual.
- Hal ini penting agar riwayat pergerakan barang (history) dapat ditarik oleh Flutter dan tidak hanya sekadar mengubah kolom `stock` di master data item.

## 2. Master Data: Skema Harga & Reseller
**Masalah:** Penambahan skema harga dan reseller gagal secara diam-diam.
**Instruksi:**
- Periksa endpoint pembuatan pricelist (misal `POST /api/pricelists`) dan penambahan customer/reseller ke pricelist.
- Pastikan endpoint mengembalikan HTTP status 201 Created atau 200 OK dengan format respons yang benar jika berhasil.
- Jika terjadi validasi yang gagal, pastikan mengembalikan status `422 Unprocessable Entity` agar aplikasi Flutter dapat menangkap pesan error dan tidak gagal secara "silent".
- Pastikan juga ada relasi (Pivot) yang menangani keterkaitan antara Reseller (Customer) dengan Skema Harga (Pricelist) di database.

## 3. Error Download Laporan
**Masalah:** Path laporan yang dikembalikan API tidak absolute sehingga gagal diunduh di Flutter.
**Instruksi:**
- Pada endpoint export laporan (misal `requestExport`), nilai `file_url` yang dikembalikan ke Flutter seringkali hanya berupa relative path (contoh: `/storage/reports/xxx.pdf`).
- Gunakan helper `asset($path)` atau `url($path)` (atau sesuaikan dengan domain S3/lokal) agar API mengembalikan full absolute URL, sehingga Flutter tidak salah merakit URL (menghindari penambahan `/api` di tengah url).

## 4. CRUD Manual Hutang & Piutang (AR/AP)
**Masalah:** Endpoints untuk membuat, mengedit, dan menghapus Hutang/Piutang secara manual belum tersedia atau belum lengkap.
**Instruksi:**
- Buat atau pastikan ketersediaan endpoint untuk mengelola Receivables (Piutang) dan Payables (Hutang) secara independen di luar proses sales otomatis:
  - `POST /api/receivables`
  - `PUT/PATCH /api/receivables/{id}`
  - `DELETE /api/receivables/{id}`
  - (Dan rute yang sama untuk `payables`)
- Validasi input harus mencakup nominal, keterangan (catatan), dan tanggal. Status default sebaiknya `unpaid`.

## Catatan:
Implementasi di sisi Dashboard dan fitur lainnya hanya murni perbaikan UI/UX pada aplikasi Flutter. Fokus backend hanya pada kelancaran endpoint dan sinkronisasi struktur data seperti yang dijabarkan di atas.
