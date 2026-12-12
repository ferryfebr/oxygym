# ARCHITECTURE.md — OXYGYM

Struktur kode, alur penting, scheduler, dan deployment. Skema tabel ada di `DATABASE.md`, izin per peran di `SECURITY.md`.

## Struktur folder

```
app/
  Enums/            Role, PackageType, MembershipStatus, PaymentMethod, TransactionStatus, PtSessionStatus
  Http/
    Controllers/    tipis; satu folder per area: Admin/, Manage/, Pos/, Trainer/, Member/
    Middleware/     EnsureRole, ForcePasswordChange, SecurityHeaders
    Requests/       satu FormRequest per aksi tulis
  Models/           relasi, scope, cast Enum
  Policies/         satu Policy per model
  Services/         logika bisnis (lihat bawah)
  Console/Commands/ retention:prune, summaries:daily, backup:database
resources/views/    layouts/, components/ (komponen Blade sesuai DESIGN.md), per area
resources/css/      tokens.css (dari DESIGN.md), app.css
lang/id/            terjemahan antarmuka dan validasi
tests/Feature/      per fitur dan per aturan otorisasi
tests/Unit/         aturan bisnis murni (perpanjang, freeze, prioritas check-in)
```

## Lapisan

Route → Middleware (peran) → Controller → FormRequest (validasi) → Service (aturan bisnis) → Model.
Controller tidak berisi aturan bisnis. Service tidak membaca `request()`; menerima data eksplisit.

## Service utama

| Service | Tanggung jawab |
| --- | --- |
| `PosService` | `checkout()`: buat transaksi, item (snapshot), keanggotaan, kurangi stok, buat kunjungan drop-in. `void()`: batalkan transaksi |
| `MembershipService` | `purchase()`, `renew()`, `freeze()`, `unfreeze()`, hitung status member |
| `CheckInService` | `checkIn()` sesuai aturan prioritas di bawah |
| `PtSessionService` | buat sesi (cek tumpang tindih), tandai selesai (kurangi kuota sesi), batalkan |
| `ShiftService` | buka dan tutup shift, hitung `expected_cash` |
| `ActivityLogger` | `log($category, $action, $subject, $old, $new)`; mengisi `actor_role` dan IP otomatis |
| `RetentionService` | pemangkasan per kategori dan arsip transaksi |
| `StorageMonitor` | ukuran tabel dan folder untuk panel super admin |
| `ImageService` | resize dan konversi foto ke WebP, hapus file lama |

## Rute dan peran

| Prefix | Peran yang boleh | Isi |
| --- | --- | --- |
| `/login`, `/logout` | publik / terautentikasi | autentikasi |
| `/dashboard` | semua | redirect sesuai peran |
| `/admin/*` | `super_admin` | retensi, monitor penyimpanan, backup, semua user, pengaturan sistem, log penuh |
| `/manage/*` | `owner`, `super_admin` | member, PT, paket, produk, promo, pengumuman, laporan, ekspor, kasir, log (tersaring) |
| `/pos/*` | `cashier`, `owner`, `super_admin` | POS, check-in, shift, transaksi hari ini |
| `/trainer/*` | `trainer` | member binaan, kalender, program, progres |
| `/member/*` | `member` | portal member |

Middleware: `auth`, `EnsureRole:<peran,...>`, `ForcePasswordChange`. Policy menambah pengecekan kepemilikan data.

## Alur penting

### Check-in (`CheckInService`)
Di dalam `DB::transaction`, dengan `lockForUpdate` pada keanggotaan member:

1. Jika ada keanggotaan `duration` berlaku → gunakan, tanpa mengurangi kuota.
2. Jika tidak, ambil keanggotaan `visit_pack` berlaku dengan `visits_remaining > 0`, urutkan `end_date` terdekat dulu → kurangi `visits_remaining` satu kali.
3. Jika tidak ada → tolak dengan pesan "Tidak ada paket aktif" dan tawarkan penjualan paket di POS.
4. Catat `visits` (dan `activity_logs`).

Usulan: kuota hanya berkurang sekali per hari per member. Check-in kedua di hari yang sama hanya mencatat kunjungan tanpa pengurangan, dengan konfirmasi kasir. *(Ubah jika owner menghendaki aturan lain.)*

### Checkout (`PosService::checkout`)
1. Validasi: item tidak kosong, stok produk cukup, member wajib bila ada item paket selain `single_visit`.
2. Buat `transactions` (kode `OXY-YYYYMMDD-NNNN`, status `paid`) dan `transaction_items` dengan snapshot harga dan nama.
3. Per item paket:
   - `duration` → buat keanggotaan baru. `start_date = max(hari ini, end_date keanggotaan duration terakhir + 1 hari)`, `end_date = start_date + duration_days - 1`.
   - `visit_pack` dan `pt_session` → buat keanggotaan dengan `visits_remaining = visit_quota`, `end_date = hari ini + valid_days`.
   - `single_visit` → buat kunjungan drop-in (member atau tamu).
