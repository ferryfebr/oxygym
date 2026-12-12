# DESIGN.md — OXYGYM Design System

> Acuan visual untuk seluruh antarmuka OXYGYM (POS, panel admin, portal PT dan member).
> Baca file ini sebelum membuat atau mengubah tampilan apa pun. Jangan menambah warna, font, atau gaya baru di luar yang tertulis di sini.

Brand: **OXYGYM** — *Breathe. Train. Evolve.*
Karakter: gelap, tegas, presisi, premium. Monokrom dengan kilau perak; warna hanya untuk status.

---

## 1. Aturan utama untuk agent

1. **Dark-first.** Seluruh aplikasi memakai tema gelap. Tidak ada mode terang, kecuali struk cetak (hitam di atas putih).
2. **Monokrom.** Hitam, putih, dan perak. Warna lain (hijau, kuning, merah, biru) hanya untuk status dan peringatan, tidak untuk dekorasi.
3. **Satu aksi utama per layar.** Tombol primer (putih) hanya satu di tiap area; sisanya sekunder atau ghost.
4. **Sudut tajam.** Radius kecil (4-8 px). Kesan sudut tegas mengikuti goresan diagonal pada logo.
5. **Banyak ruang kosong.** Kepadatan tinggi hanya di tabel dan POS; halaman lain longgar.
6. **Semua nilai lewat token** (variabel CSS di bagian 3). Dilarang menulis warna heksadesimal langsung di komponen.
7. **Aksesibilitas:** kontras teks minimal 4,5:1, target sentuh minimal 44 px di POS dan portal member, fokus keyboard selalu terlihat.

---

## 2. Logo

- Logo: monogram **OG** dengan goresan diagonal, di atas wordmark **OXYGYM** (huruf lebar, tegas), dan tagline huruf kapital berspasi lebar berwarna abu-abu.
- File logo disimpan di `public/brand/`. Nama file yang dipakai:
  - `logo-full.svg` (monogram + wordmark + tagline), `logo-mark.svg` (monogram saja), `logo-wordmark.svg`
  - `logo-full.png` dan `logo-mark.png` sebagai cadangan
- Latar logo selalu hitam atau sangat gelap (`--bg-base`, `--bg-surface`). Jangan menaruh logo di atas foto atau warna terang.
- Ruang bebas di sekeliling logo minimal setinggi huruf **O** pada wordmark.
- Ukuran minimum: logo penuh 120 px lebar; monogram saja 24 px.
- Pemakaian: logo penuh di halaman login dan splash; monogram di sidebar yang diciutkan, favicon, dan kartu member; wordmark di header dan struk.
- Dilarang: mengubah proporsi, menambah bayangan atau glow, mewarnai di luar putih atau perak, memutar, atau menaruh teks di dalam area logo.

---

## 3. Token desain

Letakkan di `resources/css/tokens.css` dan impor paling awal.

```css
:root {
  /* Latar */
  --bg-base: #0A0A0B;        /* latar halaman */
  --bg-surface: #121214;     /* kartu, panel */
  --bg-elevated: #1A1A1D;    /* modal, dropdown, hover baris */
  --bg-inverse: #F5F5F5;     /* tombol primer, struk */

  /* Garis */
  --border-subtle: #1F1F23;
  --border-default: #2A2A30;
  --border-strong: #3E3E46;

  /* Teks */
  --text-primary: #F5F5F5;
  --text-secondary: #B4B4BC;
  --text-muted: #8A8A93;     /* setara abu-abu tagline logo; kontras ±5,6:1 */
  --text-on-inverse: #0A0A0B;

  /* Perak (aksen merek) */
  --silver-100: #FFFFFF;
  --silver-300: #C9CBD1;
  --silver-500: #8E9097;
  --silver-gradient: linear-gradient(135deg, #FFFFFF 0%, #C9CBD1 45%, #8E9097 100%);

  /* Status (hanya untuk makna, bukan dekorasi) */
  --success: #5FCF8F;
  --warning: #E5B454;
  --danger:  #E5675F;
  --info:    #7AA2E3;
  --success-bg: rgba(95, 207, 143, 0.12);
  --warning-bg: rgba(229, 180, 84, 0.12);
  --danger-bg:  rgba(229, 103, 95, 0.12);
  --info-bg:    rgba(122, 162, 227, 0.12);

  /* Bentuk */
  --radius-sm: 4px;
  --radius-md: 6px;
  --radius-lg: 8px;
  --cut: 12px;               /* ukuran potongan sudut diagonal (lihat bagian 6) */

  /* Jarak (kelipatan 4 px) */
  --space-1: 4px;  --space-2: 8px;   --space-3: 12px; --space-4: 16px;
  --space-5: 24px; --space-6: 32px;  --space-7: 48px; --space-8: 64px;

  /* Tipografi */
  --font-display: "Michroma", "Syncopate", system-ui, sans-serif;
  --font-body: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
  --font-mono: ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;

  /* Gerak */
  --ease: cubic-bezier(0.2, 0, 0, 1);
  --dur-fast: 120ms;
  --dur-base: 200ms;

  /* Bayangan: nyaris tidak dipakai; kedalaman dari warna latar dan garis */
  --shadow-pop: 0 8px 24px rgba(0, 0, 0, 0.5);
  --focus-ring: 0 0 0 2px var(--bg-base), 0 0 0 4px var(--silver-300);
}
```

