<?php

namespace Database\Seeders;

use App\Models\ClientUpload;
use App\Models\Delivery;
use App\Models\Download;
use App\Models\UploadRequest;
use App\Models\User;
use App\Services\FileVault;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Invented demo data: a freelancer's outbox of client deliveries, some live,
 * one expired, one withdrawn, one used up, plus a couple of upload requests.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Nour Hamed',
            'email' => 'nour@relay.example',
            'password' => 'password',
        ]);

        $deliveries = [
            [
                'title' => 'Brand refresh, round two',
                'client_name' => 'Atelier North',
                'client_email' => 'design@ateliernorth.example',
                'message' => "Hi team,\n\nRound two is attached: the wordmark, the palette and the guidelines PDF. Download the lot or just what you need.\n\nNour",
                'expires_in_days' => 7,
                'max_downloads' => null,
                'downloads' => 12,
                'files' => [
                    ['brand-guidelines.pdf', 'application/pdf', 'pdf'],
                    ['wordmark-final.svg', 'image/svg+xml', 'svg'],
                    ['palette.csv', 'text/csv', 'csv'],
                ],
            ],
            [
                'title' => 'Website handover pack',
                'client_name' => 'Kite & Co',
                'client_email' => 'ops@kiteandco.example',
                'message' => "Everything you need to run the site without me: the export, the readme and the credentials sheet (the passwords are in a separate message).",
                'expires_in_days' => 3,
                'max_downloads' => 20,
                'downloads' => 4,
                'password' => 'kite2026',
                'files' => [
                    ['site-export.zip', 'application/zip', 'zip'],
                    ['handover-notes.md', 'text/markdown', 'md'],
                    ['content-inventory.csv', 'text/csv', 'csv'],
                ],
            ],
            [
                'title' => 'Photography selects',
                'client_name' => 'Studio Maram',
                'client_email' => 'hello@studiomaram.example',
                'message' => "The 24 selects from Tuesday's shoot, full resolution.",
                'expires_in_days' => -2,
                'max_downloads' => null,
                'downloads' => 6,
                'files' => [
                    ['selects-contact-sheet.pdf', 'application/pdf', 'pdf'],
                    ['selects-list.txt', 'text/plain', 'txt'],
                ],
            ],
            [
                'title' => 'Contract pack',
                'client_name' => 'Delta Legal',
                'client_email' => 'admin@deltalegal.example',
                'message' => 'Signed master agreement and the two annexes.',
                'expires_in_days' => 14,
                'max_downloads' => null,
                'downloads' => 1,
                'revoked' => true,
                'files' => [
                    ['master-agreement.pdf', 'application/pdf', 'pdf'],
                ],
            ],
            [
                'title' => 'Icon set v3',
                'client_name' => 'Bluefin',
                'client_email' => 'product@bluefin.example',
                'message' => 'Third pass on the icon set, five downloads only so keep it on the shared drive.',
                'expires_in_days' => 5,
                'max_downloads' => 5,
                'downloads' => 5,
                'files' => [
                    ['icons-v3.zip', 'application/zip', 'zip'],
                ],
            ],
        ];

        foreach ($deliveries as $index => $row) {
            $delivery = Delivery::create([
                'title' => $row['title'],
                'client_name' => $row['client_name'],
                'client_email' => $row['client_email'],
                'message' => $row['message'],
                'expires_at' => now()->addDays($row['expires_in_days']),
                'max_downloads' => $row['max_downloads'],
                'download_count' => $row['downloads'],
                'password_hash' => isset($row['password']) ? bcrypt($row['password']) : null,
                'revoked_at' => ($row['revoked'] ?? false) ? now()->subHours(3) : null,
                'created_at' => now()->subDays(6 - $index),
                'updated_at' => now()->subDays(6 - $index),
            ]);

            $files = [];

            foreach ($row['files'] as [$name, $mime, $kind]) {
                $path = 'deliveries/'.$delivery->id.'/'.$name;
                Storage::disk(FileVault::DISK)->put($path, $this->content($kind, $name));

                $files[] = $delivery->files()->create([
                    'original_name' => $name,
                    'stored_path' => $path,
                    'size_bytes' => Storage::disk(FileVault::DISK)->size($path),
                    'mime' => $mime,
                    'checksum' => hash('sha256', Storage::disk(FileVault::DISK)->get($path)),
                    'download_count' => (int) floor($row['downloads'] / count($row['files'])),
                ]);
            }

            for ($i = 0; $i < $row['downloads']; $i++) {
                Download::create([
                    'delivery_id' => $delivery->id,
                    'delivery_file_id' => $files[$i % count($files)]->id,
                    'ip_hash' => hash('sha256', '203.0.113.'.(10 + $i).'|'.config('app.key')),
                    'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                    'downloaded_at' => now()->subHours(70 - ($i * 3)),
                ]);
            }
        }

        $requests = [
            ['Logo source files', 'Atelier North', 'Could you send the .ai files and the fonts you used? Anything you have is fine.', 14, 5, false],
            ['Signed NDA', 'Delta Legal', 'One PDF is enough. The template is attached to the email I sent.', 3, 1, false],
            ['Product shots', 'Bluefin', 'Raw files from the shoot, please.', -1, 6, false],
        ];

        foreach ($requests as [$title, $client, $note, $days, $maxFiles, $revoked]) {
            $uploadRequest = UploadRequest::create([
                'title' => $title,
                'client_name' => $client,
                'note' => $note,
                'expires_at' => now()->addDays($days),
                'max_files' => $maxFiles,
                'revoked_at' => $revoked ? now()->subDay() : null,
            ]);

            if ($title === 'Signed NDA') {
                $path = 'uploads/'.$uploadRequest->id.'/signed-nda.pdf';
                Storage::disk(FileVault::DISK)->put($path, $this->content('pdf', 'signed-nda.pdf'));

                ClientUpload::create([
                    'upload_request_id' => $uploadRequest->id,
                    'original_name' => 'signed-nda.pdf',
                    'stored_path' => $path,
                    'size_bytes' => Storage::disk(FileVault::DISK)->size($path),
                    'mime' => 'application/pdf',
                    'uploader_ip_hash' => hash('sha256', '198.51.100.4|'.config('app.key')),
                    'uploaded_at' => now()->subHours(5),
                ]);
            }
        }
    }

    /** Small, real files so the demo has something to download and open. */
    private function content(string $kind, string $name): string
    {
        return match ($kind) {
            'pdf' => $this->pdf($name),
            'svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 40"><rect width="120" height="40" fill="#0e7490"/><text x="10" y="26" font-family="Helvetica" font-size="14" fill="#fff">Demo mark</text></svg>',
            'csv' => "name,hex,usage\nDeep teal,#0e7490,primary\nSand,#e7d3b3,secondary\nInk,#101828,text\n",
            'zip' => "PK\x03\x04 demo archive placeholder for the seeded delivery\n",
            'md' => "# Handover notes\n\nThis file is invented demo content.\n\n1. The site is a static export.\n2. Deploys go out from the main branch.\n3. Ask Nour before touching the redirects.\n",
            default => "This is invented demo content for the {$name} file.\n",
        };
    }

    private function pdf(string $name): string
    {
        $body = "BT /F1 16 Tf 72 760 Td (Demo document: {$name}) Tj ET\nBT /F1 11 Tf 72 730 Td (Invented content for a portfolio demo.) Tj ET";

        return "%PDF-1.4\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            ."4 0 obj << /Length ".strlen($body)." >> stream\n".$body."\nendstream endobj\n"
            ."5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            ."trailer << /Root 1 0 R >>\n%%EOF\n";
    }
}
