# Runbook Migrasi dan Deployment VPS: Docker Compose + Redis + Cloudflare

Dokumen ini adalah panduan teknis operasional untuk memindahkan backend **Kasir Jagat API** dari cPanel (shared hosting) ke server VPS mandiri menggunakan Docker Compose, Redis, dan Cloudflare Proxy.

---

## 1. Spesifikasi Server & Pra-Syarat

- **Spesifikasi Rekomendasi:** 2 vCPU, 4 GB RAM, ≥40 GB NVMe (contoh: IDCloudHost Jakarta / Hetzner Singapore).
- **Sistem Operasi:** Ubuntu 24.04 LTS (x86_64).
- **Domain:** `kasirjagatapi.rakafebriansy.cloud` (tetap sama agar mobile app tidak memerlukan kompilasi ulang).
- **Akun Cloudflare:** Mengelola DNS zona `rakafebriansy.cloud`.

---

## 2. Tahap 1: Provisioning & Pengerasan Keamanan VPS

### 2.1 Buat Pengguna Non-Root & Kunci SSH
Masuk sebagai `root` via console/SSH awal:
```bash
adduser deployer
usermod -aG sudo deployer

# Salin SSH Key
mkdir -p /home/deployer/.ssh
cp /root/.ssh/authorized_keys /home/deployer/.ssh/
chown -R deployer:deployer /home/deployer/.ssh
chmod 700 /home/deployer/.ssh
chmod 600 /home/deployer/.ssh/authorized_keys
```

### 2.2 Pengerasan SSH
Edit `/etc/ssh/sshd_config.d/hardening.conf`:
```text
PermitRootLogin no
PasswordAuthentication no
PubkeyAuthentication yes
X11Forwarding no
```
Terapkan:
```bash
systemctl restart ssh
```

### 2.3 Pengerasan Firewall (UFW) Khusus Cloudflare
Semua lalu lintas HTTP (80) dan HTTPS (443) hanya boleh berasal dari IP resmi Cloudflare agar header `CF-Connecting-IP` tidak dapat dipalsukan langsung ke server:

```bash
# Izinkan SSH dari mana saja (atau batasi ke IP admin)
ufw default deny incoming
ufw default allow outgoing
ufw allow 22/tcp

# Izinkan port 80 & 443 hanya dari IP Cloudflare
for ip in \
  103.21.244.0/22 \
  103.22.200.0/22 \
  103.31.4.0/22 \
  104.16.0.0/13 \
  104.24.0.0/14 \
  108.162.192.0/18 \
  131.0.72.0/22 \
  141.101.64.0/18 \
  162.158.0.0/15 \
  172.64.0.0/13 \
  173.245.48.0/20 \
  188.114.96.0/20 \
  190.93.240.0/20 \
  197.234.240.0/22 \
  198.41.128.0/17 \
  2400:cb00::/32 \
  2405:8100::/32 \
  2405:b500::/32 \
  2606:4700::/32 \
  2803:f800::/32 \
  2a06:98c0::/29 \
  2c0f:f248::/32; do
  ufw allow proto tcp from $ip to any port 80,443
done

ufw enable
```

### 2.4 Instalasi Docker Engine & Plugin Compose
```bash
sudo apt update && sudo apt install -y ca-certificates curl gnupg unattended-upgrades
sudo install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg | sudo gpg --dearmor -o /etc/apt/keyrings/docker.gpg
sudo chmod a+r /etc/apt/keyrings/docker.gpg

echo \
  "deb [arch="$(dpkg --print-architecture)" signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/ubuntu \
  "$(. /etc/os-release && echo "$VERSION_CODENAME")" stable" | \
  sudo tee /etc/apt/sources.list.d/docker.list > /dev/null

sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo usermod -aG docker deployer
```

---

## 3. Tahap 2: Konfigurasi Cloudflare & Sertifikat SSL

1. **Nameserver:** Pastikan domain mengarah ke Cloudflare.
2. **Origin Certificate:**
   - Di dashboard Cloudflare: Buka **SSL/TLS** -> **Origin Server** -> **Create Certificate**.
   - Simpan private key dan certificate (masa berlaku 15 tahun).
3. **Penyimpanan di Server:**
   ```bash
   sudo mkdir -p /opt/kasir-jagat/certs
   sudo nano /opt/kasir-jagat/certs/origin.pem   # Tempel certificate
   sudo nano /opt/kasir-jagat/certs/origin.key   # Tempel private key
   sudo chmod 600 /opt/kasir-jagat/certs/*
   sudo chown -R deployer:deployer /opt/kasir-jagat/certs
   ```
4. **SSL/TLS Encryption Mode:** Set ke **Full (strict)** di Cloudflare dashboard.
5. **DNS TTL:** Turunkan TTL record DNS `kasirjagatapi` menjadi **60 detik (Auto / 1 minute)** 1 hari sebelum jadwal migrasi.

---

## 4. Tahap 3: Deployment Aplikasi Awal di VPS

Masuk sebagai `deployer`:
```bash
sudo mkdir -p /opt/kasir-jagat
sudo chown -R deployer:deployer /opt/kasir-jagat
cd /opt/kasir-jagat

git clone <REPO_URL> .
git checkout master
```

### 4.1 Buat File Environment Produksi
Salin template dan sesuaikan:
```bash
cp .env.prod.example .env
```
Isi variabel rahasia dengan benar:
- **`APP_KEY`**: **WAJIB** menyalin persis `APP_KEY` yang dipakai di cPanel lama agar data terenkripsi (seperti access token atau personal settings) tetap valid.
- **`DB_PASSWORD` & `DB_ROOT_PASSWORD`**: Generate string acak yang kuat (mis. `openssl rand -hex 24`).
- **`SETUP_TOKEN` & `BACKUP_PASSWORD`**: Tentukan token baru yang kuat.

