# Instruksi Perbaikan Kasir Jagat (Backend)

Tolong baca dan implementasikan perbaikan berikut pada aplikasi Kasir Jagat (Backend) sesuai dengan instruksi di bawah ini.

## 1. Pemrosesan Filter dan Searching pada Laporan Keuangan
- **Konteks:** *Frontend* tidak akan lagi melakukan *sorting* dan *filtering* data secara lokal untuk detail keuangan, melainkan mendelegasikan tugas tersebut kepada *backend* melalui parameter pada *request API*.
- **Instruksi:**
  - Identifikasi *controller* terkait, kemungkinan besar adalah `PayableReceivableController.php` atau *controller* lain yang menyediakan *endpoint* untuk fitur *Finance Detail* dan riwayat.
  - Tangkap *query parameter* `search` (untuk pencarian berdasarkan nama partner, nomor dokumen, dll) dan *parameter* `filter` (contoh: berdasarkan status hutang/piutang, filter tanggal, dsb).
  - Integrasikan *parameter* tersebut ke dalam *Query Builder* / *Eloquent* di Laravel.
  - Pastikan fitur *searching* menggunakan klausa `LIKE` atau *scope searching* yang sesuai, dan *filter* menggunakan klausa `WHERE`.
  - Kembalikan data yang sudah tersortir dan terfilter dengan benar kepada *frontend*.
