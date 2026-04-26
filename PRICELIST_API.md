# Dokumentasi API Pricelist Sync

Dokumentasi ini merinci cara penggunaan endpoint sinkronisasi untuk Item dan Pelanggan dalam modul Pricelist.

> [!IMPORTANT]
> Kedua endpoint ini menggunakan pendekatan **Overwrite (Full Sync)**. Daftar yang dikirim dari Frontend akan dianggap sebagai "State Terakhir" yang benar. Data di database akan disesuaikan (ditambah, diperbarui, atau dihapus) agar sama persis dengan daftar yang dikirim.

---

## 1. Sync Items (Overwrite Item & Harga)
Sinkronisasi daftar item dan harga khusus untuk sebuah pricelist.

- **Endpoint**: `POST /api/sales/pricelists/{id}/items`
- **Content-Type**: `application/json`

### Request Body
| Field | Type | Required | Description |
| :--- | :--- | :--- | :--- |
| `items` | `Array` | Yes | Daftar item. Gunakan array kosong `[]` jika ingin menghapus semua item. |
| `items[].item_id` | `UUID` | Yes | ID produk. |
| `items[].item_variant_id` | `UUID` | No | ID varian produk (jika ada). |
| `items[].price` | `Number` | Yes | Harga khusus untuk pricelist ini. |

**Contoh Payload:**
```json
{
    "items": [
        {
            "item_id": "9be7c52a-3d4e-4f5g-6h7i-8j9k0l1m2n3o",
            "item_variant_id": null,
            "price": 12500
        },
        {
            "item_id": "9be7c52a-3d4e-4f5g-6h7i-8j9k0l1m2n3o",
            "item_variant_id": "9be7c550-1a2b-4c3d-8e9f-1a2b3c4d5e6f",
            "price": 14000
        }
    ]
}
```

### Response Examples
- **Success (200 OK)**
  ```json
  {
      "message": "Daftar harga item berhasil disinkronkan."
  }
  ```
- **Validation Error (422 Unprocessable Entity)**
  *Terjadi jika ada kombinasi `item_id` dan `item_variant_id` yang sama dikirim dua kali.*
  ```json
  {
      "message": "Terdapat item duplikat dalam daftar."
  }
  ```

---

## 2. Sync Customers (Overwrite Penugasan Pelanggan)
Sinkronisasi daftar pelanggan (reseller) yang terikat ke pricelist ini.

- **Endpoint**: `POST /api/sales/pricelists/{id}/customers`
- **Content-Type**: `application/json`

### Request Body
| Field | Type | Required | Description |
| :--- | :--- | :--- | :--- |
| `customer_ids` | `Array<UUID>` | Yes | Daftar ID pelanggan. Gunakan array kosong `[]` jika ingin melepas semua pelanggan dari pricelist ini. |

**Contoh Payload:**
```json
{
    "customer_ids": [
        "9be7c580-a1b2-c3d4-e5f6-g7h8i9j0k1l2",
        "9be7c580-b2c3-d4e5-f6g7-h8i9j0k1l2m3"
    ]
}
```

### Response Examples
- **Success (200 OK)**
  ```json
  {
      "message": "Daftar pelanggan berhasil disinkronkan."
  }
  ```
- **Error (500 Internal Server Error)**
  ```json
  {
      "message": "Gagal menyinkronkan daftar pelanggan: [error_detail]"
  }
  ```

---

## Rekomendasi Implementasi Frontend
1. **Initial Load**: Ambil data lengkap melalui `GET /api/sales/pricelists/{id}`. Simpan daftar `items` dan `customers` ke dalam state lokal.
2. **Editing**: Lakukan manipulasi data (tambah/hapus/edit harga) hanya pada state lokal di Frontend.
3. **Saving**: Kirimkan seluruh isi state lokal tersebut ke endpoint Sync di atas. Anda tidak perlu memisahkan mana yang baru atau mana yang dihapus, karena Backend akan mengurus sinkronisasinya secara otomatis.
