# PRD.md — Product Requirements Document OXYGYM

Dokumen ini menjelaskan **produk, daftar fitur, fungsi, aturan bisnis, dan status implementasi** OXYGYM. Detail teknis pendukung ada di file lain dan tidak diulang di sini:

| Kebutuhan | File acuan |
| --- | --- |
| Aturan kerja & definisi selesai | `AGENT.md` |
| Daftar tugas & catatan keputusan | `TASK.md` |
| Struktur kode, service, scheduler, deployment | `ARCHITECTURE.md` |
| Skema tabel & kolom | `DATABASE.md` |
| Matriks izin & keamanan | `SECURITY.md` |
| Data awal & skenario uji | `SEEDER.md` |
| Token & komponen visual | `DESIGN.md` |

Jika ada pertentangan antarfile, hentikan dan tanyakan; jangan memilih sendiri.

---

## 1. Ringkasan Produk

**Nama:** OXYGYM — *Breathe. Train. Evolve.*
**Jenis:** Aplikasi web manajemen gym untuk **satu lokasi**.
**Pengguna:** `super_admin`, `owner`, `cashier`, `trainer`, `member`.

### 1.1 Masalah yang diselesaikan

- Pencatatan pembelian paket, produk, kunjungan, dan uang kasir masih manual/terpisah.
- Status keanggotaan (aktif, hampir habis, kedaluwarsa) sulit dipantau dan rawan salah hitung kuota.
- Riwayat transaksi perlu aman: tidak boleh ditimpa, koreksi harus lewat void beralasan.
- Data member, jadwal PT, program latihan, dan progres tubuh sulit diakses kembali oleh member maupun PT.
- Database dan log perlu tumbuh terkendali di hosting terbatas (retensi otomatis, arsip, backup).

### 1.2 Tujuan produk

1. Menyediakan alur **POS ↔ keanggotaan ↔ check-in** yang konsisten dan dapat diaudit.
2. Menghitung status member dan sisa kuota dari satu sumber kebenaran (`memberships.visits_remaining`).
3. Memberi owner laporan omzet, kehadiran, dan member dalam bentuk ringkas serta ekspor CSV aman.
4. Memberi member portal mandiri untuk melihat kartu, status, jadwal PT, program, progres, dan riwayat.
5. Menjaga keamanan data (super admin tersembunyi, otorisasi dua lapis, upload aman, backup di luar folder publik).
6. Menjaga pertumbuhan penyimpanan lewat ringkasan harian, retensi, arsip transaksi, monitor, dan backup mingguan.

### 1.3 Ruang lingkup

**Termasuk:** autentikasi multi-peran, manajemen user, member, PT dan penugasan, paket, produk & stok, promo/pengumuman, POS dan shift kasir, modal konfirmasi & sukses pembayaran, drop-in, check-in, void, kalender sesi PT, program latihan, data tubuh & grafik progres, portal member, dashboard owner, laporan & ekspor CSV, log aktivitas, retensi data, arsip transaksi, monitor penyimpanan, backup database, scheduler, desain gelap responsif.

**Belum termasuk / di luar cakupan saat ini:**

- Multi-cabang / multi-tenant, mesin absensi sidik jari, payment gateway online (metode bayar hanya dicatat), aplikasi mobile native, SPA, email marketing/push notification.
- Reset password mandiri lewat email (saat ini diarahkan ke admin).
- Halaman `/admin` khusus "pengaturan sistem" dan ekspor log (belum ada definisi skema; lihat Bagian 6).

---

## 2. Peran Pengguna dan Tanggung Jawab

Detail izin per aksi ada di `SECURITY.md`. Ringkasan tanggung jawab produk:

| Peran | Tujuan utama | Fitur utama |
| --- | --- | --- |
| `super_admin` | Pengendali sistem dan retensi data | Semua user termasuk super admin, log penuh, pengaturan retensi, monitor penyimpanan, backup, unduh arsip, seluruh fitur management/POS |
| `owner` | Mengelola operasional gym | Dashboard & laporan, member, PT, paket, produk, promo/pengumuman, transaksi, void, laporan/ekspor, user kasir/PT/member (tanpa super admin), log tersaring |
| `cashier` | Melayani transaksi harian | Dashboard kasir (pemasukan hari ini tanpa filter), POS, buka/tutup shift sendiri, riwayat shift sendiri, check-in, pencarian member (ringkas), transaksi hari ini/shift sendiri, konversi tamu drop-in |
| `trainer` | Mendampingi member binaan | Dashboard PT, kalender sesi PT miliknya, program latihan & data tubuh untuk member binaan aktif, pencarian member binaan |
| `member` | Melihat data pribadi | Portal member: kartu, status, sisa hari/kuota, jadwal PT, program, grafik progres, riwayat bayar/kunjungan, promo/pengumuman aktif |

