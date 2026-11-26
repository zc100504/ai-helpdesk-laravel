@extends('layouts.villager', ['back' => [route('home'), 'Home', 'Beranda'], 'hideBell' => true])

{{--
    Kebijakan Privasi (/privasi, public). Added 2026-11-22: Google's OAuth
    consent screen needs a privacy policy URL before the Drive app can be
    published (DO12), and the login/register pages linked to nothing.
    Every statement here describes what the code actually does — update it
    when data handling changes (new processor, new field, retention rule).
--}}

@section('title', 'Kebijakan Privasi')

@php
    $sections = [
        [
            'Who runs Bantu Desa', 'Siapa pengelola Bantu Desa',
            [
                ['Bantu Desa is the online helpdesk of Desa Punggul (Abiansemal, Badung, Bali). It was built as a final-year project at HELP University for the village, which decides how the information is used.',
                 'Bantu Desa adalah layanan bantuan daring Desa Punggul (Abiansemal, Badung, Bali). Layanan ini dibuat sebagai proyek tugas akhir di HELP University untuk desa, dan desa yang menentukan bagaimana informasi digunakan.'],
            ],
        ],
        [
            'What we collect', 'Data yang kami kumpulkan',
            [
                ['Your account: name, phone number, email address (optional) and password. The password is stored only in scrambled (hashed) form — nobody can read it.',
                 'Akun Anda: nama, nomor HP, alamat email (tidak wajib) dan kata sandi. Kata sandi hanya disimpan dalam bentuk acak (hash) — tidak ada yang bisa membacanya.'],
                ['Your chats with Sari, also when you chat without an account.',
                 'Percakapan Anda dengan Sari, termasuk saat Anda chat tanpa akun.'],
                ['Your reports: subject, description, your contact details at the time of sending, their progress, and your rating and comment.',
                 'Laporan Anda: judul, isi, kontak Anda saat laporan dikirim, perkembangannya, serta penilaian dan komentar Anda.'],
                ['Technical data needed to keep the service safe: your IP address (in the activity log and for limiting repeated attempts) and a session cookie that keeps you signed in.',
                 'Data teknis untuk menjaga keamanan layanan: alamat IP Anda (di catatan aktivitas dan untuk membatasi percobaan berulang) dan cookie sesi agar Anda tetap masuk.'],
            ],
        ],
        [
            'Why we use it', 'Untuk apa data digunakan',
            [
                ['To answer your questions, to send your report to the right village office section and keep you informed about it, to sign you in and reset a forgotten password, and to protect the service from misuse.',
                 'Untuk menjawab pertanyaan Anda, meneruskan laporan Anda ke bagian kantor desa yang tepat dan memberi kabar perkembangannya, untuk masuk ke akun dan mengatur ulang kata sandi yang lupa, serta untuk melindungi layanan dari penyalahgunaan.'],
                ['When a report has been solved, a short summary without names, phone numbers or addresses is added to Sari\'s knowledge, so Sari can help other residents with the same problem.',
                 'Setelah laporan selesai, ringkasan singkat tanpa nama, nomor HP atau alamat ditambahkan ke pengetahuan Sari, agar Sari bisa membantu warga lain dengan masalah yang sama.'],
                ['We do not sell your data and we do not use it for advertising.',
                 'Kami tidak menjual data Anda dan tidak menggunakannya untuk iklan.'],
            ],
        ],
        [
            'Who can see it', 'Siapa yang bisa melihatnya',
            [
                ['Village staff: the administrator, the staff of the section your report is assigned to, and for urgent or high-priority reports the Kepala Desa or Sekretaris Desa. Staff see a report only after the administrator has assigned it.',
                 'Petugas desa: admin, petugas bagian yang menangani laporan Anda, dan untuk laporan darurat atau prioritas tinggi Kepala Desa atau Sekretaris Desa. Petugas hanya melihat laporan setelah admin menugaskannya.'],
                ['Services that run Bantu Desa for us: Google Cloud (the server) and Supabase (the database), both in Seoul, South Korea; Cloudflare (secure connection and the "are you human" check); Google Gemini (the AI that writes Sari\'s answers and report summaries — it receives the text of your chats and reports); Google Drive (Sari\'s reference documents and the anonymous report summaries); Gmail (password-reset emails).',
                 'Layanan yang menjalankan Bantu Desa: Google Cloud (server) dan Supabase (basis data), keduanya di Seoul, Korea Selatan; Cloudflare (koneksi aman dan pemeriksaan "Anda manusia"); Google Gemini (AI yang menyusun jawaban Sari dan ringkasan laporan — menerima teks chat dan laporan Anda); Google Drive (dokumen referensi Sari dan ringkasan laporan tanpa identitas); Gmail (email atur ulang kata sandi).'],
                ['Bantu Desa uses the free version of Google Gemini. Under Google\'s terms for free use, Google may use the text it receives to improve its services. Please do not write sensitive information (such as ID card numbers, health or bank details) in the chat.',
                 'Bantu Desa memakai Google Gemini versi gratis. Menurut ketentuan Google untuk penggunaan gratis, Google dapat menggunakan teks yang diterimanya untuk meningkatkan layanannya. Mohon jangan menulis data sensitif (seperti NIK, data kesehatan atau rekening bank) di chat.'],
            ],
        ],
        [
            'Cookies and your browser', 'Cookie dan peramban Anda',
            [
                ['We use only the cookies the service needs: the session cookie and Cloudflare\'s security cookies. Your language, light/dark theme and sidebar choice are remembered in your own browser. There are no advertising or tracking cookies.',
                 'Kami hanya memakai cookie yang diperlukan: cookie sesi dan cookie keamanan Cloudflare. Pilihan bahasa, tema terang/gelap dan tampilan menu disimpan di peramban Anda sendiri. Tidak ada cookie iklan atau pelacak.'],
            ],
        ],
        [
            'How long we keep it', 'Berapa lama data disimpan',
            [
                ['Reports and chats are kept as part of the village\'s service records. Accounts are deactivated rather than deleted, so a report\'s history stays complete. Ask the village office if you want your account or data removed.',
                 'Laporan dan chat disimpan sebagai bagian dari catatan layanan desa. Akun dinonaktifkan, bukan dihapus, agar riwayat laporan tetap lengkap. Hubungi kantor desa jika Anda ingin akun atau data Anda dihapus.'],
                ['To protect against data loss, the database is copied every night. Each copy is encrypted before it is stored, so it cannot be read without the village\'s key, and is kept in a private Google Cloud storage area in Seoul for 30 days and on GitHub for 7 days, then deleted automatically. Data you ask us to delete therefore disappears from the backups within 30 days.',
                 'Untuk mencegah kehilangan data, basis data disalin setiap malam. Setiap salinan dienkripsi sebelum disimpan, sehingga tidak bisa dibaca tanpa kunci milik desa, lalu disimpan di penyimpanan Google Cloud pribadi di Seoul selama 30 hari dan di GitHub selama 7 hari, kemudian dihapus otomatis. Data yang Anda minta untuk dihapus akan hilang dari salinan cadangan dalam 30 hari.'],
            ],
        ],
        [
            'Your rights', 'Hak Anda',
            [
                ['Under Indonesia\'s Personal Data Protection Law (UU No. 27 Tahun 2022) you may ask to see your data, correct it, or have it deleted, and you may withdraw your consent. You can change your name, phone number, email and password yourself under Profile and Settings.',
                 'Berdasarkan Undang-Undang Pelindungan Data Pribadi (UU No. 27 Tahun 2022), Anda berhak meminta salinan data Anda, memperbaikinya, atau menghapusnya, dan dapat menarik persetujuan Anda. Nama, nomor HP, email dan kata sandi dapat Anda ubah sendiri di menu Profil dan Pengaturan.'],
            ],
        ],
    ];
