<?php

/*
 * Indonesian (Bahasa Indonesia, not Malay) validation messages — DEF-4 (UAT
 * 2026-11-14): pages in Indonesian showed Laravel's English defaults such as
 * "The phone has already been taken.". Used whenever the app locale is "id"
 * (SetLocale; staff pages and villagers who chose ID). Rules not listed here
 * fall back to the English messages (config app.fallback_locale).
 * Controllers that pass their own messages (e.g. ProfileController's $t,
 * the Turnstile rule) keep them.
 */
return [
    'accepted'         => ':Attribute harus disetujui.',
    'array'            => ':Attribute harus berupa daftar.',
    'boolean'          => ':Attribute harus bernilai ya atau tidak.',
    'confirmed'        => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi saat ini salah.',
    'date'             => ':Attribute bukan tanggal yang valid.',
    'date_format'      => ':Attribute harus berformat :format.',
    'digits'           => ':Attribute harus :digits digit.',
    'digits_between'   => ':Attribute harus antara :min dan :max digit.',
    'email'            => ':Attribute harus berupa alamat email yang valid.',
    'exists'           => ':Attribute yang dipilih tidak ditemukan.',
    'in'               => ':Attribute yang dipilih tidak valid.',
    'integer'          => ':Attribute harus berupa angka bulat.',
    'max'              => [
        'numeric' => ':Attribute tidak boleh lebih dari :max.',
        'string'  => ':Attribute tidak boleh lebih dari :max karakter.',
        'array'   => ':Attribute tidak boleh lebih dari :max item.',
        'file'    => ':Attribute tidak boleh lebih dari :max kilobyte.',
    ],
    'min'              => [
        'numeric' => ':Attribute minimal :min.',
        'string'  => ':Attribute minimal :min karakter.',
        'array'   => ':Attribute minimal :min item.',
        'file'    => ':Attribute minimal :min kilobyte.',
    ],
    'not_regex'        => 'Format :attribute tidak valid.',
    'numeric'          => ':Attribute harus berupa angka.',
    'regex'            => 'Format :attribute tidak valid.',
    'required'         => ':Attribute wajib diisi.',
    'required_if'      => ':Attribute wajib diisi.',
    'required_with'    => ':Attribute wajib diisi bila :values diisi.',
    'required_without' => ':Attribute wajib diisi bila :values tidak diisi.',
    'same'             => ':Attribute dan :other harus sama.',
    'string'           => ':Attribute harus berupa teks.',
    'unique'           => ':Attribute sudah terdaftar.',
    'url'              => ':Attribute harus berupa alamat web yang valid.',

    'custom' => [
        // Chat: the not_regex rule refuses script-like input (H06)
        'message' => [
            'not_regex' => 'Pesan berisi kode yang tidak diizinkan (misalnya <script>). Hapus bagian itu lalu kirim lagi.',
        ],
    ],

    // Field names as the user sees them
    'attributes' => [
        'name'                  => 'nama',
        'phone'                 => 'nomor HP',
        'email'                 => 'email',
        'password'              => 'kata sandi',
        'password_confirmation' => 'konfirmasi kata sandi',
        'current_password'      => 'kata sandi saat ini',
        'credential'            => 'nomor HP atau email',
        'identifier'            => 'email atau nomor HP',
        'subject'               => 'judul',
        'description'           => 'detail laporan',
        'message'               => 'pesan',
        'rating'                => 'penilaian',
        'rating_comment'        => 'komentar',
        'department'            => 'bagian',
        'role'                  => 'peran',
        'resident_name'         => 'nama warga',
        'priority'              => 'prioritas',
        'admin_category'        => 'kategori',
        'admin_priority'        => 'prioritas',
        'admin_pic'             => 'bagian (PIC)',
        'sla_deadline'          => 'batas waktu',
        'sla_reason'            => 'alasan',
        'resolution_notes'      => 'catatan penyelesaian',
        'status'                => 'status',
    ],
];
