<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Baris Bahasa Validasi
    |--------------------------------------------------------------------------
    |
    | Baris bahasa berikut berisi pesan kesalahan default yang digunakan oleh
    | kelas validator. Beberapa aturan ini memiliki beberapa versi seperti
    | aturan ukuran. Jangan ragu untuk mengutak-atik setiap pesan di sini.
    |
    */

    'required' => ':attribute harus diisi.',
    'email'    => 'Format email :attribute tidak valid.',
    'max'      => [
        'string'  => ':attribute maksimal :max karakter.',
        'numeric' => 'Nilai :attribute maksimal :max.',
    ],
    'min'      => [
        'string'  => ':attribute minimal :min karakter.',
        'numeric' => 'Nilai :attribute minimal :min.',
    ],
    'unique'   => ':attribute sudah terdaftar.',
    'exists'   => ':attribute tidak ditemukan.',
    'uuid'     => 'Format ID :attribute tidak valid.',
    'in'       => 'Pilihan :attribute tidak valid.',
    'array'    => ':attribute harus berupa daftar/array.',
    'numeric'  => ':attribute harus berupa angka.',
    'integer'  => ':attribute harus berupa angka bulat.',
    'boolean'  => ':attribute harus berupa true atau false.',
    'date'     => ':attribute bukan format tanggal yang valid.',

    /*
    |--------------------------------------------------------------------------
    | Baris Bahasa Validasi Kustom
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan pesan validasi kustom untuk atribut menggunakan
    | konvensi "attribute.rule" untuk menamai baris. Ini mempercepat dalam
    | menentukan baris bahasa kustom yang spesifik untuk aturan atribut yang diberikan.
    |
    */

    'custom' => [
        // Pesan kustom spesifik bisa ditambahkan di sini jika diperlukan
    ],

    /*
    |--------------------------------------------------------------------------
    | Atribut Validasi Kustom
    |--------------------------------------------------------------------------
    |
    | Baris bahasa berikut digunakan untuk menukar placeholder atribut kami
    | dengan sesuatu yang lebih bersih seperti "Alamat Email" alih-alih "email".
    | Ini sangat membantu membuat pesan kami lebih ekspresif.
    |
    */

    'attributes' => [
        // Master Data & Inventory
        'uom_id' => 'uom',
        'category_id' => 'kategori',
        'item_id' => 'item',
        'item_variant_id' => 'varian item',
        'outlet_id' => 'outlet',
        'tenant_id' => 'tenant',
        'supplier_id' => 'pemasok',
        'customer_id' => 'pelanggan',
        'user_id' => 'pengguna',
        
        // Sales & Reports
        'payable_id' => 'hutang',
        'receivable_id' => 'piutang',
        'reference_id' => 'referensi',
        'sales_order_id' => 'pesanan',
        'source_id' => 'sumber',
        'pricelist_id' => 'daftar harga',
        'stock_adjustment_id' => 'penyesuaian stok',
        'stock_inbound_id' => 'stok masuk',
        'stock_outbound_id' => 'stok keluar',
        'parent_id' => 'induk',
        'role_id' => 'peran',

        // Common Fields
        'name' => 'nama',
        'email' => 'email',
        'password' => 'kata sandi',
        'sku' => 'SKU',
        'description' => 'deskripsi',
        'cost_price' => 'harga beli',
        'selling_price' => 'harga jual',
        'is_active' => 'status aktif',
        'reference_number' => 'nomor referensi',
        'inbound_date' => 'tanggal masuk',
        'due_date' => 'tanggal jatuh tempo',
        'payment_method' => 'metode pembayaran',
        'notes' => 'catatan',
        'quantity' => 'jumlah',
        'price' => 'harga',

        // Array / Nested Fields
        'items.*.item_id' => 'item',
        'items.*.item_variant_id' => 'varian item',
        'items.*.quantity' => 'jumlah',
        'items.*.cost_price' => 'harga pokok',
        'items.*.price' => 'harga',
        'items.*.total' => 'total',
        'outlet_ids' => 'outlet',
        'outlet_ids.*' => 'outlet',
        'outlets' => 'outlet',
        'outlets.*' => 'outlet',
    ],
];