**Aturan super admin tersembunyi:** akun super admin memakai `is_hidden = true`, dibuat lewat seeder, dan tidak boleh dilihat, diubah, dihapus, atau diakses owner (termasuk lewat URL langsung → 404). Daftar user, log, dan hitungan total untuk owner wajib memakai scope `visibleTo()`.

---

## 3. Daftar Fitur, Fungsi, dan Status

Keterangan status: **Selesai** = sudah berjalan dan teruji; **Sebagian** = berjalan dengan batasan/keputusan masih terbuka; **Belum** = belum diimplementasikan.

### 3.1 Autentikasi dan Akun

| Fitur | Fungsi | Peran | Aturan kunci | Status |
| --- | --- | --- | --- | --- |
| Login multi-peran | Masuk ke dashboard sesuai peran (`/dashboard` mengarahkan ke area masing-masing) | Semua | Email + password, rate limit 5 percobaan/menit per email+IP, akun nonaktif ditolak, regenerasi sesi, login & gagal login dicatat kategori `auth` | Selesai |
| Keamanan sesi | Melindungi sesi dan header respons | Semua | Sesi driver `file`, cookie `secure`/`http_only`/`same_site=lax`, middleware `EnsureActiveUser` mengeluarkan akun nonaktif, `SecurityHeaders` mengirim X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy | Selesai |
| Ganti kata sandi wajib | Memaksa akun buatan admin mengganti password saat login pertama | Semua | `must_change_password` diarahkan ke halaman ganti password sebelum mengakses rute lain; password lama diverifikasi; minimal 8 karakter huruf + angka | Selesai |
| Ganti kata sandi mandiri | Pengguna dapat mengganti password kapan saja | Semua | Wajib `current_password`, konfirmasi password baru, tercatat di log | Selesai |
| Lupa kata sandi | Memulihkan akses akun | Semua | Saat ini halaman login mengarahkan menghubungi owner/super admin; admin dapat mereset lewat edit user (password baru → wajib ganti saat login). Reset mandiri via email belum ada | Sebagian |
| Manajemen user | CRUD akun dan status aktif | `super_admin`, `owner` (kasir/PT/member saja) | Akun baru `must_change_password=true`; super admin hanya dibuat/dikelola super admin; owner tidak melihat super admin (404); hapus = soft delete dengan alasan; perubahan peran/status dicatat di log | Selesai |
| Log aktivitas & autentikasi | Menyimpan jejak audit perubahan penting | `super_admin` (penuh), `owner` (tanpa aktivitas super admin) | Menyimpan `actor_role`, kategori `activity`/`auth`, aksi, subjek, nilai lama/baru, IP; tidak ada fitur ubah/hapus manual; owner memakai scope `visibleTo()` | Selesai |

### 3.2 Master Data

| Fitur | Fungsi | Peran | Aturan kunci | Status |
| --- | --- | --- | --- | --- |
| CRUD Member | Mengelola identitas member | `owner`, `super_admin` | Kode otomatis `OXY-00001`; nonaktifkan = soft delete dengan alasan; tautan WhatsApp dari nomor HP; pencarian prefix nama/HP/kode memakai indeks; opsi tautkan akun portal role `member` | Selesai |
| Foto member | Menyimpan foto profil member | `owner`, `super_admin` | Hanya jpg/jpeg/png/webp, maksimal 2 MB, di-resize maksimal ±800 px dan dikonversi ke WebP (metadata dibuang), nama file acak di `storage/app/public` lewat `storage:link`, file lama dihapus setelah file baru berhasil tersimpan | Selesai |
| Status & daftar member | Memantau kondisi member dan riwayatnya | `owner`, `super_admin` | Filter aktif, hampir habis (H-7), kedaluwarsa, nonaktif; status dihitung dari keanggotaan, bukan kolom manual; profil menampilkan riwayat keanggotaan, pembayaran, kunjungan, PT, program, data tubuh | Selesai |
| CRUD Personal Trainer | Mengelola profil PT | `owner`, `super_admin` | Terhubung 1:1 ke akun role `trainer`; PT nonaktif = soft delete; daftar akun PT yang sudah terhubung dikecualikan | Selesai |
| Penugasan member–PT | Menghubungkan member dengan PT | `owner`, `super_admin` | Tabel `member_trainer`; penugasan aktif bila `ended_at IS NULL`; satu member hanya punya satu PT aktif; mengakhiri penugasan mengisi `ended_at`; PT hanya melihat/mengelola member binaan aktif | Selesai |
| CRUD Paket | Menjual paket durasi, kuota kunjungan, kunjungan harian, dan sesi PT | `owner`, `super_admin` | Empat jenis: `duration` (wajib `duration_days`), `visit_pack` & `pt_session` (wajib `visit_quota` + `valid_days`), `single_visit` (kuota = 1); harga integer Rupiah; paket nonaktif/soft delete tidak muncul di POS tetapi riwayat lama tetap tampil | Selesai |
| CRUD Produk & stok | Menjual produk tambahan dan mengontrol stok | `owner`, `super_admin` | Stok tidak boleh negatif; berkurang saat transaksi `paid`, kembali saat void; validasi agregat qty per produk + lock baris saat checkout | Selesai |
| Promo | Memberi informasi promo di portal member | `owner`, `super_admin` (kelola); kasir/trainer/member (lihat) | Tayang bila `is_active` dan tanggal hari ini di antara `start_date`–`end_date` (null = tanpa batas akhir); promo hanya informasi, diskon POS tetap diinput kasir. Tampilan kasir belum tersedia | Selesai untuk owner/member; Sebagian untuk kasir |
| Pengumuman | Memberi informasi resmi gym di portal member | `owner`, `super_admin` (kelola); member (lihat) | Tayang bila aktif, `published_at <= sekarang`, dan belum `expires_at`; mencatat `created_by`; tampilan kasir belum tersedia | Selesai untuk owner/member; Sebagian untuk kasir |

