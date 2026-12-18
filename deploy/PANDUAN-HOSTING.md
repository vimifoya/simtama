# Memasang SIMTAMA di hosting cPanel (mis. Jagoan Hosting)

Cara kerja singkat:

```
push ke GitHub ──► GitHub Actions: tes → composer (tanpa dev) + npm run build → branch `rilis`
                                                                     │
hosting: cron tiap 5 menit menjalankan deploy/tarik.sh ◄─────────────┘  (atau langsung lewat SSH bila diaktifkan)
```

Hosting tidak perlu Node maupun Composer: branch `rilis` sudah berisi `vendor/` dan `public/build/`.
Branch yang diikuti hosting diatur di variabel repo `CABANG_HOSTING` (bawaan `claude/project-thread-ccn3en`).

---

## 1. Siapkan cPanel (sekali)

1. **PHP**: cPanel → *Select PHP Version* → pilih **8.5** (minimal 8.3). Di tab *Extensions* pastikan aktif:
   `pdo_mysql mbstring openssl tokenizer xml ctype fileinfo curl zip gd intl bcmath`.
   Di tab *Options*: `upload_max_filesize` dan `post_max_size` minimal **20M**, `memory_limit` **256M**.
2. **Database**: cPanel → *MySQL® Databases* → buat database (mis. `akun_simtama`) dan user, lalu *Add User To Database* dengan *ALL PRIVILEGES*.
3. **Email pengirim** (opsional, untuk notifikasi): cPanel → *Email Accounts* → buat `simtama@domainmu`. Catat server SMTP (biasanya `mail.domainmu`, port 465 SSL).
4. **Subdomain** dibuat nanti di akhir langkah 3 (setelah folder `simtama` ada).

## 2. Hubungkan hosting ke GitHub (sekali)

Buka cPanel → *Terminal*, lalu jalankan:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/simtama_deploy -N "" -C "hosting-simtama"
cat >> ~/.ssh/config <<'EOF'
Host github-simtama
    HostName ssh.github.com
    Port 443
    User git
    IdentityFile ~/.ssh/simtama_deploy
    IdentitiesOnly yes
EOF
chmod 600 ~/.ssh/config
cat ~/.ssh/simtama_deploy.pub
```

Salin baris yang muncul ke GitHub: repo **vimifoya/simtama** → *Settings* → *Deploy keys* → *Add deploy key*,
judul `Hosting`, **jangan** centang *Allow write access*.

Cek koneksinya: `ssh -T github-simtama` → harus menjawab *"successfully authenticated"*.

> Port 443 dipakai karena sebagian hosting memblokir SSH keluar ke port 22.

## 3. Ambil kode dan pasang (sekali)

Pastikan GitHub Actions sudah pernah sukses sekali (tab *Actions* → "Rilis ke hosting" hijau) sehingga branch `rilis` ada.

```bash
cd ~
git clone --depth 1 -b rilis github-simtama:vimifoya/simtama.git simtama
bash ~/simtama/deploy/pasang.sh
```

Skrip pertama kali membuat `.env` lalu berhenti. Edit `~/simtama/.env` (cPanel → *File Manager*, centang *Show Hidden Files*):

```ini
APP_NAME=SIMTAMA
APP_ENV=production
APP_DEBUG=false          # true sementara saja bila sedang mencari galat
APP_URL=https://simtama.domainmu

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=akun_simtama
DB_USERNAME=akun_simtama
DB_PASSWORD=...

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=mail.domainmu
MAIL_PORT=465
MAIL_USERNAME=simtama@domainmu
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=simtama@domainmu

ADMIN_USERNAME=admin
ADMIN_EMAIL=emailadmin@...
ADMIN_PASSWORD=          # kosong = dibuat acak dan ditampilkan sekali

SIMTAMA_DATA_CONTOH=true # hosting uji coba: data contoh ikut dibuat (semua sandi "password")
SESSION_SECURE_COOKIE=true
```

Lalu jalankan lagi:

```bash
bash ~/simtama/deploy/pasang.sh
```

Skrip membuat APP_KEY, tabel, akun admin (+ data contoh bila diaktifkan), dan menampilkan dua baris cron.

Sekarang buat subdomain: cPanel → *Domains* → mis. `simtama.domainmu`, *Document Root* **`simtama/public`** (bukan `public_html`).
Lalu *SSL/TLS Status* → *Run AutoSSL* supaya HTTPS aktif (wajib untuk PWA, push, dan login Google).

## 4. Cron (sekali)

cPanel → *Cron Jobs* → tambahkan dua baris (ganti `USER` dengan nama akun cPanel; cek path PHP dengan `which php` di Terminal):

| Jadwal | Perintah |
|---|---|
| `* * * * *` | `cd /home/USER/simtama && php artisan schedule:run >> /dev/null 2>&1` |
| `*/5 * * * *` | `bash /home/USER/simtama/deploy/tarik.sh >> /dev/null 2>&1` |

Baris pertama menjalankan antrean email, pengingat, cadangan malam, dll. Baris kedua mengambil rilis baru dari GitHub.
Bila `php -v` di cron bukan 8.5, pakai path lengkap, mis. `/opt/alt/php85/usr/bin/php`, dan tambahkan `PHP_BIN=/opt/alt/php85/usr/bin/php` di depan perintah `tarik.sh`.

## 5. Update cepat lewat SSH (opsional)

Supaya hosting langsung update tanpa menunggu cron, isi di GitHub → *Settings* → *Secrets and variables* → *Actions*:

- **Secrets**: `HOSTING_SSH_HOST` (host SSH dari Jagoan Hosting), `HOSTING_SSH_PORT`, `HOSTING_SSH_USER` (user cPanel),
  `HOSTING_SSH_KEY` (kunci privat khusus GitHub; buat di Terminal: `ssh-keygen -t ed25519 -f ~/.ssh/github_actions -N ""`,
  isi `~/.ssh/github_actions.pub` ke cPanel → *SSH Access* → *Manage SSH Keys* → *Import* lalu *Authorize*, dan salin isi `~/.ssh/github_actions` ke secret).
- **Variables**: `SSH_OTOMATIS` = `ya`.

Jika SSH dari GitHub diblokir hosting, tidak apa-apa: langkah itu hanya memberi peringatan, cron tetap mengambil update.
Update manual dari Terminal hosting: `bash ~/simtama/deploy/tarik.sh --paksa`.

## Memantau

- Riwayat update: `~/simtama/storage/logs/deploy.log`. Versi yang terpasang: `~/simtama/RILIS`.
- Galat aplikasi: `~/simtama/storage/logs/laravel.log`, atau halaman **Admin → Kesehatan sistem**.
- Update gagal (mis. migrasi galat) → skrip kembali ke versi sebelumnya dan mencatat sebabnya di `deploy.log`.

## Catatan

- `.env`, `storage/` (unggahan lokal, cadangan, log) tidak pernah disentuh update.
- Data contoh hanya untuk hosting uji coba. Untuk produksi: `SIMTAMA_DATA_CONTOH=false` dan database baru.
- Google Drive & Masuk dengan Google: redirect URI di Google Cloud memakai domain ini,
  `https://simtama.domainmu/auth/google/callback` dan `https://simtama.domainmu/drive/callback`.