### 4.2 Build & Jalankan Stack
```bash
docker compose -f docker-compose.prod.yaml up -d --build
```
Verifikasi container berjalan normal:
```bash
docker compose -f docker-compose.prod.yaml ps
```
Pastikan seluruh container `app`, `web`, `db`, dan `redis` dalam status `running` (`Up`).

---

## 5. Tahap 4: Prosedur Migrasi Data (Maintenance Window)

Jadwalkan di malam hari setelah operasional kasir selesai.

### Langkah 5.1: Aktifkan Mode Pemeliharaan di cPanel
Di cPanel terminal:
```bash
php artisan down --message="Sedang dilakukan pemeliharaan sistem rutin. Silakan coba kembali dalam beberapa saat."
```

### Langkah 5.2: Dump Database dari cPanel
Jalankan dump dengan `--tz-utc` agar nilai kolom `TIMESTAMP` dan `DATETIME` tidak bergeser:
```bash
mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4 --tz-utc \
  -u <cpanel_db_user> -p<cpanel_db_pass> <cpanel_db_name> > dump_cpanel.sql
```

### Langkah 5.3: Transfer Dump dan File Storage ke VPS
Dari cPanel (atau komputer perantara):
```bash
scp dump_cpanel.sql deployer@<IP_VPS>:/opt/kasir-jagat/
scp -r storage/app deployer@<IP_VPS>:/opt/kasir-jagat/
```

### Langkah 5.4: Import Database ke MySQL VPS
Di VPS:
```bash
cd /opt/kasir-jagat
docker compose -f docker-compose.prod.yaml exec -T db mysql \
  -u"${DB_USERNAME}" -p"${DB_PASSWORD}" "${DB_DATABASE}" < dump_cpanel.sql

# Jalankan migrasi jika ada migrasi tertinggal
docker compose -f docker-compose.prod.yaml exec -T app php artisan migrate --force

# Sinkronkan storage symlink & file
docker compose -f docker-compose.prod.yaml exec -T app php artisan storage:link
```

Salin direktori upload storage lama ke dalam volume container:
```bash
docker compose -f docker-compose.prod.yaml cp app/storage/app/public/. kasir_jagat_app_prod:/var/www/html/storage/app/public/
```

### Langkah 5.5: Verifikasi Integritas Data
Bandingkan jumlah baris di cPanel dan VPS:
```sql
SELECT 'sales_orders' AS tabel, COUNT(*) AS total FROM sales_orders
UNION ALL
SELECT 'sales_order_lines', COUNT(*) FROM sales_order_lines
UNION ALL
SELECT 'payments', COUNT(*) FROM payments
UNION ALL
SELECT 'stocks', COUNT(*) FROM stocks
UNION ALL
SELECT 'stock_histories', COUNT(*) FROM stock_histories
UNION ALL
SELECT 'items', COUNT(*) FROM items
UNION ALL
SELECT 'personal_access_tokens', COUNT(*) FROM personal_access_tokens;
```
Bandingkan juga 5 transaksi terakhir untuk memastikan integritas timezone:
```sql
SET time_zone = '+07:00';
SELECT id, invoice_number, total_amount, created_at FROM sales_orders ORDER BY id DESC LIMIT 5;
```
Seluruh total baris dan timestamp `created_at` harus identik di kedua sisi.

---

## 6. Tahap 5: Cutover DNS & Pengujian Operasional

1. **Ubah Record DNS:** Di Cloudflare DNS, ubah record `A` untuk `kasirjagatapi` mengarah ke IP publik VPS baru. Pastikan status **Proxied (Oranye)** aktif.
2. **Uji dari Terminal Admin:**
   ```bash
   curl -I https://kasirjagatapi.rakafebriansy.cloud/up
   # Harus menghasilkan HTTP 200 OK
   ```
3. **Uji dari Mobile App (Data Seluler):**
   - Lakukan login kasir.
   - Periksa ketersediaan produk dan stok.
   - Buat satu transaksi penjualan / checkout POS (uji pengurangan stok & cetak struk).
   - Sinkronisasi data offline.
   - Lakukan export laporan penjualan.

---

## 7. Tahap 6: Otomasi Backup Harian di VPS

Tambahkan jadwal backup di crontab host VPS:
```bash
sudo crontab -e
```
Tambahkan baris berikut (dijalankan pukul 02:00 WIB setiap malam):
```cron
0 2 * * * cd /opt/kasir-jagat && docker compose -f docker-compose.prod.yaml exec -T app php artisan backup:run >> /var/log/kasir-backup.log 2>&1
# Bersihkan file backup lokal yang lebih lama dari 7 hari di volume
30 2 * * * docker run --rm -v kasir-jagat-dir_storage:/storage alpine find /storage/app/backups -type f -mtime +7 -delete
```

---

## 8. Prosedur Rollback Darurat

Apabila terjadi kendala fatal yang tidak dapat diselesaikan dalam masa pemeliharaan:

1. **Ekspor Transaksi Baru di VPS (jika ada):**
   ```sql
   SELECT * FROM sales_orders WHERE created_at > '<WAKTU_CUTOVER_MULAI>';
   ```
2. **Kembalikan DNS:** Di Cloudflare, kembalikan record `A` `kasirjagatapi` ke IP cPanel lama.
3. **Nonaktifkan Mode Pemeliharaan di cPanel:**
   ```bash
   php artisan up
   ```
4. Evaluasi kendala di environment VPS tanpa mengganggu operasional toko.
