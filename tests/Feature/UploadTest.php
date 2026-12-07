<?php

namespace Tests\Feature;

use App\Models\ClientUpload;
use App\Models\UploadRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private UploadRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->user = User::factory()->create();
        $this->request = UploadRequest::factory()->create(['max_files' => 2]);
    }

    private function link(mixed $expiresAt = null): string
    {
        return URL::temporarySignedRoute('public.upload.show', $expiresAt ?? $this->request->expires_at, [
            'uploadRequest' => $this->request->id,
        ]);
    }

    private function postLink(): string
    {
        return URL::temporarySignedRoute('public.upload.store', $this->request->expires_at, [
            'uploadRequest' => $this->request->id,
        ]);
    }

    public function test_a_client_can_open_the_upload_page_without_signing_in(): void
    {
        $this->get($this->link())->assertOk()->assertSee($this->request->title);
    }

    public function test_a_client_can_upload_files_and_the_owner_sees_them(): void
    {
        $this->post($this->postLink(), [
            'files' => [UploadedFile::fake()->create('logo.ai', 40, 'application/postscript')],
        ])->assertSessionHasNoErrors();

        $upload = ClientUpload::sole();

        $this->assertSame('logo.ai', $upload->original_name);
        Storage::disk('local')->assertExists($upload->stored_path);

        $this->actingAs($this->user)
            ->get(route('uploads.show', $this->request))
            ->assertOk()
            ->assertSee('logo.ai');
    }

    public function test_the_link_only_takes_the_number_of_files_it_promised(): void
    {
        $this->post($this->postLink(), [
            'files' => [
                UploadedFile::fake()->create('one.pdf', 10, 'application/pdf'),
                UploadedFile::fake()->create('two.pdf', 10, 'application/pdf'),
            ],
        ])->assertSessionHasNoErrors();

        $this->post($this->postLink(), [
            'files' => [UploadedFile::fake()->create('three.pdf', 10, 'application/pdf')],
        ])->assertStatus(410);

        $this->assertSame(2, ClientUpload::count());
    }

    public function test_a_script_is_not_an_accepted_upload(): void
    {
        $this->post($this->postLink(), [
            'files' => [UploadedFile::fake()->create('shell.php', 2, 'text/x-php')],
        ])->assertSessionHasErrors('files.0');

        $this->assertSame(0, ClientUpload::count());
    }

    public function test_an_expired_upload_link_is_closed(): void
    {
        $this->request->update(['expires_at' => now()->subDay()]);

        $this->get($this->link(now()->addDay()))->assertStatus(410);
    }

    public function test_a_withdrawn_upload_link_is_closed(): void
    {
        $this->request->update(['revoked_at' => now()]);

        $this->get($this->link())->assertStatus(410);
    }

    public function test_an_unsigned_upload_link_is_refused(): void
    {
        $this->get('/u/'.$this->request->id)->assertForbidden();
    }

    public function test_the_owner_can_download_what_the_client_sent(): void
    {
        $this->post($this->postLink(), [
            'files' => [UploadedFile::fake()->create('signed-nda.pdf', 12, 'application/pdf')],
        ]);

        $upload = ClientUpload::sole();

        $this->actingAs($this->user)
            ->get(route('uploads.download', $upload))
            ->assertOk()
            ->assertDownload('signed-nda.pdf');
    }
}
