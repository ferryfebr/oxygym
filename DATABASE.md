# DATABASE.md — Skema OXYGYM

Acuan untuk migration dan model. Nama tabel dan kolom tidak boleh diubah tanpa memperbarui file ini.

## Konvensi

- MySQL, InnoDB, `utf8mb4`. Primary key `id` bigint unsigned auto increment.
- Semua tabel punya `created_at` dan `updated_at`, kecuali disebutkan lain.
- Uang: `unsignedBigInteger` dalam Rupiah (tanpa desimal).
- Nilai tetap (peran, jenis, status): kolom `string`, dicasting ke PHP Enum di model. Bukan `enum` MySQL.
- Tabel master memakai soft delete (`deleted_at`), ditandai **SD**.
- Foreign key: `restrict` untuk relasi inti, `nullOnDelete` untuk relasi yang boleh kehilangan induk karena retensi (ditandai **N**).

## Urutan migration

`users` → `members`, `trainers` → `member_trainer` → `packages`, `products` → `cashier_shifts` → `transactions` → `transaction_items` → `memberships` → `visits` → `pt_sessions` → `workout_programs`, `body_measurements` → `promos`, `announcements` → `activity_logs` → `retention_settings` → `daily_summaries`

## Tabel

### `users` (SD)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| name | string(100) | |
| email | string(150), unique | |
| password | string | hash |
| role | string(20), index | `super_admin`, `owner`, `cashier`, `trainer`, `member` |
| is_active | boolean, default true | |
| is_hidden | boolean, default false | true untuk super admin; disembunyikan dari owner |
| must_change_password | boolean, default false | akun buatan admin wajib ganti password saat login pertama |
| last_login_at | timestamp, null | |
| remember_token | string, null | |

### `members` (SD)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| user_id | FK users, null, unique, N | akun login portal (opsional) |
| member_code | string(20), unique | contoh `OXY-00001` |
| name | string(100), index | |
| phone | string(20), index | dipakai untuk tautan WhatsApp |
| birth_date | date, null | |
| photo_path | string, null | WebP, maksimal ±800 px |
| note | text, null | |
| joined_at | date | |

### `trainers` (SD)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| user_id | FK users, unique | |
| name | string(100) | |
| phone | string(20) | |
| bio | text, null | |
| is_active | boolean, default true | |

### `member_trainer`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| member_id | FK members | |
| trainer_id | FK trainers | |
| started_at | date | |
| ended_at | date, null | null = penugasan aktif |

Unique: `(member_id, trainer_id, started_at)`.

### `packages` (SD)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| name | string(100) | |
| type | string(20) | `duration`, `visit_pack`, `single_visit`, `pt_session` |
| duration_days | smallint unsigned, null | wajib untuk `duration` |
| visit_quota | smallint unsigned, null | wajib untuk `visit_pack` dan `pt_session`; `single_visit` = 1 |
| valid_days | smallint unsigned, null | masa berlaku kuota sejak pembelian (saran awal 60) |
| price | unsigned bigint | |
| is_active | boolean, default true | |

### `memberships`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| member_id | FK members | |
| package_id | FK packages | |
| transaction_id | FK transactions, null, N | |
| start_date | date | |
| end_date | date | `duration`: akhir masa berlaku. Kuota: batas kedaluwarsa kuota |
| visits_remaining | smallint unsigned, null | null untuk `duration` |
| frozen_at | date, null | terisi saat freeze |
| status | string(10) | `active`, `frozen`, `void`. **Kedaluwarsa dihitung** dari `end_date` dan `visits_remaining` |

Index: `(member_id, end_date)`, `(member_id, status)`.

### `visits` (kena retensi)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| member_id | FK members, null, N | null untuk tamu drop-in |
| guest_name | string(100), null | tamu drop-in |
| guest_phone | string(20), null | tamu drop-in |
| membership_id | FK memberships, null, N | paket yang dipakai |
| transaction_id | FK transactions, null, N | transaksi drop-in (tambahan dari PRD) |
| cashier_id | FK users | |
| checked_in_at | datetime, index | |

### `transactions` (tidak pernah ditimpa)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| code | string(30), unique | `OXY-YYYYMMDD-0001` |
| member_id | FK members, null, N | |
| guest_name, guest_phone | string, null | untuk drop-in non-member |
| cashier_id | FK users | |
| shift_id | FK cashier_shifts, null | |
| subtotal | unsigned bigint | |
| discount | unsigned bigint, default 0 | nominal diskon yang diinput kasir |
| total | unsigned bigint | `subtotal - discount` |
| payment_method | string(20) | `cash`, `qris`, `transfer` (hanya dicatat) |
| status | string(10), index | `paid`, `void` |
| paid_at | datetime, index | |
| voided_by | FK users, null | |
| voided_at | datetime, null | |
| void_reason | string(255), null | wajib saat void |
| note | string(255), null | |