### 3.3 Keanggotaan

| Fitur | Fungsi | Peran | Aturan kunci | Status |
| --- | --- | --- | --- | --- |
| Pembelian keanggotaan | Membuat keanggotaan dari transaksi paket | Sistem (dari POS) | `duration`: `start_date = max(hari ini, end_date keanggotaan duration terakhir non-void + 1 hari)`, `end_date = start_date + duration_days - 1`; `visit_pack`/`pt_session`: `visits_remaining = visit_quota`, `end_date = hari ini + valid_days - 1`; `single_visit` bukan keanggotaan melainkan kunjungan | Selesai |
| Perpanjangan paket durasi | Menyambung masa aktif member | Sistem (dari POS) | Menyambung dari `end_date + 1`; dibungkus transaksi + lock keanggotaan | Selesai |
| Status member terhitung | Menentukan label dan filter member | Sistem | Lihat definisi di Bagian 4.2; dihitung lewat scope/accessor; kategori/aksi/status freeze sudah dihapus sesuai keputusan pitching client | Selesai |

### 3.4 POS dan Operasional

| Fitur | Fungsi | Peran | Aturan kunci | Status |
| --- | --- | --- | --- | --- |
| Shift kasir | Menjaga kas laci per sesi kerja | `cashier`, `owner`, `super_admin` | Satu kasir hanya satu shift terbuka; buka mencatat `opening_cash`; tutup menghitung `expected_cash = kas awal + total transaksi tunai paid pada shift itu`, menampilkan selisih terhadap `closing_cash`; POS menolak checkout tanpa shift terbuka | Selesai |
| Dashboard kasir | Menampilkan pemasukan hari ini milik kasir yang login | `cashier` | Route `/dashboard`; menampilkan total pemasukan hari ini (transaksi `paid` milik sendiri), jumlah transaksi selesai, rincian tunai/QRIS/transfer, status shift terbuka, dan 5 shift terbaru; hanya hari ini dan tanpa filter tanggal; akun `must_change_password` tetap diarahkan ganti password dulu | Selesai |
| Riwayat shift | Menelusuri riwayat buka/tutup shift | `cashier` (shift sendiri), `owner`/`super_admin` (semua kasir) | Halaman `/pos/shifts`; kasir hanya melihat shift miliknya sendiri (parameter filter diabaikan) tanpa filter; owner/super admin melihat semua shift kasir beserta nama kasir, waktu buka/tutup, kas awal, kas diharapkan, kas akhir, selisih, catatan, dan status TERBUKA/DITUTUP | Selesai |
| Pencarian member POS | Menemukan member cepat saat transaksi | `cashier`, `owner`, `super_admin` | Autocomplete maksimal 6 hasil, prefix nama/HP/kode, rate limit 60/menit per user; menampilkan nama, HP, kode, badge status, paket, sisa hari/kuota; data ringkas | Selesai |
| Keranjang & checkout | Membuat transaksi penjualan | `cashier`, `owner`, `super_admin` | Paket + produk, qty, diskon nominal (dibatasi maksimal subtotal), metode `cash`/`qris`/`transfer` (hanya dicatat), catatan; harga & nama dihitung ulang dari database lalu disalin sebagai snapshot ke `transaction_items`; stok divalidasi agregat & dikunci; kode unik `OXY-YYYYMMDD-NNNN`; seluruh proses dalam satu transaksi database | Selesai |
| Modal konfirmasi & sukses pembayaran | Memastikan kasir mengonfirmasi pembayaran selesai lalu menampilkan notifikasi berhasil | `cashier`, `owner`, `super_admin` | Klik **Bayar** membuka modal konfirmasi; setelah dikonfirmasi sistem menyimpan transaksi, kembali ke POS, dan menampilkan modal **Pembayaran Berhasil** berisi kode transaksi, total, dan metode bayar. Tidak ada halaman/pratinjau/cetak struk maupun route struk | Selesai |
| Drop-in non-member | Menjual kunjungan harian tanpa akun member | `cashier`, `owner`, `super_admin` | Paket `single_visit` tanpa member wajib nama + HP tamu; membuat baris `visits` terhubung transaksi; juga bisa untuk member (kunjungan tercatat ke member tanpa keanggotaan) | Selesai |
| Konversi tamu jadi member | Menghubungkan kunjungan lama tamu ke member | `cashier`, `owner`, `super_admin` | Pilih member yang sudah ada atau buat member baru dari nama/HP, lalu `visits.member_id` diisi dan data tamu dikosongkan; hanya untuk kunjungan yang belum terhubung member | Selesai |
| Check-in | Mencatat kunjungan member dan memakai paket yang tepat | `cashier`, `owner`, `super_admin` | Prioritas paket `duration` berlaku (tanpa potong kuota), lalu `visit_pack` berlaku dengan `end_date` terdekat (`visits_remaining` berkurang 1); ditolak bila tidak ada paket berlaku; kuota hanya berkurang sekali per hari per member; dibungkus transaksi + lock keanggotaan; check-in kedua di hari sama dicatat tanpa potong kuota (dialog konfirmasi kasir belum ada) | Selesai; dialog konfirmasi = backlog |
| Void transaksi | Membatalkan transaksi salah | `owner`, `super_admin` | Alasan wajib; hanya transaksi belum void; status menjadi `void`; keanggotaan dari transaksi itu menjadi `void`; stok produk dikembalikan; kunjungan yang sudah tercatat tetap sebagai riwayat; tercatat di log; kasir ditolak | Selesai |
| Halaman transaksi | Menelusuri transaksi | `cashier` (miliknya hari ini), `owner`/`super_admin` (semua) | Untuk kasir: hanya transaksi milik sendiri hari ini, menampilkan ringkasan pemasukan hari ini, tanpa kontrol/parameter filter (filter diabaikan). Owner dapat filter tanggal, status, dan pintasan mingguan/bulanan; detail transaksi read-only; transaksi `paid` tidak dapat diedit | Selesai |

