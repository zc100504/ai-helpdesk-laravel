<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * DEF-4 (UAT 2026-11-14): validation messages follow the page language —
 * Indonesian by default (lang/id/validation.php), English when the villager
 * chose EN — instead of Laravel's English defaults on Indonesian pages.
 */
class ValidationMessagesTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    private function registration(string $phone): array
    {
        return [
            'name' => 'Wayan Sudana',
            'phone' => $phone,
            'email' => '',
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
        ];
    }

    public function test_duplicate_phone_on_register_is_explained_in_indonesian(): void
    {
        $taken = $this->villager()->phone;

        $this->from('/register')->post('/register', $this->registration($taken))
            ->assertSessionHasErrors(['phone' => 'Nomor HP sudah terdaftar.']);
    }

    public function test_duplicate_phone_message_is_english_for_an_english_page(): void
    {
        $taken = $this->villager()->phone;

        $this->withSession(['locale' => 'en'])->from('/register')->post('/register', $this->registration($taken))
            ->assertSessionHasErrors(['phone' => 'The phone number has already been taken.']);
    }

    public function test_script_in_a_chat_message_gets_a_clear_indonesian_message(): void
    {
        $this->postJson(route('chat.send'), ['message' => '<script>alert(1)</script> halo'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.message.0', 'Pesan berisi kode yang tidak diizinkan (misalnya <script>). Hapus bagian itu lalu kirim lagi.');
    }

    public function test_required_fields_are_named_in_indonesian(): void
    {
        $this->actingAs($this->villager())->from(route('ticket.create'))
            ->post(route('ticket.store'), ['subject' => '', 'description' => ''])
            ->assertSessionHasErrors(['subject' => 'Judul wajib diisi.', 'description' => 'Detail laporan wajib diisi.']);
    }
}
