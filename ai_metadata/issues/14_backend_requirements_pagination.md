# un Persyaratan Backend: Implementasi Pagination untuk Riwayat Pesanan

Dokumen ini adalah panduan bagi AI Model (Backend Developer) untuk memperbarui API Kasir Jagat agar mendukung kebutuhan *Infinite Scrolling* di aplikasi mobile (Frontend).

## Konteks Masalah
Aplikasi Kasir Jagat versi Mobile sedang di-upgrade untuk mendukung *Offline-First Architecture* dan UX yang lebih baik via *Infinite Scrolling*. Saat ini, Endpoint Riwayat Pesanan (`/sales/orders`) mengembalikan **seluruh data** (tanpa batas) yang berpotensi menyebabkan aplikasi *crash* (OOM/Out Of Memory) jika transaksi sudah mencapai puluhan ribu.

Selain itu, aplikasi mobile tidak menggunakan pagination berhalaman (halaman 1, 2, 3), melainkan *Lazy Loading* di mana data ditambahkan ke bawah layar saat *user* melakukan *scroll*.

## API yang Perlu Diperbarui
**Endpoint:** `GET /api/sales/orders` (dan endpoint riwayat transaksi/report lainnya yang serupa jika belum memiliki pagination).

### Persyaratan Parameter Baru
Tambahkan parameter query opsional berikut:
- `page` (integer): Halaman data yang diminta (default: 1).
- `limit` atau `per_page` (integer): Jumlah data per halaman (default: 15 atau 20).

Parameter yang sudah ada **harus tetap dipertahankan**:
- `start_date` (string)
- `end_date` (string)

### Format Response yang Diharapkan
Ubah kembalian array mentah menjadi objek paginasi standar Laravel (atau framework yang digunakan), sehingga frontend mengetahui apakah masih ada data berikutnya.

**Contoh Struktur JSON Response (Laravel LengthAwarePaginator):**
```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": [
    {
      "id": 101,
      "order_number": "ORD-001",
      "total_amount": 150000,
      "status": "success",
      "created_at": "2026-04-28T10:00:00.000000Z"
    },
    // ... data lainnya (sesuai limit)
  ],
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 15,
    "total": 75
  }
}
```
*Catatan: Struktur respons di atas hanya referensi, sesuaikan dengan `BaseResponse` atau *API Resource* standar yang saat ini sudah berjalan di endpoint Kasir Jagat.*

## Kriteria Penyelesaian (Acceptance Criteria)
1. Endpoint `GET /sales/orders` dapat menerima parameter `?page=X&limit=Y`.
2. Data yang dikembalikan dibatasi sesuai `limit`.
3. Terdapat metadata yang mengindikasikan halaman saat ini dan total halaman / status ada tidaknya halaman berikutnya.
4. Filter berdasarkan rentang waktu (`start_date` & `end_date`) tetap berfungsi paralel dengan pagination.
