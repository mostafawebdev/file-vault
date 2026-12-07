<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\Download;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicLinkTest extends TestCase
{
    use RefreshDatabase;

    private Delivery $delivery;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/deliveries', [
            'title' => 'Brand refresh, round two',
            'client_name' => 'Atelier North',
            'message' => 'Round two is attached.',
            'expires_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'files' => [
                UploadedFile::fake()->create('brand-guidelines.pdf', 120, 'application/pdf'),
                UploadedFile::fake()->create('palette.csv', 4, 'text/csv'),
            ],
        ]);

        $this->delivery = Delivery::sole();
    }

    private function link(mixed $expiresAt = null): string
    {
        return URL::temporarySignedRoute('public.delivery.show', $expiresAt ?? $this->delivery->expires_at, [
            'delivery' => $this->delivery->id,
        ]);
    }

    private function unlockLink(): string
    {
        return URL::temporarySignedRoute('public.delivery.unlock', $this->delivery->expires_at, [
            'delivery' => $this->delivery->id,
        ]);
    }

    public function test_a_signed_link_opens_without_signing_in(): void
    {
        $this->get($this->link())
            ->assertOk()
            ->assertSee('Brand refresh, round two')
            ->assertSee('brand-guidelines.pdf')
            ->assertSee('palette.csv');
    }

    public function test_a_link_without_a_signature_is_refused(): void
    {
        $this->get('/d/'.$this->delivery->id)->assertForbidden();
    }

    public function test_a_tampered_link_is_refused(): void
    {
        $this->get($this->link().'&extra=1')->assertForbidden();
    }

    public function test_an_expired_signature_is_refused(): void
    {
        $this->get($this->link(now()->subMinute()))->assertForbidden();
    }

    public function test_a_withdrawn_link_shows_a_closed_page(): void
    {
        $this->delivery->update(['revoked_at' => now()]);

        $this->get($this->link())
            ->assertStatus(410)
            ->assertSee('This link is closed');
    }

    public function test_a_delivery_past_its_expiry_is_closed_even_with_a_valid_signature(): void
    {
        $this->delivery->update(['expires_at' => now()->subDay()]);

        $this->get($this->link(now()->addDay()))->assertStatus(410);
    }

    public function test_a_delivery_that_reached_its_download_limit_is_closed(): void
    {
        $this->delivery->update(['max_downloads' => 1, 'download_count' => 1]);

        $this->get($this->link())->assertStatus(410);
    }

    public function test_downloading_counts_the_download_and_keeps_the_address_hashed(): void
    {
        $file = $this->delivery->files->first();

        $url = URL::temporarySignedRoute('public.delivery.download', $this->delivery->expires_at, [
            'delivery' => $this->delivery->id,
            'file' => $file->id,
        ]);

        $this->get($url)->assertOk()->assertDownload('brand-guidelines.pdf');

        $this->assertSame(1, $this->delivery->fresh()->download_count);
        $this->assertSame(1, $file->fresh()->download_count);

        $download = Download::sole();

        $this->assertSame($file->id, $download->delivery_file_id);
        $this->assertSame(64, strlen($download->ip_hash));
        $this->assertStringNotContainsString('127.0.0.1', $download->ip_hash);
    }

    public function test_a_file_belonging_to_another_delivery_is_not_reachable(): void
    {
        $other = Delivery::factory()->create();
        $otherFile = $other->files()->create([
            'original_name' => 'secret.pdf',
            'stored_path' => 'deliveries/'.$other->id.'/secret.pdf',
            'size_bytes' => 10,
            'mime' => 'application/pdf',
            'checksum' => str_repeat('a', 64),
        ]);
        Storage::disk('local')->put($otherFile->stored_path, 'bytes');

        $url = URL::temporarySignedRoute('public.delivery.download', $this->delivery->expires_at, [
            'delivery' => $this->delivery->id,
            'file' => $otherFile->id,
        ]);

        $this->get($url)->assertNotFound();
        $this->assertSame(0, Download::count());
    }

    public function test_a_password_protected_delivery_asks_before_showing_files(): void
    {
        $this->delivery->update(['password_hash' => bcrypt('kite2026')]);

        $this->get($this->link())
            ->assertOk()
            ->assertSee('password protected')
            ->assertDontSee('palette.csv');
    }

    public function test_the_wrong_password_does_not_open_it(): void
    {
        $this->delivery->update(['password_hash' => bcrypt('kite2026')]);

        $this->post($this->unlockLink(), ['password' => 'wrong'])
            ->assertSessionHasErrors('password');

        $this->get($this->link())->assertDontSee('palette.csv');
    }

    public function test_the_right_password_opens_it_and_the_session_keeps_it_open(): void
    {
        $this->delivery->update(['password_hash' => bcrypt('kite2026')]);

        $this->post($this->unlockLink(), ['password' => 'kite2026'])
            ->assertRedirect();

        $this->get($this->link())
            ->assertOk()
            ->assertSee('palette.csv');
    }

    public function test_a_download_is_refused_until_the_password_is_entered(): void
    {
        $this->delivery->update(['password_hash' => bcrypt('kite2026')]);
        $file = $this->delivery->files->first();

        $url = URL::temporarySignedRoute('public.delivery.download', $this->delivery->expires_at, [
            'delivery' => $this->delivery->id,
            'file' => $file->id,
        ]);

        $this->get($url)->assertForbidden();
        $this->assertSame(0, Download::count());
    }
}
