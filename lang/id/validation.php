<?php

return [
    'required' => 'Kolom :attribute wajib diisi.',
    'email'    => 'Format email pada :attribute tidak valid.',
    'max'      => [
        'string'  => 'Kolom :attribute maksimal :max karakter.',
        'numeric' => 'Nilai :attribute maksimal :max.',
    ],
    'min'      => [
        'string'  => 'Kolom :attribute minimal :min karakter.',
        'numeric' => 'Nilai :attribute minimal :min.',
    ],
    'unique'   => ':attribute sudah terdaftar di sistem.',
    'exists'   => ':attribute tidak ditemukan dalam data kami.',
    'uuid'     => 'Format ID :attribute tidak valid.',
    'in'       => 'Pilihan :attribute tidak valid.',
    'array'    => 'Kolom :attribute harus berupa daftar/array.',
    'numeric'  => 'Kolom :attribute harus berupa angka.',
    'integer'  => 'Kolom :attribute harus berupa angka bulat.',
    'boolean'  => 'Kolom :attribute harus berupa true atau false.',
    'date'     => 'Kolom :attribute bukan format tanggal yang valid.',
];