### 3.5 Personal Trainer dan Kesehatan

| Fitur | Fungsi | Peran | Aturan kunci | Status |
| --- | --- | --- | --- | --- |
| Kalender sesi PT | Menjadwalkan, mengubah, membatalkan sesi PT | `owner`, `super_admin`, `trainer` (sesi sendiri) | Tampilan kalender bulanan + agenda mobile; waktu selesai harus setelah mulai; jadwal PT yang tumpang tindih ditolak; hanya sesi `scheduled` yang bisa diubah/dibatalkan; sesi dihubungkan ke keanggotaan `pt_session` berlaku bila ada; sesi milik PT lain → 404 | Selesai |
| Sesi selesai & kuota PT | Mencatat sesi selesai dan mengurangi kuota sekali | `owner`, `super_admin`, `trainer` (sesi sendiri) | Status `done` mengurangi `visits_remaining` paket PT satu kali dalam transaksi + lock; menandai selesai dua kali ditolak; dashboard PT menampilkan rekap sesi selesai bulan berjalan; bila kuota sudah 0 sesi tetap bisa ditandai selesai tanpa pengurangan (keputusan aturan belum final) | Selesai; aturan kuota 0 = backlog |
| Program latihan | Membuat rencana latihan member | `trainer` (member binaan), `owner`, `super_admin` | Judul, isi, `valid_from` opsional; trainer hanya untuk member binaan aktif dan program buatannya sendiri; owner dapat membuat/mengubah/menghapus program dengan memilih PT aktif; member melihat program miliknya di portal | Selesai |
| Data tubuh | Mencatat berat, lemak tubuh, lingkar pinggang | `trainer` (member binaan), `owner`, `super_admin` | Tanggal ukur wajib dan tidak boleh masa depan; nilai numerik dibatasi wajar; mencatat `recorded_by`; setiap input tercatat di log; saat ini hanya tambah & lihat (ubah/hapus belum ada) | Selesai (tambah/lihat) |
| Grafik progres | Menampilkan tren berat & lemak tubuh | `member` (miliknya), `trainer` (member binaan), `owner`/`super_admin` (profil member) | Grafik SVG garis perak di latar gelap; seri berat garis penuh, lemak garis putus-putus; kondisi kosong memakai empty state | Selesai |
| Pencarian member binaan | Mencari member binaan berdasarkan nama/HP | `trainer` | Hanya dalam daftar penugasan aktif milik PT sendiri; prefix match | Selesai |

### 3.6 Portal Member

