# Instruksi Implementasi Ekspor Laporan (Backend - Laravel)

## Latar Belakang
Sistem ekspor laporan saat ini (di `ExportReportController` dan `GenerateReportJob`) hanya melakukan simulasi pembuatan file dan pencatatan log. Aplikasi seluler (Flutter) membutuhkan sistem unduhan langsung (direct download) yang aman, menggantikan sistem pengiriman via email yang rentan bermasalah (bouncing, invalid email).

## Tujuan Implementasi
1. Menghasilkan file PDF dan Excel secara nyata.
2. Mengubah endpoint untuk tidak lagi menggunakan sistem antrean email, melainkan merespons dengan URL file agar aplikasi seluler dapat langsung mengunduhnya dengan aman.

## Langkah-langkah Detail

### 1. Persiapan Dependensi
Instal dua library standar Laravel untuk pembuatan dokumen:
```bash
composer require barryvdh/laravel-dompdf
composer require maatwebsite/excel
```

### 2. Modifikasi Controller (`ExportReportController`)
Ubah metode `requestExport` agar memproses laporan secara **sinkronus** (karena asumsi laporan belum terlalu raksasa). 
Hapus pemanggilan `GenerateReportJob::dispatch(...)`.

Alur yang diinginkan di dalam `requestExport`:
- Ambil parameter `type` (sales_summary, dll) dan `format` (pdf/excel).
- Kueri data riil dari database berdasarkan rentang tanggal.
- Render file menggunakan facade `Pdf` (untuk domPDF) atau facade `Excel` (untuk laravel-excel).
- Simpan file tersebut ke `Storage::disk('local')` atau `public` di dalam folder `reports/`.
- Kembalikan response JSON yang berisi nama file atau URL relatif endpoint unduhan.

**Contoh Response yang Diharapkan Frontend:**
```json
{
  "message": "Laporan berhasil dibuat.",
  "data": {
    "file_url": "/api/report/download/report_sales_1710000.pdf",
    "file_name": "report_sales_1710000.pdf"
  }
}
```

### 3. Pembuatan Endpoint Unduhan (Download File)
Karena file PDF/Excel mungkin berisi data sensitif, kita perlu membuat endpoint untuk melayani pengunduhan file yang tetap dilindungi oleh autentikasi (Sanctum).

- Buat rute baru di `routes/api.php` (di dalam grup middleware sanctum):
  `Route::get('/report/download/{filename}', [ExportReportController::class, 'download']);`
- Buat fungsi `download($filename)` yang melakukan `Storage::download('reports/' . $filename)`.

### 4. Pembuatan Template Laporan
- **PDF**: Buat file blade (contoh: `resources/views/reports/sales_summary.blade.php`) yang berisi layout tabel rapi untuk PDF.
- **Excel**: Buat kelas Export (contoh: `app/Modules/Report/Exports/SalesSummaryExport.php`) yang mengimplementasikan antarmuka dari library `maatwebsite/excel`.

### Catatan Penting
Pastikan error handling berjalan baik. Jika data kosong pada rentang tanggal yang diminta, kembalikan HTTP 404 atau 400 dengan pesan JSON "Tidak ada data untuk diekspor pada tanggal tersebut."
