# kakak beradik

Aplikasi kecil untuk tiga sahabat: landing page foto, profil publik, dashboard anggota, informasi personal, dan postingan foto.

## Stack dan keputusan

- Laravel 12 + PHP 8.2 untuk development lokal saat ini.
- Blade, Vite, Tailwind CSS v4, Alpine.js, Fraunces Variable, dan Figtree Variable.
- Supabase Postgres untuk database dan Supabase Storage melalui disk S3-compatible `media`.
- Sesi cookie, cache database, log stderr, dan timezone tampilan Asia/Jakarta.
- Deployment target: Vercel Container Runtime dengan `Dockerfile` + FrankenPHP + `Caddyfile`.

## Menjalankan lokal

Prasyarat: PHP 8.2+, Composer, Node.js/npm.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm.cmd install
npm.cmd run assets
npm.cmd run build
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka `http://127.0.0.1:8000`. Nilai seed akun diisi melalui `.env` lokal menggunakan nama variabel `SEED_PASSWORD_*`. Jangan memasukkan `.env` ke Git.

## Environment penting

| Variabel | Kegunaan |
|---|---|
| `APP_KEY`, `APP_URL`, `APP_ENV`, `APP_DEBUG` | konfigurasi Laravel; production memakai key stabil dan debug false |
| `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | koneksi Supabase; runtime gunakan pooler transaction |
| `SESSION_DRIVER=cookie`, `SESSION_SECURE_COOKIE=true` | sesi stateless untuk serverless |
| `CACHE_STORE=database`, `LOG_CHANNEL=stderr` | rate limit lintas instance dan log runtime |
| `MEDIA_DISK=s3`, `MEDIA_S3_KEY`, `MEDIA_S3_SECRET`, `MEDIA_S3_REGION`, `MEDIA_S3_BUCKET`, `MEDIA_S3_ENDPOINT` | Supabase Storage S3-compatible; rahasia hanya di server |
| `SEED_PASSWORD_JELA`, `SEED_PASSWORD_LENE`, `SEED_PASSWORD_WILLI` | password awal akun, hanya dipakai jika akun belum ada |

Untuk Supabase Storage, buat bucket publik bernama pilihan sendiri, lalu isi endpoint S3 dan kredensial server. Jangan pernah memakai secret sebagai variabel `VITE_*`.

## Database dan keamanan

Migration membuat tabel `members`, `member_facts`, `posts`, dan tabel cache Laravel. Pada PostgreSQL migration mengaktifkan RLS untuk tabel aplikasi dan cache. Laravel terhubung dengan role server yang sesuai.

Upload divalidasi ulang oleh Laravel. Format yang didukung termasuk JPEG, PNG, WebP, HEIC, dan HEIF. Browser lebih dulu mengecilkan foto menjadi WebP—maksimum 800px untuk foto profil dan 1600px untuk postingan—dengan batas 5MB untuk foto profil dan postingan.

Runtime production mengizinkan request multipart hingga 12MB dan file upload hingga 10MB; Laravel tetap membatasi setiap gambar pada 5MB.

## Deploy Vercel

1. Buat repository GitHub **privat**, lalu push source tanpa `.env`, `doc_kakakberadik/`, atau file prompt.
2. Buat project Supabase dan catat host pooler, port, database, username, password, endpoint Storage, bucket, dan kredensial server.
3. Import repository ke Vercel.
4. Isi environment variables production di Vercel. Gunakan `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `DB_CONNECTION=pgsql`, `CACHE_STORE=database`, dan `MEDIA_DISK=s3`.
5. Jalankan migration dari mesin yang memiliki koneksi DDL Supabase:

   ```powershell
   php artisan migrate --force
   php artisan db:seed --force
   ```

6. Deploy ulang Vercel dan cek landing page, login, dashboard, upload foto, serta halaman postingan.

Jika terjadi 502, cek `PORT`, `Caddyfile`, log runtime, dan koneksi database. Jika gambar tidak muncul, periksa bucket publik, endpoint, `MEDIA_DISK`, dan URL Storage.

## Testing dan QA

```powershell
php artisan test
npm.cmd run assets
npm.cmd run build
```

Test mencakup profil, login case-insensitive, proteksi dashboard, otorisasi postingan, edit informasi, dan perubahan password. Database test menggunakan SQLite memory agar tidak mengubah database lokal.

Komentar yang dihapus disimpan sebagai soft delete. Untuk pembersihan manual komentar
yang lebih tua dari satu hari, jalankan php artisan comments:purge-deleted.

## Mengubah konten

- Data awal akun dan informasi berada di `database/seeders/`.
- Aset sumber berada di `doc_kakakberadik/` lokal dan hasil optimasinya di `public/images/`.
- Jalankan `npm.cmd run assets` setelah mengganti aset sumber.

## Kredit

Teknik glass/fallback dibuat sebagai CSS proyek sendiri dengan token warna dari aset yang disediakan. Tidak ada potongan kode eksternal yang disalin.