| Fitur | Fungsi | Peran | Aturan kunci | Status |
| --- | --- | --- | --- | --- |
| Dashboard portal | Menampilkan ringkasan pribadi member | `member` | Mobile-first; hanya data milik `member_id` yang tertaut ke akun; bila akun belum tertaut ke member tampil pesan untuk menghubungi admin | Selesai |
| Kartu member | Identitas visual status keanggotaan | `member` | Aktif: latar gradasi perak, teks gelap, rasio kartu 1,586:1; nonaktif: latar `--bg-elevated` bergaris `--border-strong`; menampilkan kode, nama, paket, HP, label status | Selesai |
| Status & sisa hari/kuota | Mengetahui masa berlaku | `member` | Menampilkan badge status, sisa hari (paket durasi) atau sisa kunjungan (paket kuota), dan tanggal berakhir | Selesai |
| Jadwal PT & program | Melihat jadwal dan program latihan | `member` | Jadwal PT berikutnya berstatus `scheduled` dengan waktu mulai ≥ sekarang (maks. 10); program latihan milik member (maks. 5) beserta PT pembuat | Selesai |
| Riwayat bayar & kunjungan | Transparansi transaksi | `member` | Pembayaran `paid` dan kunjungan terbaru (maks. 10 masing-masing), hanya milik sendiri | Selesai |
| Promo & pengumuman | Informasi yang sedang tayang | `member` | Hanya yang aktif dan dalam masa tayang | Selesai |
| Navigasi mobile | Memudahkan akses di ponsel | `member`, `trainer` | Navigasi bawah maksimal 5 item pada layar < 640 px; sidebar penuh di desktop; target sentuh ≥ 44 px | Selesai |

### 3.7 Dashboard dan Laporan Owner

| Fitur | Fungsi | Peran | Aturan kunci | Status |
| --- | --- | --- | --- | --- |
| Dashboard owner | Ringkasan performa harian/bulanan | `owner`, `super_admin` | Kartu omzet hari ini, minggu ini, bulan ini, transaksi selesai hari ini, jumlah member, member baru bulan ini, member hampir habis; grafik omzet 14 hari dari ringkasan harian/transaksi; satu tombol primer per area | Selesai |
| Laporan periode | Analisis penjualan & kehadiran dengan filter tanggal | `owner`, `super_admin` | Filter `from`–`to`; ringkasan omzet, transaksi selesai, void, kunjungan, member baru, member hampir habis; tabel penjualan harian, transaksi selesai terbaru, member baru, member H-7; laporan omzet hari lama tetap benar setelah transaksi diarsipkan karena memakai `daily_summaries` | Selesai |
| Ekspor CSV | Mengunduh laporan untuk akuntansi/analisis | `owner`, `super_admin` | Empat jenis: `sales` (penjualan harian), `transactions` (transaksi selesai), `members` (member baru), `attendance` (kehadiran); nilai sel yang diawali `=`, `+`, `-`, `@` diberi awalan petik agar aman dari injeksi formula spreadsheet | Selesai |

### 3.8 Admin: Retensi, Arsip, Backup, dan Operasional

| Fitur | Fungsi | Peran | Aturan kunci | Status |
| --- | --- | --- | --- | --- |
| Ringkasan harian | Menyimpan agregat harian sebelum data lama dipangkas | Sistem (`summaries:daily`) | Berjalan setiap hari 00:10; mengisi/memperbarui `daily_summaries` (omzet, transaksi selesai, void, kunjungan) untuk kemarin | Selesai |
| Pengaturan retensi | Mengatur kebijakan pemangkasan data | `super_admin` | Empat kategori: `activity_logs` (rows/days, default 10000 baris), `auth_logs` (rows/days, default 10000 baris), `visits` (days, default 365 hari), `transactions` (months, default 24 bulan); semua aktif; perubahan mode/batas/status tercatat di log dengan nilai lama/baru | Selesai |
| Pemangkasan data | Menjaga ukuran database | Sistem (`retention:prune`) | Berjalan setiap hari 02:00 setelah ringkasan; batch 1000 baris; berdasarkan jumlah baris memakai cutoff id, berdasarkan umur memakai tanggal; member, PT, dan transaksi tidak pernah ditimpa; kuota member aman karena dibaca dari `visits_remaining`; hasil terakhir ditulis ke `last_result` dan log | Selesai |
| Arsip & hapus transaksi lama | Menyimpan transaksi lama di luar database | Sistem (`retention:prune`), `super_admin` (unduh) | Transaksi lebih tua dari batas bulan diarsipkan CSV ke `storage/app/private/archives/transactions-YYYY-MM.csv`; ringkasan harian dipastikan ada dulu; file diverifikasi ada dan jumlah baris cocok; baru dihapus per batch; jika salah satu langkah gagal, tidak ada data dihapus; unduhan hanya super admin, nama file divalidasi regex, dan dicatat di log | Selesai |
| Monitor penyimpanan | Memantau ukuran tabel dan folder | `super_admin` | Ukuran tiap tabel (MySQL `information_schema`), folder `storage/app`, log, arsip, backup; peringatan badge saat melewati ambang (`MONITOR_APP_MB` 1500, `MONITOR_LOGS_MB` 100, `MONITOR_ARCHIVES_MB` 500, `MONITOR_BACKUPS_MB` 500, dapat diubah via env) | Selesai |
| Backup database | Mencadangkan database mingguan | Sistem (`backup:database`), `super_admin` (jalankan/unduh) | Berjalan Minggu 03:00 atau manual dari panel; dump `mysqldump` ke `storage/app/private/backups` (di luar folder publik), menyimpan 4 salinan terakhir; path binary dari `config/backup.php` (`DB_DUMP_PATH`) aman untuk `config:cache`; unduhan hanya super admin dan tercatat di log; prosedur restore diuji manual ke database sementara | Selesai; cron & restore di hosting = checklist rilis |
| Jadwal otomatis | Menjalankan perintah berkala tanpa queue worker | Sistem (`routes/console.php`) | Urutan wajib: `summaries:daily` 00:10 → `retention:prune` 02:00 → `backup:database` Minggu 03:00; produksi memakai satu cron `* * * * * … artisan schedule:run`; `QUEUE_CONNECTION=sync` | Selesai (kode & jadwal) |