4. Kurangi stok produk.
5. Catat log dan kembalikan data struk.

### Void (`PosService::void`)
Hanya `owner` dan `super_admin`; alasan wajib. Transaksi menjadi `void`; keanggotaan yang dibuat oleh transaksi itu menjadi `void`; stok produk dikembalikan; kunjungan yang sudah tercatat tetap ada sebagai riwayat. Seluruhnya dalam satu transaksi database dan dicatat di log.

### Freeze
Hanya `duration`. `freeze()`: `status = frozen`, `frozen_at = hari ini`. `unfreeze()`: `end_date += hari ini - frozen_at`, `frozen_at = null`, `status = active`. Keanggotaan yang sedang freeze tidak dipakai untuk check-in.

### Log dan visibilitas super admin
`ActivityLog` dan `User` memiliki scope `visibleTo($actor)`. Untuk `owner`, scope menyaring `actor_role != super_admin` pada log dan `is_hidden = false` pada user. Semua halaman daftar user dan log wajib memakainya.

## Retensi (`RetentionService`)

| Kategori | Perlakuan |
| --- | --- |
| `activity_logs` (category `activity`) | `rows` atau `days` |
| `auth_logs` (category `auth`) | `rows` atau `days` |
| `visits` | `days` (kuota aman karena memakai `visits_remaining`) |
| `transactions` | arsip lalu hapus, `months` |
| member, PT | tidak pernah dipangkas |

Pemangkasan berdasarkan jumlah baris:

```php
$cutoffId = Model::query()->orderByDesc('id')->skip($limit)->value('id');
if ($cutoffId) {
    Model::where('id', '<=', $cutoffId)->chunkById(1000, fn ($rows) => $rows->each->delete());
}
```

Pemangkasan berdasarkan umur: hapus baris dengan `created_at` lebih lama dari batas, per 1000 baris.

Arsip transaksi, per bulan yang lebih tua dari batas:
1. Pastikan `daily_summaries` untuk tiap hari di bulan itu sudah ada (buat jika belum).
2. Ekspor transaksi dan itemnya ke `storage/app/archives/transactions-YYYY-MM.csv`.
3. Verifikasi file ada dan jumlah baris cocok.
4. Baru hapus transaksi (dan item lewat cascade) per 1000 baris.
5. Tulis hasil ke `retention_settings.last_result` dan ke log.

Jika langkah 1-3 gagal, **jangan menghapus apa pun**.

## Scheduler (`routes/console.php`)

| Perintah | Jadwal | Fungsi |
| --- | --- | --- |
| `summaries:daily` | setiap hari 00:10 | isi atau perbarui `daily_summaries` kemarin |
| `retention:prune` | setiap hari 02:00 | jalankan retensi (setelah ringkasan) |
| `backup:database` | Minggu 03:00 | dump database ke `storage/app/backups`, simpan 4 salinan terakhir |

Urutan ringkasan sebelum retensi wajib dijaga. Cron di cPanel (satu baris):

```
* * * * * /usr/local/bin/php /home/USER/oxygym/artisan schedule:run >> /dev/null 2>&1
```

Sesuaikan path PHP dan folder proyek dengan akun hosting.

## Penyimpanan

- Sesi dan cache memakai driver `file`. Tanpa queue worker (`QUEUE_CONNECTION=sync`).
- Log Laravel: channel `daily` dengan `days=14`.
- Foto diubah ke WebP maksimal ±800 px; file lama dihapus saat diganti.
- Panel super admin menampilkan ukuran tiap tabel (`information_schema`), folder `storage/app`, folder log, arsip, dan backup, dengan peringatan saat melewati ambang yang diatur.

## Deployment (cPanel Domainesia)

1. Build lokal: `composer install --no-dev --optimize-autoloader` dan `npm run build`.
2. Unggah proyek ke folder di luar `public_html`; arahkan document root domain atau subdomain ke folder `public`. Jika tidak bisa, gunakan struktur `public_html` berisi isi `public` dan ubah path di `index.php`.
3. Buat `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=Asia/Makassar`, kredensial MySQL, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, serta `SUPERADMIN_EMAIL` dan `SUPERADMIN_PASSWORD` untuk seeder.
4. `php artisan key:generate`, `php artisan migrate --force`, `php artisan db:seed --class=ProductionSeeder`, `php artisan storage:link`, lalu `php artisan config:cache route:cache view:cache`.
5. Pasang cron `schedule:run`.
6. Atur izin folder: `storage` dan `bootstrap/cache` dapat ditulis; `.env` tidak dapat diakses dari web.

## Pengujian minimum

- Unit: perpanjang (tanggal mulai), freeze dan unfreeze, prioritas check-in, snapshot harga, void.
- Feature: tiap peran ditolak di rute yang bukan haknya; owner tidak melihat super admin di daftar user dan log; kasir tidak bisa void; PT hanya melihat member binaan; member hanya melihat datanya.
- Retensi: pemangkasan baris, arsip transaksi (gagal arsip = tidak ada yang terhapus), kuota tetap benar setelah `visits` dipangkas.
