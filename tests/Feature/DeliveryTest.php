<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\Download;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::factory()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Brand refresh, round two',
            'client_name' => 'Atelier North',
            'client_email' => 'design@ateliernorth.example',
            'message' => 'Round two is attached.',
            'expires_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'files' => [UploadedFile::fake()->create('brand-guidelines.pdf', 120, 'application/pdf')],
        ], $overrides);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/upload-requests')->assertRedirect('/login');
    }

    public function test_a_user_can_sign_in(): void
    {
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_a_delivery_stores_its_files_privately(): void
    {
        $this->actingAs($this->user)
            ->post('/deliveries', $this->payload())
            ->assertRedirect();

        $delivery = Delivery::sole();
        $file = $delivery->files->sole();

        $this->assertSame('brand-guidelines.pdf', $file->original_name);
        $this->assertSame('application/pdf', $file->mime);
        $this->assertStringStartsWith('deliveries/'.$delivery->id.'/', $file->stored_path);
        $this->assertSame(64, strlen($file->checksum));
        Storage::disk('local')->assertExists($file->stored_path);
        $this->assertSame(0, $delivery->download_count);
    }

    public function test_a_password_is_hashed_and_never_stored_in_the_clear(): void
    {
        $this->actingAs($this->user)->post('/deliveries', $this->payload(['password' => 'kite2026']));

        $delivery = Delivery::sole();

        $this->assertNotSame('kite2026', $delivery->password_hash);
        $this->assertTrue(password_verify('kite2026', $delivery->password_hash));
    }

    public function test_it_refuses_a_delivery_that_expires_in_the_past(): void
    {
        $this->actingAs($this->user)
            ->post('/deliveries', $this->payload(['expires_at' => now()->subDay()->format('Y-m-d H:i:s')]))
            ->assertSessionHasErrors('expires_at');

        $this->assertSame(0, Delivery::count());
    }

    public function test_it_refuses_a_delivery_with_no_files(): void
    {
        $this->actingAs($this->user)
            ->post('/deliveries', $this->payload(['files' => []]))
            ->assertSessionHasErrors('files');
    }

    public function test_a_file_can_be_added_and_removed(): void
    {
        $this->actingAs($this->user)->post('/deliveries', $this->payload());
        $delivery = Delivery::sole();

        $this->actingAs($this->user)->post(route('deliveries.files.store', $delivery), [
            'file' => UploadedFile::fake()->create('palette.csv', 4, 'text/csv'),
        ]);

        $this->assertCount(2, $delivery->fresh()->files);

        $added = $delivery->files()->where('original_name', 'palette.csv')->sole();

        $this->actingAs($this->user)
            ->delete(route('deliveries.files.destroy', [$delivery, $added]))
            ->assertRedirect();

        $this->assertCount(1, $delivery->fresh()->files);
        Storage::disk('local')->assertMissing($added->stored_path);
    }

    public function test_a_link_can_be_withdrawn_and_made_live_again(): void
    {
        $this->actingAs($this->user)->post('/deliveries', $this->payload());
        $delivery = Delivery::sole();

        $this->actingAs($this->user)->post(route('deliveries.revoke', $delivery));
        $this->assertTrue($delivery->fresh()->isRevoked());

        $this->actingAs($this->user)->post(route('deliveries.restore', $delivery));
        $this->assertFalse($delivery->fresh()->isRevoked());
    }

    public function test_deleting_a_delivery_removes_its_files(): void
    {
        $this->actingAs($this->user)->post('/deliveries', $this->payload());
        $delivery = Delivery::sole();
        $path = $delivery->files->sole()->stored_path;

        $this->actingAs($this->user)
            ->delete(route('deliveries.destroy', $delivery))
            ->assertRedirect(route('deliveries.index'));

        $this->assertSame(0, Delivery::count());
        Storage::disk('local')->assertMissing($path);
    }

    public function test_the_owner_can_download_their_own_file_without_adding_to_the_count(): void
    {
        $this->actingAs($this->user)->post('/deliveries', $this->payload());
        $delivery = Delivery::sole();
        $file = $delivery->files->sole();

        $this->actingAs($this->user)
            ->get(route('deliveries.files.download', [$delivery, $file]))
            ->assertOk()
            ->assertDownload('brand-guidelines.pdf');

        $this->assertSame(0, $delivery->fresh()->download_count);
        $this->assertSame(0, Download::count());
    }

    public function test_the_index_shows_live_and_closed_deliveries(): void
    {
        $this->actingAs($this->user)->post('/deliveries', $this->payload(['title' => 'Live delivery']));
        $this->actingAs($this->user)->post('/deliveries', $this->payload([
            'title' => 'Expired delivery',
            'expires_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ]));

        Delivery::where('title', 'Expired delivery')->update(['expires_at' => now()->subDay()]);

        $this->actingAs($this->user)
            ->get('/')
            ->assertOk()
            ->assertSee('Live delivery')
            ->assertSee('Expired delivery')
            ->assertSee('Expired');
    }
}