### 3.9 Design System dan Antarmuka

| Fitur | Fungsi | Aturan kunci | Status |
| --- | --- | --- | --- |
| Tema gelap & token | Konsistensi visual monokrom premium | Semua warna/jarak/radius/font dari token `resources/css/tokens.css` sesuai `DESIGN.md`; dilarang menulis warna heksadesimal langsung di komponen; warna status hanya untuk makna | Selesai |
| Komponen dasar Blade | Mempercepat & menyeragamkan UI | Tombol (primer/sekunder/ghost/destruktif), input + label + error, kartu, tabel responsif (berubah kartu di layar sempit), badge status, modal, toast, paginasi | Selesai |
| Logo merek | Identitas OXYGYM | Monogram OG + wordmark OXYGYM + tagline; file di `public/brand/` (`logo-full.svg`, `logo-mark.svg`, `logo-wordmark.svg`, PNG cadangan); latar selalu gelap; logo penuh di halaman login, monogram di sidebar/favicon/kartu | Selesai |
| Responsif & aksesibilitas | Nyaman di ponsel, tablet, desktop | Diuji 375 px dan 1280 px; target sentuh ≥ 44 px di POS/portal; fokus keyboard terlihat; kontras ≥ 4,5:1; hormati `prefers-reduced-motion`; portal member/PT punya navigasi bawah di ponsel | Selesai |
| Elemen khas merek | Goresan diagonal & sudut terpotong | Goresan diagonal maksimal satu kali per layar; `.cut-corner` hanya untuk kartu hero/kartu member/CTA login, bukan tabel/form/modal | Selesai |

---

## 4. Aturan Bisnis Inti

### 4.1 Aturan keras (non-negosiabel)

1. Transaksi tidak pernah dihapus/ditimpa; koreksi hanya lewat **void** dengan alasan wajib.
2. Sisa kuota selalu dibaca dari `memberships.visits_remaining`, bukan `COUNT(visits)`.
3. Status member **dihitung** lewat scope/accessor, bukan kolom manual.
4. Harga dan nama item disalin ke `transaction_items` sebagai **snapshot**; riwayat tidak bergantung pada harga paket/produk saat ini.
5. Semua uang disimpan sebagai integer Rupiah (`unsignedBigInteger`), tanpa float/decimal.
6. Checkout, perpanjangan, check-in, dan void dibungkus `DB::transaction()` dengan `lockForUpdate()` pada keanggotaan/baris terkait (POS juga mengunci member & produk).
7. Super admin tersembunyi dari owner; semua query user/log untuk owner wajib memakai scope `visibleTo()`.
8. Otorisasi dua lapis: middleware peran di rute **dan** Policy/Gate di model/aksi; Blade memakai `@can`, bukan cek peran manual.
9. Perubahan data penting dicatat lewat `ActivityLogger` (siapa, aksi, subjek, nilai sebelum/sesudah, peran, IP).
10. Retensi hanya untuk kategori di `ARCHITECTURE.md`; member, PT, dan transaksi tidak pernah ditimpa (transaksi lama diarsipkan dulu).
11. UI hanya memakai token `DESIGN.md`, tanpa warna heksadesimal langsung di komponen.
12. Tidak menambah paket Composer/npm tanpa alasan tertulis di `TASK.md`.
13. Tidak mengubah file `.md` acuan kecuali diminta; keputusan baru dicatat di bagian Catatan `TASK.md`.

### 4.2 Definisi status keanggotaan & member

Hari ini = `today()` zona `Asia/Makassar`.

| Istilah | Definisi |
| --- | --- |
| Keanggotaan berlaku | `status = active`, `start_date <= hari ini <= end_date`, dan (`visits_remaining` null atau `> 0`) |
| Member **aktif** | Punya minimal satu keanggotaan berlaku yang bukan paket durasi yang hampir habis |
| Member **hampir habis** | Keanggotaan `duration` berlaku dengan `end_date` dalam 7 hari ke depan (H-7) |
| Member **kedaluwarsa** | Tidak punya keanggotaan berlaku tetapi pernah punya keanggotaan |
| Member **nonaktif** | Belum pernah punya keanggotaan |
| Keanggotaan **void** | Keanggotaan dari transaksi yang di-void; tidak dipakai check-in dan tidak dihitung sebagai riwayat berlaku |

