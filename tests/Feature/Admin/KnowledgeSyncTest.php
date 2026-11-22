<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * "Perbarui Referensi Sari" on Laporan Masuk. UAT G09 (2026-11-22): the
 * admin only ever saw "dimulai, ID proses …" — the page now polls the
 * sync job and says in plain words what changed.
 */
class KnowledgeSyncTest extends TestCase
{
    use HelpdeskFactory, RefreshDatabase;

    public function test_starting_a_sync_shows_a_status_box_that_polls_the_job(): void
    {
        Http::fake(['rag.test/sync-drive' => Http::response(['status' => 'started', 'job_id' => 'ab12cd34'])]);
        $admin = $this->admin();

        $this->actingAs($admin)->from(route('admin.tickets.index'))
            ->post(route('admin.sync.drive'))
            ->assertRedirect(route('admin.tickets.index'))
            ->assertSessionHas('sync_job', 'ab12cd34')
            ->assertSessionMissing('success');   // one message only (UAT run 2: the result was missed)

        $page = $this->actingAs($admin)->withSession(['sync_job' => 'ab12cd34'])
            ->get(route('admin.tickets.index'))->assertOk()
            ->assertSee('id="bd-sync-status"', false)
            ->assertSee(route('admin.sync.drive.status', ['job_id' => 'ab12cd34']), false)
            ->getContent();

        // At the top of the page, above the greeting header
        $this->assertNotFalse($header = strpos($page, 'class="bd-h1'));
        $this->assertLessThan($header, strpos($page, 'id="bd-sync-status"'));
    }

    public function test_a_finished_sync_is_summarised_in_plain_indonesian(): void
    {
        Http::fake(['rag.test/sync-drive/job/ab12cd34' => Http::response([
            'status' => 'complete',
            'drive_sync' => ['total_files' => 21, 'downloaded' => 2, 'updated' => 1, 'removed' => 1, 'cached' => 17, 'errors' => 0],
        ])]);

        $this->actingAs($this->admin())->getJson(route('admin.sync.drive.status', ['job_id' => 'ab12cd34']))
            ->assertOk()
            ->assertExactJson(['done' => true, 'ok' => true, 'message' =>
                'Referensi Sari sudah sama dengan Google Drive (21 dokumen). Perubahan: 2 dokumen baru, '
                . '1 dokumen diperbarui, 1 dokumen dihapus (tidak ada lagi di Drive).']);
    }

    public function test_a_sync_with_nothing_to_change_says_so(): void
    {
        Http::fake(['rag.test/sync-drive/job/*' => Http::response([
            'status' => 'complete', 'drive_sync' => ['total_files' => 21, 'cached' => 21],
        ])]);

        $this->actingAs($this->admin())->getJson(route('admin.sync.drive.status', ['job_id' => 'ab12cd34']))
            ->assertJsonPath('message', 'Referensi Sari sudah sama dengan Google Drive (21 dokumen). Tidak ada perubahan.');
    }

    public function test_running_failed_and_lost_jobs(): void
    {
        $admin = $this->admin();
        $status = fn () => $this->actingAs($admin)->getJson(route('admin.sync.drive.status', ['job_id' => 'ab12cd34']));

        Http::fake(['rag.test/*' => Http::sequence()
            ->push(['status' => 'ingesting'])
            ->push(['status' => 'error', 'error' => 'Drive API unavailable'])
            ->push(['status' => 'not_found', 'job_id' => 'ab12cd34'])
            ->push('', 500)]);

        $status()->assertJson(['done' => false, 'ok' => true]);
        $status()->assertJson(['done' => true, 'ok' => false])
            ->assertJsonPath('message', 'Pembaruan Referensi Sari gagal: Drive API unavailable. Tidak ada dokumen yang dihapus.');
        $status()->assertJson(['done' => true, 'ok' => false]);
        $status()->assertJson(['done' => false, 'ok' => false]);   // AI service down: keep polling
    }

    public function test_status_is_admin_only_and_checks_the_job_id(): void
    {
        Http::fake();

        $this->actingAs($this->admin())->getJson(route('admin.sync.drive.status', ['job_id' => '../etc']))->assertStatus(400);
        $this->actingAs($this->pic())->get(route('admin.sync.drive.status', ['job_id' => 'ab12cd34']))
            ->assertRedirect(route('pic.tickets.index'));
        Http::assertNothingSent();
    }
}