Jika memakai Tailwind, petakan token ini di `tailwind.config.js` (`theme.extend.colors`, `borderRadius`, `fontFamily`) dan jangan menambah nilai di luar token.

---

## 4. Tipografi

- **Display** (`Michroma`): hanya untuk judul besar halaman, angka hero di dashboard, dan label merek. Huruf kapital, spasi huruf 0,04-0,08 em. Jangan dipakai untuk paragraf atau tabel.
- **Body** (`Inter`): semua teks lain. Angka di tabel, POS, dan laporan memakai `font-variant-numeric: tabular-nums`.
- Muat font dari Google Fonts dengan `display=swap`, atau simpan lokal di `public/fonts/` agar tidak bergantung jaringan.

| Gaya | Ukuran / tinggi baris | Berat | Pemakaian |
| --- | --- | --- | --- |
| Display XL | 40 / 48 | 400 (Michroma) | Angka hero dashboard |
| Display L | 28 / 36 | 400 (Michroma) | Judul halaman |
| H1 | 24 / 32 | 600 | Judul bagian |
| H2 | 18 / 28 | 600 | Judul kartu |
| Body | 14 / 22 | 400 | Teks umum |
| Body besar | 16 / 24 | 400 | Portal member dan POS |
| Label | 12 / 16 | 500, huruf kapital, spasi 0,08 em | Label kolom, tagline, badge |
| Caption | 12 / 16 | 400 | Keterangan, waktu |

---

## 5. Komponen

**Tombol**
- Primer: latar `--bg-inverse`, teks `--text-on-inverse`, tinggi 40 px (POS: 48 px). Hover: latar `--silver-100`.
- Sekunder: transparan, garis `--border-strong`, teks `--text-primary`. Hover: latar `--bg-elevated`.
- Ghost: tanpa garis, teks `--text-secondary`. Hover: teks `--text-primary`.
- Destruktif (void, hapus): garis dan teks `--danger`, wajib dialog konfirmasi dengan kolom alasan.
- Nonaktif: opasitas 40%, kursor `not-allowed`.

**Input dan form**
- Latar `--bg-surface`, garis `--border-default`, radius `--radius-md`, tinggi 40 px.
- Fokus: garis `--silver-300` dan `--focus-ring`. Error: garis `--danger` dan pesan di bawah dengan teks `--danger`.
- Label di atas input (huruf Label), bukan placeholder sebagai label.
- Pencarian member di POS: input besar, hasil autocomplete maksimal 6 baris, tiap baris menampilkan nama, HP, dan badge status.

**Kartu dan panel**
- Latar `--bg-surface`, garis `--border-subtle`, radius `--radius-lg`, padding `--space-5`.
- Tanpa bayangan. Kartu yang bisa diklik: garis menjadi `--border-strong` saat hover.

**Tabel**
- Header: huruf Label, `--text-muted`, garis bawah `--border-default`.
- Baris: tinggi 48 px, garis pemisah `--border-subtle`, hover `--bg-elevated`. Angka rata kanan, `tabular-nums`.
- Di layar sempit, baris berubah menjadi kartu bertumpuk.

**Badge status member dan transaksi**

| Status | Warna | Teks |
| --- | --- | --- |
| Aktif | `--success` di atas `--success-bg` | AKTIF |
| Hampir habis (H-7) | `--warning` di atas `--warning-bg` | HAMPIR HABIS |
| Kedaluwarsa / nonaktif | `--danger` di atas `--danger-bg` | KEDALUWARSA |
| Freeze | `--info` di atas `--info-bg` | FREEZE |
| Void | `--text-muted` dengan garis `--border-default` | VOID |

Badge: tinggi 22 px, radius `--radius-sm`, huruf Label.

