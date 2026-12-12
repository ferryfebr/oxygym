# SEEDER.md — Data awal dan data uji OXYGYM

Dua seeder dengan tujuan berbeda. **Data contoh tidak boleh masuk produksi.**

| Seeder | Dijalankan di | Isi |
| --- | --- | --- |
| `ProductionSeeder` | lokal dan produksi | akun super admin dan owner, pengaturan retensi bawaan |
| `DemoSeeder` | hanya lokal (`APP_ENV=local`) | semua data uji di bawah. Menolak berjalan jika `APP_ENV=production` |

`DatabaseSeeder` memanggil `ProductionSeeder`, lalu `DemoSeeder` hanya bila `app()->isLocal()`.

Perintah: `php artisan migrate:fresh --seed` (lokal), `php artisan db:seed --class=ProductionSeeder` (produksi).

## ProductionSeeder

Kredensial dibaca dari `.env`, tidak ditulis di kode:

```
SUPERADMIN_NAME=
SUPERADMIN_EMAIL=
SUPERADMIN_PASSWORD=
OWNER_NAME=
OWNER_EMAIL=
OWNER_PASSWORD=
```

| Akun | Peran | Catatan |
| --- | --- | --- |
| Super admin | `super_admin` | `is_hidden = true`, `must_change_password = true` |
| Owner | `owner` | `must_change_password = true` |

Pengaturan retensi bawaan (`retention_settings`), semuanya aktif:

| category | mode | limit_value |
| --- | --- | --- |
| `activity_logs` | rows | 10000 |
| `auth_logs` | rows | 10000 |
| `visits` | days | 365 |
| `transactions` | months | 24 |

## DemoSeeder

Password semua akun demo: `password` (hanya lokal).

### Akun

| Email | Peran |
| --- | --- |
| `superadmin@oxygym.test` | super_admin (tersembunyi) |
| `owner@oxygym.test` | owner |
| `kasir1@oxygym.test`, `kasir2@oxygym.test` | cashier |
| `pt1@oxygym.test`, `pt2@oxygym.test` | trainer |
| `member1@oxygym.test` … | member (untuk beberapa member di bawah) |

### Paket (harga contoh, bisa diubah di aplikasi)

| Nama | type | Durasi / kuota | valid_days | Harga |
| --- | --- | --- | --- | --- |
| Kunjungan Harian | single_visit | 1 kunjungan | - | Rp 30.000 |
| Bulanan | duration | 30 hari | - | Rp 350.000 |
| 3 Bulan | duration | 90 hari | - | Rp 900.000 |
| Tahunan | duration | 365 hari | - | Rp 3.000.000 |
| Paket 10 Kunjungan | visit_pack | 10 kunjungan | 60 | Rp 250.000 |
| Sesi PT 8x | pt_session | 8 sesi | 60 | Rp 800.000 |

### Produk (contoh)

| Nama | Harga | Stok |
| --- | --- | --- |
| Air Mineral | Rp 5.000 | 100 |
| Minuman Isotonik | Rp 10.000 | 60 |
| Whey Protein (sachet) | Rp 25.000 | 40 |
| Handuk Gym | Rp 35.000 | 15 |

### Skenario member (wajib ada, dipakai untuk test dan uji manual)

| Member | Kondisi | Yang diuji |
| --- | --- | --- |
| Aktif Bulanan | Bulanan, sisa 20 hari | check-in tanpa potong kuota |
| Hampir Habis | Bulanan, sisa 3 hari | badge "hampir habis", daftar pengingat |
| Kedaluwarsa | Bulanan, berakhir 10 hari lalu | check-in ditolak, tawarkan paket |
| Freeze | Bulanan, freeze sejak 5 hari lalu | status freeze, unfreeze menggeser `end_date` |
| Kuota Banyak | Paket 10 Kunjungan, sisa 7 | check-in mengurangi kuota |
| Kuota Tinggal Satu | Paket 10 Kunjungan, sisa 1 | check-in terakhir, lalu ditolak |
| Kuota Habis | Paket 10 Kunjungan, sisa 0 | check-in ditolak |
| Kuota Kedaluwarsa | Paket 10 Kunjungan, sisa 5, `end_date` kemarin | check-in ditolak walau kuota ada |
| Ganda | Bulanan aktif + Paket 10 Kunjungan sisa 8 | check-in memakai durasi dulu, kuota tidak berkurang |
| Perpanjang Awal | Bulanan, sisa 5 hari | perpanjang menyambung dari `end_date + 1` |
| Tanpa Paket | Terdaftar, belum pernah beli | status nonaktif, bisa login portal |
| Dengan PT | Bulanan + Sesi PT 8x sisa 6, dibina `pt1` | jadwal, sesi selesai mengurangi kuota PT |
| Tanpa PT | Bulanan aktif, belum punya PT | tidak muncul di daftar PT mana pun |
| Dengan Data Tubuh | 6 pengukuran dalam 3 bulan | grafik progres portal member |

Tamu drop-in: 3 kunjungan tamu (nama dan HP saja) dengan transaksi `Kunjungan Harian`.

### Data volume (untuk menguji retensi dan performa)

- `activity_logs`: 12.000 baris (campuran kategori `activity` dan `auth`, sebagian dengan `actor_role = super_admin`), tersebar 120 hari.
- `visits`: 3.000 baris tersebar 18 bulan.
- `transactions`: ±1.500 transaksi tersebar 30 bulan, sebagian `void`, dengan item dan metode bayar bervariasi, dan satu atau dua shift kasir per hari.
- 60 member tambahan dari factory (nama dan HP acak).

### Hasil yang harus bisa diverifikasi setelah seeding

- Daftar user untuk owner **tidak** memuat `superadmin@oxygym.test`; untuk super admin memuatnya.
- Log untuk owner tidak memuat entri `actor_role = super_admin`.
- `retention:prune` memangkas `activity_logs` menjadi 10.000 baris terbaru; `visits` lama terhapus, sementara `visits_remaining` member tidak berubah.
- Transaksi yang lebih tua dari 24 bulan diarsipkan ke CSV dan terhapus **setelah** `daily_summaries` terisi; total omzet harian di laporan tetap sama sebelum dan sesudah.
- Skenario "Ganda" tidak mengurangi kuota pada check-in.

## Factory

Sediakan factory untuk: `User`, `Member`, `Trainer`, `Package`, `Product`, `Membership`, `Visit`, `Transaction`, `TransactionItem`, `PtSession`, `ActivityLog`. Gunakan state bernama (misalnya `Membership::factory()->expiringIn(3)`, `->frozen()`, `->exhausted()`) agar test mudah dibaca.
