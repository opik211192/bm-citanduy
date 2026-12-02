# Catatan Deploy — branch `tampilan-baru`

Panduan memasang branch **`tampilan-baru`** di server **tanpa menggabungkannya ke `main`**.
Server cukup pindah ke branch ini. Kalau ada masalah, server bisa kembali ke `main` kapan saja (lihat bagian 6).

---

## 1. Isi branch ini

| Bagian | Perubahan |
|---|---|
| Tampilan | Halaman Home/WebGIS baru, halaman login baru, nama aplikasi **SIGI Citanduy**, logo topbar lebih jelas |
| Peta | GeoJSON dipindah ke `public/geojson/...`, kode Leaflet dipecah ke `public/js/webgis/{core,layers,ui}` |
| Pencarian | Cari koordinat menampilkan nama data di lokasi itu |
| User | Kolom **Unit** (struktur organisasi) dan **No. HP** |
| Hak akses | Role **Superadmin**, halaman **Hak Akses** (matriks role × permission), route admin dicek per permission |
| Bencana | Halaman lapor untuk petugas lapangan (GPS + kamera + form), verifikasi admin, layer bencana di peta Home, notifikasi di aplikasi |

### Perubahan database (semuanya **menambah**, tidak menghapus data lama)

| Migration | Isi |
|---|---|
| `2026_12_01_093543_create_notifications_table` | tabel `notifications` (notifikasi di aplikasi) |
| `2026_12_01_100000_create_units_table` | tabel `units` (struktur organisasi) |
| `2026_12_01_100100_add_unit_id_to_users_table` | kolom `users.unit_id` |
| `2026_12_01_120000_create_laporan_bencana_table` | tabel `laporan_bencana` |
| `2026_12_01_130000_add_no_hp_to_users_table` | kolom `users.no_hp` |

Tidak ada package baru (`composer.json` tidak berubah). Kode ini kompatibel dengan PHP 8.0 ke atas.

---

## 2. Di komputer lokal: push branch

```bash
git checkout tampilan-baru
git status                      # pastikan bersih (semua sudah di-commit)
git push -u origin tampilan-baru
```

> Branch `main` tidak ikut berubah. Jangan jalankan `git merge` ke `main` dulu.

---

## 3. Di server: pindah ke branch `tampilan-baru`

Masuk ke folder aplikasi di server (sesuaikan path-nya):

```bash
cd /var/www/bm-citanduy
```

### 3.1 Backup dulu (wajib)

```bash
# backup database (ganti NAMA_DB & USER_DB sesuai .env server)
mysqldump -u USER_DB -p NAMA_DB > ~/backup_sigi_$(date +%Y%m%d_%H%M).sql

# catat branch & commit yang sedang dipakai, untuk jaga-jaga
git branch --show-current
git log --oneline -1
```

### 3.2 Cek file yang diubah langsung di server

```bash
git status
```

Kalau ada file yang diubah langsung di server, simpan dulu dengan `git stash`. Ini paling sering terjadi pada file GeoJSON di `public/js/*.geojson` yang pernah di-upload lewat admin. Di branch ini file GeoJSON sudah pindah ke `public/geojson/`. Kalau GeoJSON di server lebih baru, salin manual ke lokasi barunya (lihat 3.6).

```bash
git stash push -m "perubahan lokal server sebelum tampilan-baru"
```

### 3.3 Ambil dan pindah ke branch

```bash
git fetch origin
git checkout -b tampilan-baru origin/tampilan-baru   # pertama kali
# kalau branch sudah pernah dibuat di server:
# git checkout tampilan-baru && git pull origin tampilan-baru
```

### 3.4 Migrate

Cek dulu migration mana yang belum jalan:

```bash
php artisan migrate:status
```

**Kalau yang `Pending` hanya 5 migration di tabel bagian 1**, jalankan:

```bash
php artisan migrate --force
```

**Kalau ada migration lama lain yang juga `Pending`**, jalankan hanya 5 migration baru ini supaya yang lain tidak ikut tereksekusi:

```bash
php artisan migrate --force \
  --path=database/migrations/2026_12_01_093543_create_notifications_table.php \
  --path=database/migrations/2026_12_01_100000_create_units_table.php \
  --path=database/migrations/2026_12_01_100100_add_unit_id_to_users_table.php \
  --path=database/migrations/2026_12_01_120000_create_laporan_bencana_table.php \
  --path=database/migrations/2026_12_01_130000_add_no_hp_to_users_table.php
```

### 3.5 Isi data awal (seeder)

Ketiga seeder ini aman dijalankan berulang. Tidak ada data ganda, dan hak akses yang sudah diatur tidak dicabut.

```bash
php artisan db:seed --class=RoleAndPermissionSeeder --force   # permission + role (Superadmin, Petugas Lapangan, dll.)
php artisan db:seed --class=UnitSeeder --force                # 46 unit struktur organisasi
php artisan db:seed --class=SuperadminSeeder --force          # akun superadmin
```

### 3.5b Notifikasi WhatsApp (WatZap)

Tambahkan ke `.env` server (nilainya ada di akun WatZap → *Manage Numbers*):

```env
WATZAP_ENABLED=true
WATZAP_API_KEY=isi_api_key_watzap
WATZAP_NUMBER_KEY=jxbOijYoYjr88s99            # nomor pengirim "SIGI" (0896-7713-3744)
WATZAP_GROUP_ID=120363416368495811@g.us       # grup WhatsApp "SIGI Citanduy"
```

- Pastikan **`APP_URL`** di `.env` server berisi alamat asli (mis. `https://sigi.domain.go.id`).
  Link "Verifikasi" dan "Riwayat laporan" di pesan WhatsApp dibuat dari `APP_URL`.
