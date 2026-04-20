# Instruksi: Implementasi CRUD Outlet API

## Deskripsi
Implementasikan endpoint **Update** dan **Delete** untuk resource Outlet. Saat ini hanya tersedia endpoint `GET /api/core/outlets` (index) dan `POST /api/core/outlets` (store). Endpoint `PUT` dan `DELETE` belum dibuat.

Pastikan juga method `index` dan `store` yang sudah ada mengembalikan response format yang benar sesuai spesifikasi di bawah.

---

## 1. Route
**Target File**: `routes/api.php`

Tambahkan 2 route baru di dalam group prefix `core` (di bawah route outlet yang sudah ada):

```php
Route::put('/outlets/{outlet}', [OutletController::class, 'update']);
Route::delete('/outlets/{outlet}', [OutletController::class, 'destroy']);
```

Pastikan kedua route ini dilindungi middleware `auth:sanctum`.

---

## 2. Controller — Method Baru
**Target File**: `OutletController.php` (cari lokasi controller outlet yang sudah ada di project)

### A. Method `update(Request $request, Outlet $outlet)`

**HTTP**: `PUT /api/core/outlets/{outlet}`

**Request Body:**
```json
{
  "name": "Nama Outlet Baru",
  "address": "Jl. Alamat Baru No. 456"
}
```

**Validasi:**
```php
$validated = $request->validate([
    'name' => 'required|string|max:255',
    'address' => 'nullable|string|max:500',
]);
```

**Logika:**
1. Pastikan outlet milik tenant user yang sedang login (`$outlet->tenant_id === $request->user()->tenant_id`). Jika bukan, kembalikan 404.
2. Update field `name` dan `address`.
3. Kembalikan response sukses.

**Response Sukses (200):**
```json
{
  "message": "Outlet berhasil diperbarui",
  "data": {
    "id": "uuid",
    "name": "Nama Outlet Baru",
    "address": "Jl. Alamat Baru No. 456"
  }
}
```

**Response Error — Bukan Milik Tenant (404):**
```json
{
  "message": "Outlet tidak ditemukan"
}
```

---

### B. Method `destroy(Request $request, Outlet $outlet)`

**HTTP**: `DELETE /api/core/outlets/{outlet}`

**Logika:**
1. Pastikan outlet milik tenant user yang sedang login. Jika bukan, kembalikan 404.
2. Cek apakah outlet masih memiliki **relasi aktif** (contoh: stok, inbound, adjustment, order). Jika masih ada, **tolak penghapusan** dengan 422.
3. Jika tidak ada relasi aktif, hapus outlet.

**Response Sukses (200):**
```json
{
  "message": "Outlet berhasil dihapus",
  "data": null
}
```

**Response Error — Masih Ada Relasi (422):**
```json
{
  "message": "Outlet tidak dapat dihapus karena masih memiliki data transaksi terkait."
}
```

**Response Error — Bukan Milik Tenant (404):**
```json
{
  "message": "Outlet tidak ditemukan"
}
```

---

## 3. Verifikasi Method yang Sudah Ada

Pastikan method `index()` dan `store()` yang sudah ada mengembalikan response dengan format yang konsisten:

### `index()` — GET `/api/core/outlets`
Response harus mengandung minimal field `id`, `name`, dan `address` untuk setiap outlet:
```json
{
  "message": "...",
  "data": [
    { "id": "uuid", "name": "Outlet Pusat", "address": "Jl. Contoh" }
  ]
}
```

### `store()` — POST `/api/core/outlets`
Payload yang diterima:
```json
{
  "name": "string (required)",
  "address": "string (nullable)"
}
```
Pastikan `tenant_id` diambil dari user yang sedang login (`$request->user()->tenant_id`), **BUKAN** dari request body.

---

## 4. Contoh Implementasi Lengkap

```php
public function update(Request $request, Outlet $outlet)
{
    if ($outlet->tenant_id !== $request->user()->tenant_id) {
        return response()->json([
            'message' => 'Outlet tidak ditemukan',
        ], 404);
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'address' => 'nullable|string|max:500',
    ]);

    $outlet->update($validated);

    return response()->json([
        'message' => 'Outlet berhasil diperbarui',
        'data' => $outlet->fresh(),
    ]);
}

public function destroy(Request $request, Outlet $outlet)
{
    if ($outlet->tenant_id !== $request->user()->tenant_id) {
        return response()->json([
            'message' => 'Outlet tidak ditemukan',
        ], 404);
    }

    // Sesuaikan nama relasi dengan yang ada di Model Outlet
    $hasRelations = $outlet->stocks()->exists()
        || $outlet->inbounds()->exists()
        || $outlet->adjustments()->exists()
        || $outlet->orders()->exists();

    if ($hasRelations) {
        return response()->json([
            'message' => 'Outlet tidak dapat dihapus karena masih memiliki data transaksi terkait.',
        ], 422);
    }

    $outlet->delete();

    return response()->json([
        'message' => 'Outlet berhasil dihapus',
        'data' => null,
    ]);
}
```

> **PENTING**: Sesuaikan nama relasi (`stocks()`, `inbounds()`, `adjustments()`, `orders()`) dengan yang benar-benar didefinisikan di Model `Outlet`. Jika belum ada relasi tersebut, bisa skip pengecekan relasi atau cek langsung dari tabel terkait.

---

## 5. Checklist Setelah Implementasi

- [ ] Route `PUT /api/core/outlets/{outlet}` terdaftar (cek: `php artisan route:list --path=core/outlets`)
- [ ] Route `DELETE /api/core/outlets/{outlet}` terdaftar
- [ ] Update berhasil mengubah `name` dan `address`
- [ ] Update menolak request untuk outlet milik tenant lain (404)
- [ ] Delete berhasil menghapus outlet tanpa relasi
- [ ] Delete menolak penghapusan outlet yang masih punya relasi aktif (422)
- [ ] Semua response menggunakan format `{ "message": "...", "data": ... }`
- [ ] Field `tenant_id` pada `store()` diambil dari session user, bukan dari request body