### 4.3 Aturan per jenis paket

| Jenis | Kolom wajib | Wajib member saat checkout? | Efek saat dibeli |
| --- | --- | --- | --- |
| `duration` | `duration_days` | Ya | Keanggotaan durasi; tanggal mulai menyambung dari akhir keanggotaan durasi terakhir non-void + 1; `visits_remaining = null` |
| `visit_pack` | `visit_quota`, `valid_days` | Ya | Keanggotaan kuota; `visits_remaining = visit_quota`; berlaku `valid_days` sejak pembelian |
| `pt_session` | `visit_quota`, `valid_days` | Ya | Keanggotaan kuota sesi PT; dipakai untuk sesi PT |
| `single_visit` | — (kuota dibakukan 1) | Tidak (tamu cukup nama + HP) | Bukan keanggotaan; membuat `visits` (drop-in) |

### 4.4 Status lain

- **Transaksi:** `paid`, `void`.
- **Metode bayar:** `cash`, `qris`, `transfer` (hanya dicatat; tidak ada integrasi gateway).
- **Sesi PT:** `scheduled`, `done`, `cancelled`, `no_show` (kode status tersedia; alur utama memakai `scheduled`, `done`, `cancelled`).
- **Kategori log:** `activity` (perubahan data/operasional) dan `auth` (login, logout, login gagal).
- **Retensi:** mode `rows` (jumlah baris), `days` (umur hari), `months` (umur bulan untuk transaksi).

### 4.5 Format dan konvensi data

- Kode member: `OXY-00001` (5 digit).
- Kode transaksi: `OXY-YYYYMMDD-NNNN` (unik per hari).
- Uang: format Rupiah lewat helper `rupiah()`, contoh `Rp 1.250.000`.
- Tanggal antarmuka: format Indonesia, contoh `12 Des 2026`, zona waktu `Asia/Makassar`.
- Bahasa kode (tabel/kolom/class) Inggris; teks antarmuka, validasi, dan pesan sistem berbahasa Indonesia (`lang/id`).
- Nilai tetap memakai PHP Enum disimpan sebagai string, bukan `enum` MySQL.
- Tabel master memakai soft delete: users, members, trainers, packages, products.

---

## 5. Kebutuhan Non-Fungsional