- Yang dikirim:
  - laporan baru → grup;
  - laporan diverifikasi/ditolak → grup + No. HP pelapor (kalau diisi di Data User).
- Kalau WatZap error / tidak bisa dihubungi, laporan tetap tersimpan; kegagalan hanya dicatat di `storage/logs/laravel.log` (cari "WatZap").
- Untuk mematikan sementara: `WATZAP_ENABLED=false` lalu `php artisan config:clear`.

### 3.6 Bersihkan cache & izin folder

```bash
php artisan permission:cache-reset
php artisan optimize:clear

# kalau di server biasa memakai cache config/route/view, jalankan lagi:
# php artisan config:cache && php artisan route:cache && php artisan view:cache

# folder foto laporan bencana (storage/app/bencana) harus bisa ditulis web server
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

Kalau ada GeoJSON terbaru di server (dari 3.2), salin ke lokasi baru:

| Lama | Baru |
|---|---|
| `public/js/batasDas.geojson` / `batasdas.geojson` | `public/geojson/das/batas_das.geojson` |
| `public/js/sungai.geojson` | `public/geojson/sungai/sungai.geojson` |
| `public/js/area_cikunten_1.geojson` | `public/geojson/irigasi/cikunten-1/area.geojson` |
| `public/js/bangunan_cikunten_1.geojson` | `public/geojson/irigasi/cikunten-1/bangunan.geojson` |
| `public/js/jaringan_cikunten_1.geojson` | `public/geojson/irigasi/cikunten-1/jaringan.geojson` |
| `..._cikunten_2.geojson` | `public/geojson/irigasi/cikunten-2/...` |

---

## 4. Setelah deploy

1. **Login sebagai superadmin** → username `superadmin`, password `password`.
   **Segera ganti password-nya** di menu *Manajemen User → Data User*.
2. Buka *Manajemen User → Hak Akses* dan cek centang tiap role:
   - **Admin** sekarang **tidak** bisa membuka Hak Akses / Role & Permission (khusus Superadmin). Centang "Atur role & hak akses" kalau Admin perlu.
   - Role baru **Petugas Lapangan** hanya bisa mengirim laporan bencana. Berikan role ini ke user lapangan.
3. Lengkapi **Unit** dan **No. HP** user di *Data User*. Format No. HP bebas (0812…, +62…), otomatis disimpan sebagai `62812…`.
4. Data DAS (menu *Data Das*) butuh tabel `geojsons`. Kalau halaman itu error "Table geojsons doesn't exist", migration lama `2025_10_08_154802_create_geojsons_table` belum jalan di server. Masalah ini sudah ada sebelum branch ini.

### Wajib HTTPS untuk pelaporan bencana

Browser HP hanya mengizinkan **GPS dan kamera langsung** di halaman **HTTPS**.

- Pastikan domain server memakai sertifikat SSL (mis. Let's Encrypt / certbot) dan `.env` berisi `APP_ENV=production` serta `APP_URL=https://...`.
- Tanpa HTTPS, halaman `/lapor-bencana` tetap jalan lewat jalur cadangan: titik dipilih dengan mengetuk peta, dan foto diambil lewat tombol "Kamera HP".

---

## 5. Cek cepat setelah deploy

- [ ] Halaman login tampil dengan desain baru
- [ ] Home: panel layer, pencarian, basemap, dan semua layer (DAS, sungai, infrastruktur, air baku, irigasi) tampil
- [ ] Login superadmin → menu *Hak Akses* bisa dibuka
- [ ] Login user Petugas Lapangan dari HP → `/lapor-bencana` → GPS & kamera jalan → kirim laporan
- [ ] Admin dapat notifikasi (lonceng) → *Laporan Bencana* → verifikasi
- [ ] Laporan terverifikasi muncul di Home (grup *Laporan Bencana*, filter tanggal)

---

## 6. Kembali ke `main` (rollback)

Perubahan database di branch ini hanya **menambah** tabel/kolom, jadi kode `main` tetap jalan walaupun tabel baru sudah ada.

```bash
git checkout main
php artisan permission:cache-reset
php artisan optimize:clear
```

Kalau tabel/kolom baru juga ingin dihapus, jalankan rollback **per file** dari branch `tampilan-baru` *sebelum* pindah ke `main`. **Hati-hati: data laporan bencana, unit, dan no HP ikut terhapus.**

```bash
php artisan migrate:rollback --force \
  --path=database/migrations/2026_12_01_130000_add_no_hp_to_users_table.php \
  --path=database/migrations/2026_12_01_120000_create_laporan_bencana_table.php \
  --path=database/migrations/2026_12_01_100100_add_unit_id_to_users_table.php \
  --path=database/migrations/2026_12_01_100000_create_units_table.php \
  --path=database/migrations/2026_12_01_093543_create_notifications_table.php
```

> `migrate:rollback` hanya membatalkan migration dari **batch terakhir**. Kalau kelima migration dijalankan sekaligus di langkah 3.4, semuanya ada di satu batch dan perintah di atas cukup. Cek kolom *Batch* di `php artisan migrate:status` kalau ragu.

Atau pulihkan dari backup di 3.1:

```bash
mysql -u USER_DB -p NAMA_DB < ~/backup_sigi_YYYYMMDD_HHMM.sql
```

---

## 7. Nanti, kalau sudah siap digabung ke `main`

```bash
git checkout main
git pull origin main
git merge tampilan-baru
git push origin main
```

Di server cukup `git checkout main && git pull`. Tidak perlu migrate ulang karena migration-nya sudah tercatat jalan.