**Navigasi**
- Sidebar (admin, owner, kasir): lebar 240 px, bisa diciutkan ke 72 px (hanya ikon dan monogram). Item aktif: teks `--text-primary`, garis kiri 2 px `--silver-300`, latar `--bg-elevated`.
- Portal member dan PT: navigasi bawah di ponsel (maksimal 5 item), sidebar di desktop.
- Ikon: satu keluarga garis tipis (stroke 1,5 px), misalnya Lucide. Jangan mencampur gaya ikon.

**Modal, toast, dan peringatan**
- Modal: latar `--bg-elevated`, garis `--border-default`, `--shadow-pop`, lapisan gelap 70% di belakangnya.
- Toast: kanan atas, hilang otomatis 4 detik; garis kiri 3 px berwarna status.
- Kondisi kosong: ikon garis, satu kalimat penjelasan, satu tombol aksi.

---

## 6. Elemen khas merek

- **Goresan diagonal:** garis perak tipis bersudut sekitar -35°, mengikuti goresan pada logo. Dipakai paling banyak satu kali per layar (pembatas hero, garis bawah judul halaman login).
- **Sudut terpotong:** kartu hero, kartu member, dan tombol CTA di halaman login boleh memakai sudut kanan atas terpotong:
  ```css
  .cut-corner {
    clip-path: polygon(0 0, calc(100% - var(--cut)) 0, 100% var(--cut), 100% 100%, 0 100%);
  }
  ```
  Jangan dipakai di tabel, form, atau modal.
- **Teks perak:** judul display boleh diberi `--silver-gradient` lewat `background-clip: text`, hanya untuk satu judul per halaman.

---

## 7. Layar kunci

**Login**
- Latar `--bg-base`, logo penuh di tengah, form dalam kartu sempit (maksimal 400 px). Satu tombol primer, tautan "lupa password" berupa ghost.

**POS (kasir)**
- Tata letak dua kolom: kiri pencarian member, daftar paket dan produk; kanan ringkasan keranjang yang menempel (sticky), total besar (Display L), dan tombol bayar (primer, 48 px).
- Panel member terpilih: nama, foto kecil, badge status, masa berlaku atau sisa kuota, dan tombol check-in.
- Optimalkan untuk layar tablet dan mouse; semua target minimal 44 px.

**Dashboard owner**
- Baris kartu ringkasan (omzet, transaksi, member baru, member akan habis) dengan angka Display XL, lalu grafik omzet dan tabel.
- Grafik: garis putih/perak di atas latar gelap, area di bawah garis berupa gradasi perak transparan 10%. Gunakan maksimal dua seri; seri kedua `--silver-500`.

**Portal member**
- Mobile-first. Bagian atas: kartu member (lihat bawah), lalu status paket, jadwal PT berikutnya, progres tubuh, promo.
- **Kartu member (usulan):** member aktif memakai latar `--silver-gradient` dengan teks `--text-on-inverse`, monogram di sudut; member nonaktif memakai latar `--bg-elevated` dengan garis `--border-strong` dan teks `--text-secondary`. Rasio kartu 1,586:1 (kartu kredit), sudut terpotong boleh dipakai.

**Struk cetak**
- Hitam di atas putih, lebar 58 mm atau 80 mm, huruf monospasi, wordmark OXYGYM di atas, tagline di bawah. Tanpa warna dan tanpa gradasi.

---

## 8. Gerak

- Transisi warna dan garis: `--dur-fast`; kemunculan modal dan toast: `--dur-base` (fade + geser 8 px).
- Tidak ada animasi dekoratif yang berulang. Hormati `prefers-reduced-motion` dengan mematikan transisi non-esensial.

---

## 9. Responsif

| Breakpoint | Lebar | Perilaku |
| --- | --- | --- |
| Ponsel | < 640 px | Satu kolom, navigasi bawah (member dan PT), tabel menjadi kartu |
| Tablet | 640-1023 px | Sidebar diciutkan, POS dua kolom |
| Desktop | >= 1024 px | Sidebar penuh, konten maksimal 1280 px dan berada di tengah |

---

## 10. Daftar periksa sebelum menyelesaikan tugas tampilan

- [ ] Hanya memakai token dari bagian 3 (tidak ada warna atau ukuran lepas).
- [ ] Hanya satu tombol primer di area yang sama.
- [ ] Warna status hanya untuk status.
- [ ] Teks memenuhi kontras 4,5:1, fokus keyboard terlihat.
- [ ] Tampilan diuji pada lebar 375 px dan 1280 px.
- [ ] Angka uang dan jumlah memakai `tabular-nums` dan format Rupiah (`Rp 1.250.000`).
- [ ] Tanggal memakai format Indonesia (`12 Des 2026`) dan zona waktu `Asia/Makassar`.