@endphp

@section('content')
<article class="space-y-8">
    <header>
        <x-t tag="h1" class="text-[26px] font-extrabold tracking-[-0.02em] text-[#0F1A12] dark:text-[#E6ECE8]" en="Privacy Policy" id="Kebijakan Privasi" />
        <x-t tag="p" class="mt-2 text-sm text-[#4A5E50] dark:text-[#9AAEA1]"
             en="How Bantu Desa uses the information you give us. Last updated 25 November 2026."
             id="Cara Bantu Desa menggunakan informasi yang Anda berikan. Terakhir diperbarui 25 November 2026." />
    </header>

    @foreach ($sections as [$titleEn, $titleId, $paragraphs])
        <section class="space-y-3">
            <x-t tag="h2" class="text-[17px] font-bold text-[#1A4731] dark:text-[#8FD3AC]" :en="$titleEn" :id="$titleId" />
            @foreach ($paragraphs as [$en, $id])
                <x-t tag="p" class="text-[15px] leading-relaxed text-[#0F1A12]/85 dark:text-[#E6ECE8]/85" :en="$en" :id="$id" />
            @endforeach
        </section>
    @endforeach

    <section id="kontak" class="space-y-3 rounded-2xl border border-gray-200 dark:border-white/10 bg-white dark:bg-[#161E1A] p-5">
        <x-t tag="h2" class="text-[17px] font-bold text-[#1A4731] dark:text-[#8FD3AC]" en="Contact" id="Kontak" />
        <x-t tag="p" class="text-[15px] leading-relaxed" en="Questions or requests about your data — Kantor Desa Punggul:" id="Pertanyaan atau permintaan tentang data Anda — Kantor Desa Punggul:" />
        <p class="text-[15px]">
            <a href="mailto:ppidpungguljaya@gmail.com" class="font-semibold text-[#1A4731] underline underline-offset-2 dark:text-[#8FD3AC]">ppidpungguljaya@gmail.com</a>
            · <a href="tel:+6236117993304" class="font-semibold text-[#1A4731] underline underline-offset-2 dark:text-[#8FD3AC]">036117993304</a>
        </p>
    </section>
</article>
@endsection
