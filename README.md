# Relay

A file delivery app for a freelancer: send a client a link instead of an attachment, watch whether
they opened it, and take the link back when the job is done. Built with Laravel 13.

![Deliveries](docs/screenshots/01-deliveries.png)

## What it does

- **Links expire because the URL says so.** Every client link is a signed URL whose signature
  expires at the delivery's own `expires_at`. No database lookup can make an old link work again,
  and there is no token table to keep clean.
- **A link can also be withdrawn, used up or closed early.** Revoking sets `revoked_at`; a download
  limit counts every file that leaves; an expired delivery stays closed even if someone kept a
  valid signature. All three land on the same 410 page that tells the client to ask for a new link.
- **Every download is counted and attributed.** A row per download with the file, the time and a
  hashed address, plus counters on the delivery and on each file. The app can say "opened four
  times, last Tuesday", which is the question a freelancer actually asks.
- **Passwords are optional and separate from the link.** With a password set, the page shows a
  form first, the unlock lives in the session, and a direct file download is refused until it is
  unlocked. The password is hashed; nothing is stored in the clear.
- **Upload requests are the same idea in reverse.** A signed, expiring link that takes a fixed
  number of files from the client, with a MIME allowlist and a 20 MB cap per file, and the uploads
  land in your inbox rather than your email.
- **Files never sit in `public/`.** Everything is on the private disk and streamed through a
  controller with the original filename, so a guessed path gets nothing.

| Delivery detail | Upload requests | What the client sees |
| --- | --- | --- |
| ![Detail](docs/screenshots/02-delivery-detail.png) | ![Uploads](docs/screenshots/03-upload-requests.png) | ![Client](docs/screenshots/04-client-page.png) |

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Database | SQLite by default, MySQL or Postgres by changing `.env` |
| Views | Blade, one stylesheet in `public/css/app.css`, no build step |
| Links | `URL::temporarySignedRoute`, validated by Laravel's `signed` middleware |
| Files | `local` disk under `storage/app/private`, streamed through controllers |
| Tests | PHPUnit 12, 33 tests |

## Requirements

- PHP 8.3 or newer with `pdo_sqlite`, `mbstring`, `dom`, `fileinfo`
- Composer 2

## Run it locally

```bash
git clone <this-repo> relay && cd relay
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Then open http://127.0.0.1:8000 and sign in:

```
email:    nour@relay.example
password: password
```

The seeder writes five deliveries covering every state (live, password protected, expired,
withdrawn, download limit reached) with real small files you can open, twelve download records
spread over the last three days, and three upload requests, one of which already has a signed NDA
in it. Every client, file and download is invented.

Two of the seeded links are worth opening: the first delivery's client page, and the upload request
"Signed NDA". Both are on the detail pages. One delivery is password protected; its password is
`kite2026`, and the point of it is to watch the download endpoint refuse an unsigned request.

## How the links work

`app/Services/FileVault.php` builds every link; `app/Services/PublicAccess.php` is the only thing
that decides whether one still works.

- **The signature is the credential.** `/d/1?expires=…&signature=…` is checked by Laravel before
  the controller runs. Tampering with the id or the expiry gives a 403 with no query at all.
- **The signature covers the POST too.** The password form and the upload form post back to a
  signed URL, not a plain one, so an unsigned request cannot reach either controller.
- **Signature expiry is not enough on its own.** Withdrawing a link, hitting the download limit or
  moving `expires_at` earlier all produce a 410 with a page that says what happened, because a
  client who kept the link deserves an answer better than "not found".
- **Downloads are counted before the bytes go out.** If the counter write fails, the client gets an
  error rather than a free file, which is the right way round for a limit that matters.
- **Addresses are hashed, not stored.** `sha256(ip + app key)` is enough to tell two downloads apart
  and not enough to identify anyone, which keeps the log honest under GDPR-shaped questions.

## Tests

```bash
php artisan test
```

33 tests, 91 assertions, in-memory SQLite and a faked private disk.

| File | Covers |
| --- | --- |
| `DeliveryTest` | Guest redirects, sign in, storing files privately, hashing the password, refusing a past expiry and an empty file list, adding and removing files, withdrawing and restoring a link, deleting a delivery and its files, the owner downloading without touching the count, and the index showing every state |
| `PublicLinkTest` | A signed link opening without a login, unsigned and tampered links refused, an expired signature refused, withdrawn / expired / used-up deliveries returning 410, download counting with a hashed address, a file from another delivery not reachable, and the password gate on the page and on the download |
| `UploadTest` | Opening an upload link without a login, uploading and seeing it as the owner, the link stopping at its file limit, a PHP script refused, expired and withdrawn links closed, unsigned requests refused, and the owner downloading a client upload |

## Decisions worth arguing about

- **Signed URLs instead of tokens in a table.** Nothing to expire, nothing to clean up, and the
  expiry is in the link the client holds. The trade-off is that a link cannot be edited, only
  revoked or replaced.
- **A 410, not a 404.** A client with a dead link needs to know it expired rather than think they
  typed it wrong. The page says which limit was hit.
- **Download counting is per file, not per visit.** It answers "did they get the guidelines PDF",
  which is the question that matters, and it makes a limit on a single archive honest.
- **Uploads get a MIME allowlist.** A client upload is the one place an outsider writes to the
  server, so the allowlist is short, the size cap is 20 MB, and nothing is ever served from the
  storage directory as PHP.
- **No email sending.** The link is shown with a copy button. Wiring up mail would hide the one
  decision this app wants you to see: what exactly you are handing over, and when it dies.

## If this went to production

Put the files on S3 with server-side encryption, add a virus scan on client uploads, send the link
by email with a per-recipient expiry, add a "notify me when they download" webhook, and give the
client a way to report a broken link without emailing you.

## License

MIT. See [LICENSE](LICENSE).
