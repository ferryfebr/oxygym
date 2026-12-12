# TASK.md — Daftar tugas OXYGYM

Kerjakan **satu tugas per sesi**, urut dari atas kecuali dependensi mengizinkan. Sebelum mulai, baca `AGENT.md`. Centang tugas yang selesai dan tulis catatan keputusan di bagian paling bawah.

Format: `[ ] ID — Tugas` · *butuh:* dependensi · **Selesai jika:** kriteria.

## Tahap 1 — Fondasi dan POS

### Setup
- [ ] **T1.01 — Inisialisasi proyek Laravel 12** · *butuh:* —
  **Selesai jika:** proyek berjalan di Laragon, `.env` lokal MySQL, timezone `Asia/Makassar`, locale `id`, `lang/id` terpasang, Pint dan test kosong berjalan.
- [ ] **T1.02 — Token desain dan layout dasar** · *butuh:* T1.01
  **Selesai jika:** `resources/css/tokens.css` berisi token dari `DESIGN.md`; layout gelap dengan sidebar dan komponen dasar (tombol, input, kartu, tabel, badge, modal, toast) tersedia sebagai komponen Blade.
- [ ] **T1.03 — Enum, helper, dan struktur folder** · *butuh:* T1.01
  **Selesai jika:** enum `Role`, `PackageType`, `MembershipStatus`, `PaymentMethod`, `TransactionStatus`, `PtSessionStatus` ada; helper `rupiah()` dan format tanggal Indonesia ada beserta unit test.

### Autentikasi dan user
- [ ] **T1.04 — Migration `users` dan login multi-peran** · *butuh:* T1.01, T1.03
  **Selesai jika:** login berfungsi, redirect `/dashboard` sesuai peran, `is_active` dihormati, rate limit login 5/menit, login dan login gagal tercatat (kategori `auth`).
- [ ] **T1.05 — Middleware `EnsureRole`, `ForcePasswordChange`, `SecurityHeaders`** · *butuh:* T1.04
  **Selesai jika:** rute per peran terlindungi; akun `must_change_password` diarahkan ke halaman ganti password; header keamanan terkirim; test akses antarperan lulus.
- [ ] **T1.06 — Scope `visibleTo()` dan Policy User** · *butuh:* T1.05
  **Selesai jika:** owner tidak melihat atau mengakses super admin (404 lewat URL langsung); test otorisasi lulus.
- [ ] **T1.07 — `ProductionSeeder`** · *butuh:* T1.04 · lihat `SEEDER.md`
  **Selesai jika:** super admin dan owner dibuat dari `.env`; pengaturan retensi bawaan terisi.
- [ ] **T1.08 — `ActivityLogger` dan tabel `activity_logs`** · *butuh:* T1.04
  **Selesai jika:** log tercatat dengan `actor_role`, `category`, nilai sebelum dan sesudah; halaman log untuk owner menyaring aktivitas super admin.
- [ ] **T1.09 — Kelola user (kasir, PT) oleh owner dan semua user oleh super admin** · *butuh:* T1.06, T1.08
  **Selesai jika:** CRUD sesuai matriks `SECURITY.md`; akun baru wajib ganti password.

### Member dan paket
- [ ] **T1.10 — CRUD member** · *butuh:* T1.05, T1.08
  **Selesai jika:** tambah, ubah, nonaktifkan (soft delete), foto diproses ke WebP, tautan WhatsApp dari nomor HP, pencarian nama dan HP cepat (indeks terpakai).
- [ ] **T1.11 — CRUD paket** · *butuh:* T1.05
  **Selesai jika:** keempat jenis paket bisa dibuat dengan validasi kolom yang wajib per jenis; paket nonaktif tidak muncul di POS.
- [ ] **T1.12 — CRUD produk dan stok** · *butuh:* T1.05
  **Selesai jika:** produk bisa dikelola; stok tidak boleh negatif.
- [ ] **T1.13 — `MembershipService` (beli, perpanjang, hitung status)** · *butuh:* T1.10, T1.11
  **Selesai jika:** aturan di `ARCHITECTURE.md` terpenuhi; unit test: perpanjang menyambung dari `end_date + 1`, status aktif, hampir habis, dan kedaluwarsa dihitung benar.
- [ ] **T1.14 — Freeze dan unfreeze paket durasi** · *butuh:* T1.13
  **Selesai jika:** `end_date` bergeser sebanyak hari freeze; keanggotaan freeze tidak bisa dipakai check-in; test lulus.
- [ ] **T1.15 — Daftar member menurut status** · *butuh:* T1.13
  **Selesai jika:** filter aktif, hampir habis (H-7), kedaluwarsa, freeze berfungsi; riwayat keanggotaan, pembayaran, dan kunjungan tampil di profil member.

### POS dan operasional
- [ ] **T1.16 — Shift kasir** · *butuh:* T1.05
  **Selesai jika:** buka dan tutup shift, `expected_cash` dihitung saat tutup, selisih ditampilkan; POS menolak transaksi tanpa shift terbuka.
- [ ] **T1.17 — POS: pencarian member dan keranjang** · *butuh:* T1.10, T1.11, T1.12, T1.16, T1.02
  **Selesai jika:** autocomplete member (maksimal 6 hasil), panel status member, keranjang dengan paket dan produk, diskon nominal, tampilan mengikuti `DESIGN.md`.
- [ ] **T1.18 — `PosService::checkout` dan struk** · *butuh:* T1.13, T1.17
  **Selesai jika:** transaksi, item (snapshot), keanggotaan, stok, dan kunjungan drop-in dibuat dalam satu transaksi database; kode `OXY-YYYYMMDD-NNNN` unik; struk bisa dicetak atau ditampilkan; total dihitung ulang di server.
