# AGENT.md — OXYGYM

Aturan kerja untuk agent. **Baca file ini dulu di setiap sesi**, lalu baca hanya file lain yang relevan dengan tugas yang diberikan.

## Proyek

Sistem manajemen gym satu lokasi: POS, keanggotaan (paket durasi dan kuota kunjungan), jadwal PT, portal member, panel super admin dengan retensi data otomatis. Merek: **OXYGYM** (*Breathe. Train. Evolve.*).

Peran: `super_admin`, `owner`, `cashier`, `trainer`, `member`.

## Stack dan versi

| Komponen | Pilihan |
| --- | --- |
| PHP | 8.2 (minimal; samakan dengan versi PHP di cPanel) |
| Laravel | 12 |
| Database | MySQL (InnoDB, utf8mb4) |
| Frontend | Blade + Alpine.js + CSS biasa berbasis token. Tanpa SPA |
| Build aset | Vite, dijalankan lokal; folder `public/build` ikut di-commit karena hosting tidak menjalankan Node |
| Hosting | Domainesia 2 GB NVMe (cPanel), tanpa queue worker, scheduler lewat satu cron |
| Zona waktu / bahasa | `Asia/Makassar`, locale `id` |

> Jika versi Laravel atau PHP yang dipakai berbeda, ubah tabel ini dulu sebelum mulai coding.

## Urutan baca

1. `AGENT.md` (ini)
2. `TASK.md` — tugas yang sedang dikerjakan
3. `PRD.md` — aturan bisnis dan fitur
4. `DATABASE.md` — skema untuk migration dan model
5. `ARCHITECTURE.md` — struktur kode, alur penting, scheduler, deployment
6. `SECURITY.md` — izin per peran dan aturan keamanan
7. `SEEDER.md` — data awal dan skenario uji
8. `DESIGN.md` — token dan komponen UI (wajib untuk semua tampilan)

Satu fakta hanya ditulis di satu file. Jika dua file bertentangan, **berhenti dan tanya**, jangan memilih sendiri.

## Aturan keras (jangan dilanggar)

1. Transaksi tidak pernah dihapus atau ditimpa. Pembatalan = **void** dengan alasan wajib.
2. Sisa kuota dibaca dari `memberships.visits_remaining`. Jangan dihitung dari `COUNT(visits)`.
3. Status member (aktif, hampir habis, kedaluwarsa, freeze) **dihitung** lewat scope/accessor, bukan kolom manual.
4. Harga dan nama item disalin ke `transaction_items` (snapshot). Jangan join ke harga paket saat menampilkan riwayat.
5. Uang disimpan sebagai integer Rupiah (`unsignedBigInteger`). Dilarang memakai float atau decimal untuk uang.
6. Checkout, perpanjang, freeze, check-in, dan void dibungkus `DB::transaction()` dengan `lockForUpdate()` pada keanggotaan terkait.
7. Super admin tersembunyi dari owner. Semua query user dan log untuk owner **harus** lewat scope yang sudah disediakan; jangan menulis query manual yang melewatinya.
8. Otorisasi memakai middleware peran di rute **dan** Policy di model. Di Blade pakai `@can`, bukan `if ($user->role === ...)`.
9. Setiap perubahan data penting dicatat lewat `ActivityLogger` (siapa, aksi, objek, nilai sebelum dan sesudah).
10. Retensi hanya untuk kategori yang tercantum di `ARCHITECTURE.md`. Member, PT, dan transaksi tidak pernah ditimpa.
11. UI hanya memakai token dari `DESIGN.md`. Dilarang menulis warna heksadesimal langsung di komponen.
12. Jangan menambah paket Composer atau npm tanpa alasan yang ditulis di bagian Catatan di `TASK.md`.
13. Jangan mengubah file `.md` acuan kecuali diminta. Keputusan baru dicatat di bagian Catatan `TASK.md`.

## Konvensi

- Kode (tabel, kolom, class, variabel) berbahasa Inggris. Teks antarmuka, pesan validasi, dan struk berbahasa Indonesia (`lang/id`).
- Pola: Route → Middleware → Controller tipis → FormRequest → Service → Model. Logika bisnis di `app/Services`.
- Nilai tetap (peran, jenis paket, status) memakai PHP Enum di `app/Enums`, disimpan sebagai string, bukan `enum` MySQL.
- Format Rupiah lewat helper `rupiah()` (`Rp 1.250.000`). Format tanggal Indonesia (`12 Des 2026`).
- Kode mengikuti Laravel Pint (`vendor/bin/pint`).

## Perintah

```bash
php artisan migrate:fresh --seed   # reset database + data uji (hanya lokal)
php artisan test                   # jalankan seluruh test
vendor/bin/pint                    # rapikan kode
npm run build                      # build aset sebelum deploy
php artisan route:list             # cek rute dan middleware
php artisan schedule:list          # cek jadwal otomatis
```

## Alur kerja per tugas

1. Ambil **satu** tugas dari `TASK.md`.
2. Baca bagian terkait di `PRD.md`, `DATABASE.md`, dan `ARCHITECTURE.md`.
3. Kerjakan: migration, model, service, controller, request, policy, view, dan **test**.
4. Jalankan `php artisan test` dan `vendor/bin/pint`.
5. Centang tugas di `TASK.md` dan tulis catatan singkat jika ada keputusan atau penyimpangan.
6. Jangan mengerjakan tugas lain di luar yang diminta.

## Definisi selesai

- Fitur berjalan sesuai kriteria di `TASK.md`.
- Ada test untuk aturan bisnis dan otorisasi (peran yang tidak berhak ditolak).
- Tidak melanggar aturan keras di atas.
- Tampilan mengikuti `DESIGN.md` dan diuji di lebar 375 px dan 1280 px.
- Test lulus, Pint bersih.
