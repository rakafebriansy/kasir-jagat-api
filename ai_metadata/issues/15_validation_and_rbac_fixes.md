# Persyaratan Backend: Perbaikan Pesan Validasi dan Akses Middleware

Dokumen ini adalah panduan bagi AI Model (Backend Developer) untuk memperbarui API Kasir Jagat terkait penyesuaian pesan error validasi (*User Experience*) dan pengetatan hak akses (RBAC) pada riwayat pesanan.

## 1. Penyesuaian Pesan Error Validasi

### Konteks Masalah
Saat ini, pesan error validasi bawaan Laravel untuk *foreign keys* (seperti `uom_id`, `category_id`, `item_id`) menampilkan nama atribut beserta kata `_id` dan bahasanya masih kaku. Contohnya, jika `uom_id` kosong atau keliru, pesan yang muncul menggunakan format kolom database seperti `"uom_id tidak ditemukan"`. Agar antarmuka (UI) lebih ramah pengguna, nama parameter tersebut harus dipetakan menjadi nama yang lebih mudah dibaca, sehingga pesannya menjadi seperti `"uom harus diisi"` atau `"uom tidak ditemukan"`.

### Langkah Implementasi
Buka dan modifikasi file konfigurasi bahasa validasi di `lang/id/validation.php`.
Kamu bisa menambahkan parameter `attributes` atau menggunakan parameter `custom` agar struktur pesan error sesuai dengan yang diminta.

**Rekomendasi Implementasi pada `lang/id/validation.php`:**
Opsi terbaik adalah menggunakan *array* `custom` agar pesannya presisi dan tidak mengubah pesan default untuk validasi umum lainnya.

```php
return [
    // ... (pertahankan pesan default yang sudah ada)

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan pesan validasi kustom untuk atribut tertentu.
    |
    */
    'custom' => [
        'uom_id' => [
            'required' => 'uom harus diisi.',
            'exists' => 'uom tidak ditemukan.',
            'uuid' => 'format id uom tidak valid.'
        ],
        'category_id' => [
            'required' => 'kategori harus diisi.',
            'exists' => 'kategori tidak ditemukan.',
            'uuid' => 'format id kategori tidak valid.'
        ],
        'item_id' => [
            'required' => 'item harus diisi.',
            'exists' => 'item tidak ditemukan.',
            'uuid' => 'format id item tidak valid.'
        ],
        // Tambahkan atribut lain jika diperlukan yang berakhiran _id
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | Jika ada atribut yang hanya butuh pemetaan nama (tanpa custom rule text),
    | masukkan di sini.
    |
    */
    'attributes' => [
        'customer_id' => 'pelanggan',
        'tenant_id' => 'tenant',
        'user_id' => 'pengguna',
        'role_id' => 'peran',
        'payment_method' => 'metode pembayaran',
    ],
];
```

### Kriteria Penyelesaian
- Endpoint yang memvalidasi `uom_id` (contoh: pembuatan item) mengembalikan error `"uom harus diisi."` saat `uom_id` tidak dikirim.
- Jika `category_id` dikirim dengan ID fiktif, kembalikan `"kategori tidak ditemukan."`.
- Berlaku konsisten untuk *ID-based fields* lainnya.

---

## 2. Pengetatan Middleware Role pada Order History

### Konteks Masalah
Berdasarkan aturan otorisasi yang baru, endpoint untuk melihat daftar riwayat pesanan (Sales Orders) hanya diperuntukkan bagi pemilik toko (`owner`). Saat ini user dengan role `employee` (kasir) dapat melihat order history secara penuh.

### Langkah Implementasi
Buka file pendefinisian *route* untuk modul Sales di `app/Modules/Sales/Routes/api.php` dan tambahkan penerapan middleware `role:owner` secara eksplisit pada rute *index* pesanan.

**Pembaruan pada `Routes/api.php`:**
Cari baris route untuk `GET` `orders` dan tambahkan middleware role.

```diff
     // Sales Order Management
-    Route::get('orders', [SalesOrderController::class, 'index']);
+    Route::get('orders', [SalesOrderController::class, 'index'])->middleware('role:owner');
     Route::post('orders', [SalesOrderController::class, 'store']);
```

### Kriteria Penyelesaian
1. Autentikasi token untuk peran `owner` berhasil memanggil `GET /api/sales/orders` dan mengembalikan daftar pesanan.
2. Percobaan pemanggilan endpoint `GET /api/sales/orders` oleh token dari user ber-role `employee` akan ditolak dengan kode status HTTP `403 Forbidden` atau `401 Unauthorized`.