- [ ] **T1.19 — Drop-in non-member** · *butuh:* T1.18
  **Selesai jika:** kunjungan harian bisa dijual dengan nama dan HP tamu saja; tamu bisa dijadikan member kemudian dan kunjungan lamanya terhubung.
- [ ] **T1.20 — `CheckInService`** · *butuh:* T1.13, T1.14
  **Selesai jika:** prioritas durasi lalu kuota (kuota terdekat kedaluwarsa dulu); ditolak bila tidak ada paket berlaku; kuota berkurang sekali per hari; unit test mencakup skenario "Ganda", "Kuota Kedaluwarsa", dan "Kuota Habis".
- [ ] **T1.21 — Void transaksi** · *butuh:* T1.18
  **Selesai jika:** hanya owner dan super admin; alasan wajib; keanggotaan dari transaksi itu menjadi `void`; stok kembali; tercatat di log; kasir ditolak.
- [ ] **T1.22 — Halaman transaksi dan log dasar** · *butuh:* T1.18, T1.08
  **Selesai jika:** kasir melihat transaksi hari itu atau shiftnya; owner melihat semua dengan filter tanggal dan pintasan mingguan dan bulanan.

## Tahap 2 — PT dan portal member

- [ ] **T2.01 — CRUD PT dan penugasan ke member** · *butuh:* T1.09
  **Selesai jika:** penugasan memakai `member_trainer` (aktif jika `ended_at` null); PT hanya melihat member binaan aktif.
- [ ] **T2.02 — Kalender sesi PT** · *butuh:* T2.01, T1.13
  **Selesai jika:** buat, ubah, batalkan sesi; tumpang tindih jadwal PT ditolak; tampilan kalender.
- [ ] **T2.03 — Tandai sesi selesai dan kuota sesi PT** · *butuh:* T2.02
  **Selesai jika:** status `done` mengurangi `visits_remaining` paket sesi PT satu kali; tidak bisa dua kali; rekap sesi per bulan per PT.
- [ ] **T2.04 — Program latihan dan catatan sesi** · *butuh:* T2.01
  **Selesai jika:** PT mengelola program dan catatan untuk member binaan saja; member melihat miliknya.
- [ ] **T2.05 — Data tubuh dan grafik progres** · *butuh:* T2.01
  **Selesai jika:** input berat, lemak, lingkar pinggang; grafik progres di portal member.
- [ ] **T2.06 — Promo dan pengumuman** · *butuh:* T1.05
  **Selesai jika:** owner mengelola; tampil di portal member sesuai masa tayang.
- [ ] **T2.07 — Portal member** · *butuh:* T2.03, T2.04, T2.05, T2.06
  **Selesai jika:** dashboard status dan sisa hari atau kuota, kartu member (aktif dan nonaktif), riwayat bayar dan kunjungan, jadwal PT, program, progres, promo; mobile-first dan lolos uji otorisasi (hanya data sendiri).
- [ ] **T2.08 — Dashboard owner dan laporan** · *butuh:* T1.22
  **Selesai jika:** omzet harian, mingguan, bulanan dengan filter tanggal; member baru; member akan habis; laporan penjualan harian, transaksi selesai, daftar member, kehadiran; ekspor CSV aman dari injeksi formula.

## Tahap 3 — Retensi dan operasional

- [ ] **T3.01 — Halaman pengaturan retensi (super admin)** · *butuh:* T1.07
  **Selesai jika:** mode, batas, dan status aktif per kategori bisa diubah; perubahan tercatat di log.
- [ ] **T3.02 — `summaries:daily` dan `daily_summaries`** · *butuh:* T1.22
  **Selesai jika:** ringkasan harian dibuat atau diperbarui; laporan omzet lama memakai ringkasan bila transaksi sudah diarsipkan.
- [ ] **T3.03 — `retention:prune` untuk log dan kunjungan** · *butuh:* T3.01
  **Selesai jika:** pemangkasan per baris dan per umur berjalan dalam batch 1000; hasil tercatat di `last_result`; kuota member tetap benar setelah `visits` dipangkas (test).
- [ ] **T3.04 — Arsip dan penghapusan transaksi lama** · *butuh:* T3.02, T3.03
  **Selesai jika:** ringkasan dicek lebih dulu, CSV diekspor dan diverifikasi, baru dihapus; jika gagal, tidak ada yang dihapus (test); super admin bisa mengunduh arsip.
- [ ] **T3.05 — Monitor penyimpanan** · *butuh:* T1.05
  **Selesai jika:** ukuran tiap tabel, folder `storage/app`, log, arsip, dan backup tampil; peringatan saat melewati ambang.
- [ ] **T3.06 — Backup database mingguan** · *butuh:* T3.05
  **Selesai jika:** dump tersimpan di luar folder publik, empat salinan terakhir dipertahankan, unduhan hanya super admin dan tercatat di log; pemulihan diuji sekali.
- [ ] **T3.07 — Jadwal otomatis dan konfigurasi produksi** · *butuh:* T3.02, T3.03, T3.04, T3.06
  **Selesai jika:** `routes/console.php` berisi jadwal dengan urutan ringkasan sebelum retensi; panduan deployment di `ARCHITECTURE.md` berhasil dijalankan di hosting uji; cron aktif.
- [ ] **T3.08 — Uji keamanan dan rilis** · *butuh:* semua di atas
  **Selesai jika:** seluruh daftar periksa di `SECURITY.md` terpenuhi dan seluruh test lulus.

## Catatan keputusan dan penyimpangan

Tulis di sini setiap keputusan baru atau penyimpangan dari file acuan (tanggal, tugas, alasan, file yang terdampak).

- *(kosong)*