| Aspek | Ketentuan |
| --- | --- |
| Stack | PHP 8.2+ (lokal 8.3), Laravel 12, MySQL InnoDB `utf8mb4`, Blade + Alpine.js + CSS token, Vite; `public/build` ikut di-commit |
| Hosting | Domainesia cPanel 2 GB NVMe; tanpa queue worker; session & cache driver `file`; `QUEUE_CONNECTION=sync`; log harian 14 hari |
| Performa | Pencarian member prefix memakai indeks; autocomplete POS maksimal 6 baris; retensi/arsip batch 1000 baris; laporan memakai `daily_summaries` untuk data yang transaksinya sudah diarsipkan |
| Keamanan | Password hash bcrypt/argon2; minimal 8 karakter huruf+angka; rate limit login 5/menit per email+IP; rate limit aksi POS & pencarian member 60/menit per user; CSRF di semua form; escape Blade (`{{ }}`), `{!! !!}` dilarang kecuali alasan tertulis; query hanya lewat Eloquent/binding; header keamanan lewat middleware; HTTPS + redirect HTTP→HTTPS di cPanel |
| Unggahan | Hanya gambar jpg/jpeg/png/webp ≤ 2 MB; validasi MIME + ekstensi; nama acak; konversi WebP ≤ ±800 px; foto/document sensitif tidak di folder publik tanpa cek akses |
| Privasi | Data pribadi (nama, HP, tanggal lahir, foto, data tubuh) hanya untuk peran berhak; HP hanya untuk tautan WhatsApp dan tidak dicatat di log umum; ekspor data member hanya owner/super_admin |
| Backup & arsip | Disimpan di `storage/app/private` (di luar publik); unduhan hanya super admin dan tercatat log; filename download divalidasi regex; rotasi 4 backup terakhir |
| CSV | Nilai sel berawalan `=`, `+`, `-`, `@` diberi tanda petik agar tidak dieksekusi sebagai formula spreadsheet |
| Scheduler | Satu cron cPanel menjalankan `schedule:run`; urutan ringkasan sebelum retensi wajib dijaga; backup mingguan Minggu 03:00 |
| Deployment | Build lokal (`composer install --no-dev --optimize-autoloader`, `npm run build`); unggah di luar `public_html` atau arahkan document root ke `public`; `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, timezone, kredensial MySQL, driver file, kredensial seeder); `key:generate`, `migrate --force`, `db:seed --class=ProductionSeeder`, `storage:link`, `config:cache route:cache view:cache`; izin tulis `storage` & `bootstrap/cache` |
| Definisi selesai fitur | Sesuai kriteria `TASK.md`; ada test aturan bisnis & otorisasi; tidak melanggar aturan keras; tampilan mengikuti `DESIGN.md` di 375 px & 1280 px; `php artisan test` lulus dan Pint bersih |

---

## 6. Status Rilis, Keputusan Terbuka, dan Backlog

### 6.1 Status implementasi per 17 Desember 2026

- Tahap 1 (fondasi, auth, user, member, paket, produk, keanggotaan, POS, check-in, void, transaksi, log), Tahap 2 (PT, portal member, dashboard & laporan), dan Tahap 3 (retensi, arsip, monitor, backup, scheduler) sudah diimplementasikan dan dicentang di `TASK.md`.
- Audit 17 Des 2026 memperbaiki bug POS/keanggotaan, konkurensi/lock, relasi soft-delete, konfigurasi backup, otorisasi Policy/Gate, pengelolaan program latihan oleh owner, pencarian member binaan PT, grafik omzet dashboard, logo merek, dan navigasi bawah mobile.
- Verifikasi: **113 test (575 assertion) lulus**, Pint bersih, `npm run build` sukses, `migrate:fresh --seed` dan `backup:database` berhasil di lingkungan lokal.
- Data uji `DemoSeeder` sesuai `SEEDER.md`: 14 skenario member, 3 tamu drop-in, 60 member factory, 1.500 transaksi, 3.000 kunjungan, 12.000 log, akun demo per peran; hanya boleh berjalan di luar produksi.

### 6.2 Keputusan terbuka / backlog terprioritas

| # | Item | Kondisi saat ini | Yang dibutuhkan |
| --- | --- | --- | --- |
| 1 | Reset kata sandi mandiri | Login mengarahkan ke admin; admin bisa reset lewat edit user. `password_reset_tokens` ada di migration, `MAIL_MAILER=log`. | Putuskan apakah perlu reset via email (butuh konfigurasi mail/queue) atau tetap admin-assisted. |
| 2 | Halaman `/admin` khusus "pengaturan sistem" & "ekspor log" | `ARCHITECTURE.md` menyebutnya, tetapi tidak ada tabel/definisi di `DATABASE.md`. Log penuh super admin sudah tersedia di `/manage/activity-logs` (tanpa filter super admin); ekspor log belum ada. | Definisi produk + skema bila memang diperlukan. |
| 3 | Tampilan kasir untuk kalender sesi PT & promo/pengumuman | Matriks `SECURITY.md` memberi kasir hak "lihat", tetapi belum ada halaman/rute kasir untuk keduanya. | Tambah menu/halaman lihat atau tetapkan bukan prioritas. |
| 4 | Kalender penuh di portal member | Member melihat daftar jadwal PT berikutnya (maks. 10), bukan tampilan kalender bulanan. | Putuskan apakah daftar sudah cukup atau perlu kalender. |
| 5 | Konfirmasi check-in kedua di hari yang sama | Check-in kedua otomatis mencatat kunjungan tanpa mengurangi kuota; belum ada dialog konfirmasi kasir seperti "usulan" di `ARCHITECTURE.md`. | Tambah konfirmasi UI atau sahkan perilaku otomatis. |
| 6 | Aturan sesi PT saat sisa kuota 0 | Sesi `done` tetap ditandai selesai tanpa pengurangan bila `visits_remaining = 0`. | Putuskan: tolak penyelesaian, wajibkan pembelian paket, atau izinkan sebagai sesi tanpa kuota. |
| 7 | Ubah/hapus data tubuh | Data tubuh hanya bisa ditambah dan dilihat (semua peran). Policy `update`/`delete` sudah ada tetapi belum ada rute/UI. | Putuskan apakah koreksi data tubuh perlu fitur ubah/hapus (dengan log). |
| 8 | Checklist rilis produksi manual | Kode & jadwal siap, tetapi HTTPS, cron cPanel, `.env` produksi, ganti password seeder, dan uji restore di hosting belum dilakukan di dalam repo. | Jalankan checklist `SECURITY.md` saat deployment. |
| 9 | `PRD.md` | Sebelumnya tidak ada di repo; dokumen ini kini menjadi acuan fitur & aturan bisnis. | Jaga sinkronisasi dengan `TASK.md` bila ada fitur baru. |

---

## 7. Referensi

- `AGENT.md` — aturan kerja & definisi selesai
- `TASK.md` — daftar tugas, catatan keputusan/penyimpangan
- `ARCHITECTURE.md` — struktur folder, service, alur penting, retensi, scheduler, deployment
- `DATABASE.md` — skema tabel & definisi status
- `SECURITY.md` — matriks izin, autentikasi, unggahan, privasi, daftar periksa rilis
- `SEEDER.md` — akun & data uji, skenario member wajib
- `DESIGN.md` — token desain, komponen, layar kunci, responsif
