Buatlah perubahan pada cara melakukan delete data dan error handling-nya di seluruh method `destroy` yang ada pada SEMUA Controller aplikasi Kasir Jagat (Laravel 11).

### Konteks Masalah
Saat ini, penanganan error saat menghapus data master (seperti Uom, Category, Tax, dsb) yang masih terikat dengan data lain (relasi *foreign key*) hanya ditangkap secara umum oleh blok `\Exception`, yang memicu respon HTTP 500 (Internal Server Error). Seharusnya, ketika terjadi pelanggaran *foreign key constraint* (misalnya Data Satuan tidak bisa dihapus karena sedang dipakai oleh Produk), sistem mengirimkan respon HTTP status 422 (Unprocessable Entity) beserta pesan error yang jelas bagi klien/pengguna.

### PEDOMAN WAJIB (Contoh Referensi Target - `UomController`):

Ubah blok `try-catch` yang tadinya menangkap semua kesalahan di bawah `\Exception` secara global:

```php
try {
    $uom = Uom::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();
    
    if (!$uom) {
        return response()->json(['message' => 'Data satuan tidak ditemukan atau satuan sistem tidak dapat dihapus.'], 404);
    }

    $uom->delete();
    return response()->json(['message' => 'Satuan berhasil dihapus.']);
} catch (\Exception $e) {
    Log::error('Delete Uom Error: ' . $e->getMessage(), ['exception' => $e]);
    return response()->json(['message' => 'Gagal menghapus satuan: ' . $e->getMessage()], 500);
}
```

**Menjadi Berjenjang dengan `QueryException`:**

```php
try {
    // Sesuaikan Model dan nama variabel ini di setiap Controller
    $uom = Uom::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();

    if (!$uom) {
        return response()->json(['message' => 'Data satuan tidak ditemukan.'], 404);
    }

    $uom->delete();

    return response()->json(['message' => 'Satuan berhasil dihapus.']);
    
} catch (\Illuminate\Database\QueryException $e) {
    if ($e->errorInfo[1] == 1451) {
        // PESAN ERROR HARUS DISESUAIKAN BERDASARKAN ENTITAS
        return response()->json([
            'message' => 'Gagal: Data ini tidak bisa dihapus karena masih terhubung dan digunakan oleh data lain.'
        ], 422); // 422 Unprocessable Entity
    }
    
    Log::error('Delete UOM Database Error: ' . $e->getMessage());
    return response()->json(['message' => 'Terjadi kesalahan pada database.'], 500);

} catch (\Exception $e) {
    Log::error('Delete UOM Error: ' . $e->getMessage());
    return response()->json(['message' => 'Gagal menghapus satuan: ' . $e->getMessage()], 500);
}
```

---

### SARAN IMPLEMENTASI & KRITIK SOLUSI (WAJIB DITERAPKAN)
Implementasi kode acuan di atas cukup baik, namun memiliki beberapa kelemahan yang wajib diperbaiki pada proses refaktor:

1. **Penggunaan Namespace Database Exception:** Pastikan menggunakan Namespace *Fully Qualified* `\Illuminate\Database\QueryException` dalam struktur *catch*, atau wajib tambahkan deklarasi `use Illuminate\Database\QueryException;` di *header* setiap file Controller, agar *Exception* tidak dianggap sebagai namespace *default* root Controller.
2. **Hindari Pesan Hardcode "Produk" Saja:** Pesan `'...karena masih digunakan oleh satu atau beberapa produk'` sangat tidak relevan jika digunakan di semua controller (misalnya pada Controller pelanggan, dll). Oleh karena itu, di setiap modifikasi Controller, pastikan mengganti pesan tersebut dengan nama entitasnya atau gunakan kalimat universal: *"Gagal: [Nama Modul] ini tidak bisa dihapus karena masih digunakan/terkait dengan data lain."*
3. **Pesan *Logging* Dinamis:** Blok logging yang tertera di sampel bertuliskan `Log::error('Delete UOM ...`. Ai kamu wajib memperhatikan konteks Controller yang dieditnya dan mengganti nama metrik *Log* tersebut dengan sesuai (Misal untuk Controller Kategori: `Log::error('Delete Category Error ...`).

### TASK (TUGAS YANG HARUS DIKERJAKAN):
1. **Identifikasi Semua `destroy` Method:** Carilah controller di dalam modul `app/Modules/*/Http/Controllers/*.php` yang memiliki operasi penghapusan data (`->delete()`) di dalam database dan diapit menggunakan *try-catch*.
2. **Terapkan `QueryException` Handling:** Sisipkan *catch block* untuk mendeteksi *MySQL Error Constraint Violation* kode `1451` tepat di atas catch `\Exception` seperti acuan struktur di atas.
3. **Ubah Pesan Secara Kontekstual:** Modifikasi pesan alert validasi HTTP 422 beserta kalimat di fungsi `Log::error` agar sesuai dengan nama entitas masing-masing Controller (Hindari metode asal `copy-paste`).
4. **Berikan Hasil Code:** Outputkan instruksi atau *code replacement* pada masing-masing file yang terdampak masalah ini.
