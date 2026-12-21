# kakak beradik

Aplikasi kecil untuk tiga sahabat: landing page foto, profil publik, dashboard anggota, serta dua halaman ucapan kelulusan.

## Stack dan keputusan

- Laravel 12 + PHP 8.2 untuk development lokal saat ini. Laravel 13 memerlukan PHP 8.3+, sehingga image deployment memakai PHP 8.3 FrankenPHP.
- Blade, Vite, Tailwind CSS v4, Alpine.js, Fraunces Variable, dan Figtree Variable. Font di-host dari bundle npm.
- Supabase Postgres untuk database dan Supabase Storage melalui disk S3-compatible `media`.
- Sesi cookie, cache database, log stderr, timezone tampilan Asia/Jakarta.
- Deployment target: Vercel Container Runtime dengan `Dockerfile` + FrankenPHP + `Caddyfile`.
- Konten personal awal sengaja netral dan bertanda `TODO`; ubah melalui seeder/database sebelum dipublikasikan.

## Menjalankan lokal

Prasyarat: PHP 8.2+, Composer, Node.js/npm.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm.cmd install
npm.cmd run assets
npm.cmd run build
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Buka `http://127.0.0.1:8000`. Nilai seed akun dan jawaban gerbang diisi melalui `.env` lokal menggunakan nama variabel `SEED_PASSWORD_*` dan `GRAD_ANSWER_*`. Jangan memasukkan `.env` ke git.

## Environment penting

| Variabel | Kegunaan |
|---|---|
| `APP_KEY`, `APP_URL`, `APP_ENV`, `APP_DEBUG` | konfigurasi Laravel; production memakai key stabil dan debug false |
| `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | koneksi Supabase; runtime gunakan pooler transaction |
| `SESSION_DRIVER=cookie`, `SESSION_SECURE_COOKIE=true` | sesi stateless untuk serverless |
| `CACHE_STORE=database`, `LOG_CHANNEL=stderr` | rate limit lintas instance dan log runtime |
| `MEDIA_DISK=s3`, `MEDIA_S3_KEY`, `MEDIA_S3_SECRET`, `MEDIA_S3_REGION`, `MEDIA_S3_BUCKET`, `MEDIA_S3_ENDPOINT` | Supabase Storage S3-compatible; rahasia hanya di server |
| `SEED_PASSWORD_JELA`, `SEED_PASSWORD_LENE`, `SEED_PASSWORD_WILLI` | password awal seeder, hanya dipakai jika akun belum ada |
| `GRAD_ANSWER_JELA`, `GRAD_ANSWER_LENE` | jawaban gerbang; yang disimpan database hanya hash |

Untuk Supabase Storage, buat bucket publik bernama pilihan sendiri, lalu isi endpoint S3 dari project Supabase dan kredensial server. Jangan pernah memakai service-role key atau secret sebagai variabel `VITE_*`.

## Database dan keamanan

Migration membuat `members`, `member_facts`, `posts`, dan `graduates`. Cache Laravel tetap memakai tabel bawaan. Pada PostgreSQL migration mengaktifkan RLS untuk tabel aplikasi dan cache tanpa policy publik. Laravel terhubung dengan role server yang sesuai; REST anon Supabase tidak diberi jalur baca otomatis.

Upload divalidasi ulang oleh Laravel. Browser lebih dulu mengecilkan foto menjadi WebP (maksimum 800px untuk foto profil, 1600px untuk postingan, target 2MB), tetapi validasi server tetap menjadi sumber kebenaran.

## Deploy Vercel

1. Buat repository GitHub **privat**, push source tanpa `.env`, `doc_kakakberadik/`, atau file prompt.
2. Buat project Supabase dan catat host pooler, port, database, username, password, endpoint Storage, bucket, dan kredensial server.
3. Import repository ke Vercel. Pilih project name `kakakberadik` bila tersedia agar domain menjadi `kakakberadik.vercel.app`.
4. Isi environment variables production di Vercel. Gunakan `APP_URL=https://kakakberadik.vercel.app`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `DB_CONNECTION=pgsql`, `CACHE_STORE=database`, dan `MEDIA_DISK=s3`.
5. Jalankan migration dari mesin yang memiliki koneksi DDL Supabase (session pooler/direct), bukan transaction pooler:

   ```powershell
   php artisan migrate --force
   php artisan db:seed --force
   ```

6. Deploy ulang Vercel. Cek `/up`, landing page, login, upload, `/skomuo-jela`, dan `/skomuo-lene`.

Docker tidak tersedia di mesin development ini, jadi image belum diuji lokal dengan `docker build`. Vercel akan membangun `Dockerfile` melalui Container Runtime. Jika terjadi 502, cek `PORT`, `Caddyfile`, log function, dan koneksi database. Jika muncul “No application encryption key”, isi `APP_KEY` production. Jika gambar tidak muncul, periksa bucket publik, endpoint, `MEDIA_DISK`, dan URL Storage.

## Testing dan QA

```powershell
php artisan test
npm.cmd run assets
npm.cmd run build
```

Test saat ini mencakup profil kosong/berisi, login case-insensitive dan proteksi dashboard, authorization postingan, serta gerbang graduate tanpa kebocoran HTML sebelum unlock. Browser lokal sudah diverifikasi pada landing, login → dashboard, dan gerbang Jela. Lighthouse dan screenshot lima viewport belum dijalankan karena browser automation Lighthouse dan Docker tidak tersedia sebagai tool lokal.

## Mengubah konten

- Pesan awal graduate berada di `database/seeders/GraduateSeeder.php` dan sengaja diawali `TODO`.
- URL video berada di kolom `graduates.video_url`.
- Frame asli dapat ditambahkan kemudian di `public/images/graduation/{slug}/frames/`; komponen saat ini memakai fallback transformasi stop-motion satu gambar.
- Aset sumber berada di `doc_kakakberadik/` lokal dan hasil optimasinya di `public/images/`. Jalankan `npm.cmd run assets` setelah mengganti aset.

## Kredit

Teknik glass/fallback dibuat sebagai CSS proyek sendiri dengan token warna dari aset yang disediakan. Tidak ada potongan kode eksternal yang disalin.
