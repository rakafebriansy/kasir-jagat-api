# Runbook Deployment & Cutover Laptop (Docker Compose + Cloudflare Tunnel)

Panduan operasional untuk menjalankan stack produksi **Kasir Jagat API** di laptop server (WSL2/Linux) tanpa IP publik menggunakan Docker Compose, Redis, MySQL 8.0, dan Cloudflare Tunnel.

---

## 1. Arsitektur & Domain

```text
Aplikasi Kasir ──HTTPS──► Cloudflare ══ tunnel ══► cloudflared (172.30.0.10) ──HTTP──► web (nginx:80) ──► app (php-fpm) ──► db / redis
```

- **Domain Produksi:** `kasirpostunasbaru.my.id` (sama dengan aplikasi kasir; tidak boleh berubah).
- **Port Publik:** Hanya loopback `127.0.0.1:8080` pada `web` (tidak membuka port 80/443 ke luar).
- **TLS & Real IP:** TLS berakhir di Cloudflare. Nginx hanya mempercayai header `CF-Connecting-IP` dari IP statis container `cloudflared` (`172.30.0.10/32`).
- **Direktori Kerja:** Semua perintah `docker compose` dijalankan di `/opt/kasir-jagat` (di dalam WSL) setelah `export COMPOSE_FILE=docker-compose.prod.yaml`.

---

## 2. Tahap A: Pemeriksaan Awal (Sebelum Migrasi)

1. Pastikan domain `kasirpostunasbaru.my.id` di registrar **tidak terikat paket hosting** yang akan dihentikan.
2. Catat semua record DNS di Zone Editor cPanel (A, MX, TXT):
   ```bash
   dig NS kasirpostunasbaru.my.id +short
   dig A kasirpostunasbaru.my.id +short
   dig MX kasirpostunasbaru.my.id +short
   dig TXT kasirpostunasbaru.my.id +short
   ```
3. Cek versi database di phpMyAdmin (`SELECT VERSION();`). Jika hasilnya MariaDB, sesuaikan image `db` ke versi setara sebelum latihan.
4. Salin `.env` cPanel ke tempat aman (diperlukan `APP_KEY` dan kredensial `MAIL_*`).

---

## 3. Tahap B: Konfigurasi Cloudflare (H-3 atau Lebih Awal)

1. Tambahkan domain `kasirpostunasbaru.my.id` ke Cloudflare (paket Free) dan cocokan record hasil pindaian dengan catatan Tahap A.2.
2. Setel record A ke cPanel sebagai **DNS only** (awan abu-abu) agar firewall cPanel tidak memblokir IP Cloudflare secara massal.
3. Ganti nameserver di registrar ke nameserver Cloudflare, tunggu status `Active`, lalu pastikan aplikasi kasir tetap berjalan normal.
4. **Matikan Bot Fight Mode** dan pastikan `Under Attack Mode` atau WAF challenge pada `/api/*` tidak aktif.
5. Aktifkan **Always Use HTTPS**.
6. Buat Cloudflare Tunnel `kasir-jagat-laptop` (remotely-managed) dan salin `TUNNEL_TOKEN`.

---

## 4. Tahap C: Deploy Stack di Laptop

1. Clone repositori ke `/opt/kasir-jagat`, salin `.env.prod.example` ke `.env`, lalu isi `APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `BACKUP_PASSWORD`, `MAIL_*`, dan `TUNNEL_TOKEN` (`SETUP_TOKEN` dibiarkan kosong agar `/setup` menjawab 404).
2. Jalankan stack:
   ```bash
   cd /opt/kasir-jagat
   export COMPOSE_FILE=docker-compose.prod.yaml
   docker compose up -d --build
   ```
3. Pastikan seluruh service (`app`, `web`, `db`, `redis`, `cloudflared`) berstatus running/healthy.

---

## 5. Tahap D: Latihan Migrasi (Tanpa Mengganggu Toko)

1. Di Cloudflare Tunnel, tambahkan published application `uji.kasirpostunasbaru.my.id` → `http://web:80`.
2. Lakukan impor & verifikasi (Tahap F) menggunakan dump percobaan.
3. Uji pada HP cadangan/emulator menggunakan build uji (`--dart-define=API_BASE_URL=https://uji.kasirpostunasbaru.my.id/api`) dengan data seluler: login, checkout, struk, sinkronisasi, ekspor, OTP, dan `php artisan backup:run`.
4. Pastikan `docker compose logs web` menampilkan IP publik HP asli (bukan IP container).
5. Hapus published application `uji` setelah latihan selesai.

---

## 6. Tahap E & F: Cutover, Dump, Impor, dan Verifikasi

1. Setelah toko tutup dan semua kasir tersinkron, aktifkan mode maintenance di cPanel (`php artisan down`) dan **matikan cron backup cPanel**.
2. Dump database di cPanel:
   ```bash
   mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4 --tz-utc -u <user> -p <database> > dump.sql
   ```
3. Unduh `dump.sql`, impor ke database container `db`, jalankan migrasi dan bersihkan cache:
   ```bash
   docker compose exec -T db mysql -uroot -p"$DB_ROOT_PASSWORD" "$DB_DATABASE" < dump.sql
   docker compose exec -T -u www-data app php artisan migrate --force
   docker compose exec -T -u www-data app php artisan optimize:clear
   ```
4. Jika `storage/app/public` di cPanel berisi berkas, salin langsung ke container:
   ```bash
   docker compose cp <folder_public>/. app:/var/www/html/storage/app/public/
   ```
   **Jangan** menyalin berkas ke `/opt/kasir-jagat/app` karena direktori tersebut adalah kode aplikasi.
5. Bandingkan jumlah baris setiap tabel utama, `SUM(total_amount)` pada `sales_orders`, dan 10 order terakhir dengan `SET time_zone = '+07:00';` di cPanel vs laptop. Jika berbeda, **berhenti** dan jangan pindahkan trafik.
6. Setelah cocok, hapus berkas `dump.sql` dari mesin lokal.

---

## 7. Tahap G & H: Pindahkan Trafik, Backup, dan Pembaruan

1. Hapus record A/AAAA apex di Cloudflare DNS, lalu tambahkan published application `kasirpostunasbaru.my.id` → `http://web:80` (CNAME proxied ke tunnel).
2. Verifikasi `curl -i https://kasirpostunasbaru.my.id/up` dan uji transaksi dari HP kasir sebelum toko buka.
3. Pada dashboard `/backup`, atur target **Telegram** untuk salinan di luar laptop dan uji `docker compose exec -T -u www-data app php artisan backup:run`.
4. **Pembaruan aplikasi rutin:**
   ```bash
   cd /opt/kasir-jagat
   export COMPOSE_FILE=docker-compose.prod.yaml
   git pull
   docker compose up -d --build
   docker compose exec -T -u www-data app php artisan migrate --force
   docker compose restart web
   ```

---

## 8. Rollback

Jika data tidak cocok, checkout gagal, atau server tidak stabil:
1. Hapus published application apex dan record CNAME tunnel di Cloudflare.
2. Buat kembali record A mengarah ke IP cPanel (**DNS only**).
3. Di cPanel jalankan `php artisan up` dan aktifkan kembali cron backup.
4. Jika sudah sempat ada transaksi di laptop setelah cutover, salin manual transaksi dengan `created_at > '<waktu cutover>'` beserta penyesuaian stoknya ke cPanel.