Index: `(member_id)`, `(paid_at)`, `(status)`.

### `transaction_items`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| transaction_id | FK transactions, cascade | |
| item_type | string(10) | `package` atau `product` |
| item_id | unsigned bigint | id paket atau produk |
| name_snapshot | string(150) | nama saat transaksi |
| price_snapshot | unsigned bigint | harga satuan saat transaksi |
| qty | smallint unsigned, default 1 | |
| line_total | unsigned bigint | `price_snapshot * qty` |

### `products` (SD)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| name | string(100) | |
| price | unsigned bigint | |
| stock | int, default 0 | berkurang saat transaksi `paid`, kembali saat void |
| is_active | boolean, default true | |

### `cashier_shifts`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| cashier_id | FK users | |
| opened_at | datetime | |
| closed_at | datetime, null | |
| opening_cash | unsigned bigint | |
| closing_cash | unsigned bigint, null | |
| expected_cash | unsigned bigint, null | dihitung saat tutup: kas awal + transaksi tunai `paid` |
| note | string(255), null | |

### `pt_sessions`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| trainer_id | FK trainers | |
| member_id | FK members | |
| membership_id | FK memberships, null, N | paket sesi PT yang dikurangi |
| starts_at, ends_at | datetime | |
| status | string(15) | `scheduled`, `done`, `cancelled`, `no_show` |
| notes | text, null | catatan sesi dari PT |

Index: `(trainer_id, starts_at)`, `(member_id, starts_at)`. Satu PT tidak boleh punya dua sesi yang tumpang tindih.

### `workout_programs`
`member_id` (FK), `trainer_id` (FK), `title` string(150), `content` text, `valid_from` date null.

### `body_measurements`
`member_id` (FK), `measured_at` date, `weight_kg` decimal(5,2) null, `body_fat_pct` decimal(4,1) null, `waist_cm` decimal(5,1) null, `notes` string(255) null, `recorded_by` FK users. Index `(member_id, measured_at)`.

### `promos`
`title` string(150), `body` text, `start_date` date, `end_date` date null, `is_active` boolean. Bersifat informasi untuk portal member; diskon di POS tetap diinput kasir.

### `announcements`
`title` string(150), `body` text, `published_at` datetime, `expires_at` datetime null, `is_active` boolean, `created_by` FK users.

### `activity_logs` (kena retensi; tanpa `updated_at`)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| user_id | FK users, null, N | |
| actor_role | string(20), index | salinan peran saat aksi; dipakai menyaring log super admin dari owner |
| category | string(10), index | `activity` atau `auth` (login, logout, login gagal) |
| action | string(50) | contoh `member.created`, `transaction.voided` |
| subject_type | string(50), null | |
| subject_id | unsigned bigint, null | |
| old_values, new_values | json, null | |
| ip | string(45), null | |
| created_at | timestamp, index | |

Tidak ada foreign key ke subjek (polimorfik) agar pemangkasan tidak terhalang.

### `retention_settings`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| category | string(30), unique | `activity_logs`, `auth_logs`, `visits`, `transactions` |
| mode | string(10) | `rows` atau `days`; transaksi memakai `months` |
| limit_value | unsigned int | batas baris, hari, atau bulan |
| is_active | boolean | |
| last_run_at | datetime, null | |
| last_result | text, null | ringkasan hasil proses terakhir |

### `daily_summaries`
`date` date unique, `total_revenue` unsigned bigint, `transaction_count` unsigned int, `void_count` unsigned int, `visit_count` unsigned int. Diisi sebelum transaksi dipangkas dan diperbarui harian.

## Definisi status yang dihitung

Hari ini = `today()` di zona `Asia/Makassar`.

- **Keanggotaan berlaku:** `status = active` dan `start_date <= hari ini <= end_date` dan (`visits_remaining` null atau `> 0`).
- **Member aktif:** punya minimal satu keanggotaan berlaku (atau `frozen`, ditampilkan sebagai Freeze).
- **Hampir habis:** keanggotaan `duration` berlaku dengan `end_date` dalam 7 hari ke depan.
- **Kedaluwarsa:** tidak punya keanggotaan berlaku dan pernah punya keanggotaan.
- **Freeze:** keanggotaan `duration` berstatus `frozen`. Saat dilepas: `end_date += (hari ini - frozen_at)` hari, lalu `frozen_at = null` dan `status = active`.
