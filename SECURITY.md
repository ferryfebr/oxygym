# SECURITY.md — OXYGYM

Aturan akses dan keamanan. Setiap rute dan aksi baru wajib dicek terhadap file ini.

## Matriks izin

Keterangan: ✔ boleh · own = hanya data miliknya · bound = hanya member binaan aktif · — tidak boleh.

| Sumber daya / aksi | super_admin | owner | cashier | trainer | member |
| --- | --- | --- | --- | --- | --- |
| Pengaturan retensi, monitor penyimpanan, backup | ✔ | — | — | — | — |
| Kelola semua user (termasuk super admin) | ✔ | — | — | — | — |
| Kelola kasir, PT, member (CRUD) | ✔ | ✔ | — | — | — |
| Lihat daftar user | semua | tanpa super admin | — | — | — |
| Paket, produk, promo, pengumuman (CRUD) | ✔ | ✔ | — | — | — |
| Ubah harga paket atau produk | ✔ | ✔ | — | — | — |
| POS: checkout, check-in | ✔ | ✔ | ✔ | — | — |
| Buka dan tutup shift | ✔ | ✔ | ✔ (sendiri) | — | — |
| Void transaksi | ✔ | ✔ | — | — | — |
| Lihat transaksi | semua | semua | hari ini / shift sendiri | — | own |
| Dashboard omzet, laporan, ekspor CSV | ✔ | ✔ | — | — | — |
| Log aktivitas | penuh | tanpa aktivitas super admin | — | — | — |
| Cari member (nama, HP) | ✔ | ✔ | ✔ | bound | — |
| Data member (profil, riwayat) | semua | semua | ringkas (nama, HP, status) | bound | own |
| Kalender sesi PT | ✔ | ✔ | lihat | own (kelola) | own (lihat) |
| Program latihan, catatan sesi, data tubuh | ✔ | ✔ | — | bound (kelola) | own (lihat) |
| Promo dan pengumuman | kelola | kelola | lihat | lihat | lihat |

## Super admin tersembunyi

- Akun super admin punya `users.is_hidden = true` dan dibuat lewat seeder, bukan registrasi.
- Daftar user dan log untuk `owner` selalu memakai scope `visibleTo()` (lihat `ARCHITECTURE.md`). Dilarang membuat query alternatif yang melewatinya.
- Owner tidak boleh melihat, mengubah, menonaktifkan, atau menghapus super admin, termasuk lewat URL langsung (Policy menolak dengan 404, bukan 403, agar keberadaannya tidak bocor).
- Aktivitas super admin tidak muncul di log owner, juga pada ekspor log dan hitungan total.
- Halaman, rute, dan menu `/admin/*` tidak ditampilkan kepada peran lain.

## Autentikasi dan sesi

- Password di-hash (bcrypt atau argon2 bawaan Laravel). Aturan: minimal 8 karakter, mengandung huruf dan angka.
- Akun yang dibuat admin memakai `must_change_password = true`; middleware `ForcePasswordChange` memaksa ganti password sebelum mengakses halaman lain.
- Rate limit login: 5 percobaan per menit per kombinasi email dan IP. Login gagal dicatat (kategori `auth`).
- Sesi memakai driver `file`, cookie `secure`, `http_only`, `same_site=lax`. Regenerasi sesi saat login. Akun `is_active = false` ditolak saat login dan dikeluarkan dari sesi yang berjalan.
- Rate limit tambahan: aksi POS dan pencarian member 60 permintaan per menit per user.

## Otorisasi

- Dua lapis: middleware `EnsureRole` di rute dan Policy di model.
- Pengecekan kepemilikan wajib pada setiap pengambilan data tunggal: member hanya `member_id` miliknya; PT hanya member dengan `member_trainer.ended_at IS NULL`.
- Jangan memercayai ID dari form. Ambil data lewat relasi yang sudah dibatasi (`$trainer->activeMembers()->findOrFail($id)`).
- Mass assignment: gunakan `$fillable` eksplisit. Kolom `role`, `is_hidden`, `status`, `total` tidak pernah diisi dari input pengguna.

## Data dan transaksi

- Total transaksi dihitung ulang di server dari harga di database; angka dari browser tidak dipercaya.
- Transaksi tidak bisa diedit setelah `paid`. Koreksi hanya lewat void dan transaksi baru.
- Void hanya `owner` dan `super_admin`, alasan wajib, dicatat di log.
- Perubahan harga, peran user, pengaturan retensi, dan void selalu masuk `activity_logs` dengan nilai sebelum dan sesudah.
- Log tidak punya fitur ubah atau hapus manual di antarmuka.

## Unggahan file

- Hanya gambar (`jpg`, `png`, `webp`), maksimal 2 MB sebelum diproses. Validasi MIME dan ekstensi.
- Nama file diacak; simpan di `storage/app/public` dan tampilkan lewat `storage:link`.
- Proses ulang gambar (resize dan konversi WebP) sehingga metadata asli dibuang.
- Foto progres atau dokumen sensitif member tidak disimpan di folder publik tanpa pengecekan akses.

## Aplikasi dan server

- Produksi: `APP_DEBUG=false`, `APP_ENV=production`. `.env` berada di luar document root.
- Header lewat middleware `SecurityHeaders`: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` minimal. Aktifkan HTTPS dan redirect HTTP ke HTTPS di cPanel.
- CSRF bawaan Laravel aktif di semua form. Output Blade memakai `{{ }}` (escape); `{!! !!}` dilarang kecuali ada alasan tertulis.
- Query hanya lewat Eloquent atau query builder dengan binding. Dilarang menyusun SQL dari input.
- Ekspor CSV: awali nilai sel yang diawali `=`, `+`, `-`, `@` dengan tanda petik agar tidak menjadi formula spreadsheet.
- Backup database tidak berada di folder publik. Unduhan backup hanya untuk super admin dan dicatat di log.

## Privasi data member

- Data pribadi (nama, HP, tanggal lahir, foto, data tubuh) hanya ditampilkan kepada peran yang berhak sesuai matriks.
- Nomor HP hanya dipakai untuk tautan WhatsApp; jangan ditampilkan di log umum.
- Ekspor data member hanya `owner` dan `super_admin`.

## Daftar periksa sebelum rilis

- [ ] Uji otorisasi: tiap peran ditolak pada rute yang bukan haknya (test otomatis).
- [ ] Owner tidak melihat super admin di daftar user, log, ekspor, maupun lewat URL langsung.
- [ ] `APP_DEBUG=false`, HTTPS aktif, `.env` tidak bisa diakses dari web.
- [ ] Password awal seeder diganti; tidak ada akun contoh di produksi.
- [ ] Rate limit login bekerja; login gagal tercatat.
- [ ] Backup berjalan dan salinan bisa dipulihkan (uji pemulihan sekali).
- [ ] Unggahan menolak file non-gambar dan file terlalu besar.
