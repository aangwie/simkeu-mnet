# SIMKEU RT/RW Net

Sistem pencatatan keuangan untuk pengelola jaringan internet lingkungan (RT/RW Net). Aplikasi ini memisahkan uang yang dipegang petugas kolektor dari kas utama admin, menghitung honor petugas otomatis, serta menyajikan laporan laba/rugi, arus kas, dan audit setoran.

Dibangun dengan **Laravel 12**, **MySQL/MariaDB**, **Tailwind CSS v4**, dan **Vite 6**. Tema warna: merah (utama), putih, oranye (aksen), dan hijau emerald (status positif).

---

## 1. Fitur Berdasarkan Role

### Admin (Pemilik / Bendahara)

| Modul | Kemampuan |
| --- | --- |
| Dashboard | Kas utama, pemasukan/pengeluaran bulan berjalan, piutang, kinerja petugas, antrean verifikasi |
| Pelanggan & Paket | CRUD pelanggan, kode pelanggan/PPPoE, wilayah/blok, biaya bulanan, penentuan petugas penagih |
| Tagihan | Tagihan manual per pelanggan, generate tagihan massal semua pelanggan aktif, filter per periode/status/petugas |
| Pembayaran | Catat transfer & tunai ke admin (langsung kas utama), lihat bukti transfer, batalkan pembayaran |
| Setoran Kas | Verifikasi/tolak setoran tunai petugas, lihat rincian nota dalam setoran |
| Honor | Hitung honor per petugas/periode (komisi + tunjangan + bonus/denda), cairkan honor |
| Pengeluaran | Catat bandwidth, listrik, alat jaringan, honor, klaim lapangan; setujui/tolak klaim petugas |
| Laporan | Laba/rugi, arus kas per kategori, rekap metode bayar, piutang, audit selisih setoran, rekap petugas |
| Buku Kas | Buku besar kas utama dengan filter tanggal/tipe/kategori |
| Pengaturan | Pull kode dari GitHub (token `github_pat_...`), migrasi database, bersihkan cache, buat symlink, log terminal |
| Petugas | CRUD akun petugas, atur skema komisi, tunjangan, izin klaim pengeluaran |
| Data Perusahaan | Nama, nomor, alamat, dan logo perusahaan (base64, maks 500 KB) — logo menjadi favicon seluruh halaman |

### Petugas (Kolektor Lapangan)

| Modul | Kemampuan |
| --- | --- |
| Dashboard | Kas tunai di tangan, setoran pending, estimasi honor berjalan, daftar pelanggan belum bayar |
| Pelanggan | Hanya melihat pelanggan di wilayah tugasnya + status tagihan |
| Tagihan | Daftar tagihan pelanggan wilayahnya |
| Pembayaran | Input pelunasan tunai (masuk kas pegangan, komisi dihitung otomatis) |
| Setoran Kas | Ajukan setoran tunai ke admin, pantau saldo kas yang masih dipegang, batalkan pengajuan |
| Honor | Estimasi honor berjalan, rincian tunjangan, riwayat pencairan |
| Pengeluaran | Ajukan klaim lapangan (bila diizinkan admin) |
| Laporan | Rekap penagihan pribadi per periode |

---

## 2. Alur Uang & Perhitungan Honor

```
Pelanggan membayar
   |
   +--> Transfer ke rekening admin ----> Kas Utama Admin (petugas tidak dapat komisi)
   |
   +--> Tunai ke petugas --------------> Kas Pegangan Petugas
                                            |
                                            +--> komisi otomatis dihitung
                                            |
                                   Petugas ajukan setoran
                                            |
                                   Admin verifikasi setoran
                                            |
                                   Saldo pindah ke Kas Utama Admin
```

Rumus honor:

```
Total Hak Petugas = (Jumlah Nota Tunai x Tarif Komisi) + Tunjangan Tetap +/- Bonus/Denda
```

- **Skema A (fixed)** — nominal tetap per nota, contoh Rp 5.000/nota.
- **Skema B (percentage)** — persentase dari nominal tunai tertagih, contoh 5%.
- Transfer langsung ke admin **tidak** menghasilkan komisi.
- Setoran yang **ditolak** mengembalikan dana ke kas pegangan petugas.
- Pencairan honor dicatat sebagai pengeluaran kas utama (`Honor Petugas`).

---

## 3. Skema Database (MySQL/MariaDB)

| Tabel | Fungsi |
| --- | --- |
| `users` | Akun admin/petugas + konfigurasi komisi (`commission_type`, `commission_value`), tunjangan, izin klaim, status aktif |
| `customers` | Data pelanggan, kode/PPPoE, wilayah, petugas penagih, biaya bulanan, status (`active/isolated/inactive`) |
| `invoices` | Tagihan bulanan unik per pelanggan per periode (`unpaid/paid/partial`) |
| `collector_deposits` | Setoran tunai petugas (`pending/verified/rejected`) |
| `payments` | Pembayaran masuk (`cash_collector/transfer_admin/cash_admin`), komisi, tautan setoran, bukti transfer |
| `payroll_payouts` | Rekap & pencairan honor per petugas per bulan (`draft/paid`) |
| `expenses` | Pengeluaran operasional & klaim lapangan (`pending/approved/rejected`) |
| `cash_ledger` | Buku besar kas utama (`debit` = masuk, `credit` = keluar) + referensi sumber transaksi |
| `settings` | Penyimpanan pengaturan sistem (URL repo, branch, token GitHub terenkripsi) |
| `companies` | Profil perusahaan (nama, nomor, alamat) + logo `base64` (`logo_base64`, `logo_mime`, `logo_size`) |

Catatan implementasi:

- `payments.deposit_id` diisi saat petugas **mengajukan** setoran (dana dikunci), lalu status setoran berubah saat admin memverifikasi/menolak.
- Setiap pembayaran transfer/tunai ke admin, verifikasi setoran, pencairan honor, dan pengeluaran yang disetujui otomatis menulis mutasi ke `cash_ledger`.
- Kolom tambahan `expenses` & `reference_type` pada `cash_ledger` melengkapi skema dasar agar laporan laba/rugi dan audit dapat ditelusuri.

---

## 4. Persyaratan

- PHP 8.2+ (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd`, `dom` untuk ekspor)
- Composer 2
- Node.js 18+ dan npm
- MySQL 8 / MariaDB 10.4+

---

## 5. Instalasi

```bash
# 1. Dependensi
composer install
npm install

# 2. Konfigurasi environment
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate

# 3. Buat database MySQL
#    (contoh memakai klien MySQL XAMPP di Windows)
#    C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE simkeu_mnet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Sesuaikan bagian berikut pada `.env`:

```env
APP_NAME="SIMKEU RT/RW Net"
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=simkeu_mnet
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 4. Migrasi + data contoh
php artisan migrate:fresh --seed

# 5. Build aset (produksi) atau jalankan dev server
npm run build
# atau: npm run dev

# 6. Jalankan aplikasi
php artisan serve
```

Buka `http://127.0.0.1:8000`.

---

## 6. Akun Demo (hasil seeder)

| Role | Email | Password |
| --- | --- | --- |
| Admin / Bendahara | `admin@simkeu.test` | `password` |
| Petugas (komisi tetap Rp 5.000/nota) | `budi@simkeu.test` | `password` |
| Petugas (komisi 5%, tanpa izin klaim) | `sari@simkeu.test` | `password` |

Seeder membuat 24 pelanggan, tagihan 3 bulan terakhir, pembayaran campuran transfer/tunai, setoran terverifikasi & pending, honor bulan lalu (draft) dan dua bulan lalu (paid), serta beberapa pengeluaran operasional.

### Tidak bisa login? Pulihkan akun

Seeder **idempoten** — aman dijalankan berulang. Cara tercepat memulihkan akses:

```bash
php artisan simkeu:akun --demo
```

Perintah tersebut membuat/mengaktifkan kembali 3 akun demo beserta kata sandi `password`,
**tanpa menghapus** data pelanggan, tagihan, atau transaksi.

Perintah lain yang berguna:

```bash
php artisan simkeu:akun                     # lihat semua akun + status aktif
php artisan simkeu:akun --demo              # pulihkan akun demo (password: password)
php artisan simkeu:akun --email=admin@simkeu.test --password=SandiBaru123 --role=admin --activate
```

Bila tabel belum ada sama sekali (instalasi baru / setelah pull kode terbaru):

```bash
php artisan migrate --force
php artisan simkeu:akun --demo
```

Halaman login juga menampilkan peringatan **“Belum ada akun di database”** beserta perintah
pemulihan bila tabel `users` masih kosong, dan membedakan pesan **kata sandi salah** dengan
**akun dinonaktifkan**.

---

## 7. Struktur Folder Penting

```
app/
  Exports/                 # ExportDefinition (nilai hasil olahan siap ekspor)
  Http/Controllers/        # Auth, Dashboard, Customer, Invoice, Payment, Deposit,
                           # Payroll, Expense, Report, Collector, Ledger, Settings, Export
  Http/Middleware/         # EnsureUserHasRole (role:admin / role:petugas)
  Models/                  # User, Customer, Invoice, Payment, CollectorDeposit,
                           # PayrollPayout, Expense, CashLedger, Setting, Company
  Queries/ListQueries.php  # Query daftar + filter (dipakai index & ekspor)
  Services/                # PaymentService, DepositService, PayrollService,
                           # ExpenseService, LedgerService, ReportService,
                           # GitService (pull GitHub), SystemService (migrate/cache/symlink),
                           # ExportService, ExcelExportService, PdfExportService
  Support/helpers.php      # rupiah(), periode_id(), tanggal_id(), month_options()
database/
  migrations/              # 10 migrasi utama (users, 7 tabel keuangan, settings, companies)
  seeders/DatabaseSeeder.php
lang/id/                   # Pesan validasi & auth bahasa Indonesia
resources/
  css/app.css              # Tailwind v4 + tema merah/oranye/emerald
  js/app.js                # Sidebar mobile, dropdown, konfirmasi, form setoran
  js/datatable.js          # DataTable: pencarian instan + autocomplete + live search
  js/settings.js           # Panel terminal & tombol perintah sistem
  views/                   # Layout, komponen UI, halaman per modul
  views/exports/pdf.blade.php  # Template PDF (DomPDF)
routes/web.php             # Route admin & petugas (middleware role)
tests/Feature/             # Authentication, AccessControl, CashFlow, Settings
```

---

## 7a. Pengaturan Sistem (Admin)

Menu **Pengaturan** di grup *Manajemen* (sidebar admin) menyediakan empat perintah yang hasilnya tampil pada panel **Terminal Log** layaknya shell:

| Tombol | Perintah yang dijalankan |
| --- | --- |
| Git Pull | `git pull <repo> <branch> --ff-only --no-edit` dengan token GitHub |
| Migrate --force | `php artisan migrate --force` |
| Clear Cache | `php artisan optimize:clear`, `cache:clear`, `config:clear`, `route:clear`, `view:clear` |
| Buat Symlink | `php artisan storage:link --force` (plus verifikasi `public/storage`) |

### Menyiapkan token GitHub

1. Buka GitHub → **Settings → Developer settings → Personal access tokens → Fine-grained tokens**.
2. Buat token dengan akses **Contents: Read** pada repositori yang dituju.
3. Salin token (format `github_pat_xxxxxxxxxxxxxxxxxxxxxxxxxxxxx`) lalu tempel di kolom **Personal Access Token** pada halaman Pengaturan.
4. Isi **URL Repositori** (contoh `https://github.com/username/repo.git`) dan **Branch** (default `main`), lalu simpan.

Catatan teknis:

- Token disimpan **terenkripsi** (`Crypt`) di tabel `settings` dan hanya ditampilkan tersamar (`github_pat_••••DEFG`).
- Token tidak pernah ditulis ke `.git/config`; URL ber-kredensial hanya dipakai sekali saat perintah `git pull` berjalan dan disamarkan pada log.
- Setiap eksekusi dicatat di session (`terminal_log`) sehingga tetap terlihat setelah halaman di-refresh.
- Jika `git pull` gagal karena perubahan lokal, log menampilkan daftar file yang belum di-commit.

---

## 7c. Data Perusahaan & Favicon Dinamis

Menu **Data Perusahaan** berada di grup *Manajemen*, tepat di bawah **Data Petugas** (khusus admin).

Field yang dapat diubah:

| Field | Keterangan |
| --- | --- |
| Nama Perusahaan | Wajib, maks 150 karakter |
| Nomor Perusahaan | Opsional, maks 50 karakter (telepon/WhatsApp) |
| Alamat | Opsional, maks 500 karakter |
| Logo | PNG/JPG/JPEG/WEBP, **maksimal 500 KB** |

### Penyimpanan logo sebagai base64

- Saat diunggah, berkas dibaca sebagai biner lalu di-encode: `base64_encode(file_get_contents(...))`.
- Hasilnya disimpan pada kolom `companies.logo_base64` (tipe `LONGTEXT`), bersama `logo_mime` (mis. `image/png`) dan `logo_size` (byte).
- Tidak ada berkas logo di `public/` — semuanya berasal dari database.
- Model `App\Models\Company` menyediakan `logoBinary()`, `logoDataUri()`, `hasLogo()`, dan `logoSizeLabel()`.
- Profil di-cache (`company.current`) agar tidak query tiap request; cache dihapus otomatis setiap kali data/logonya berubah.

### Logo sebagai favicon seluruh halaman

| Rute | Fungsi |
| --- | --- |
| `GET /favicon.ico` | Favicon dinamis: logo perusahaan, atau ikon SVG bawaan bila belum ada |
| `GET /logo-perusahaan` | Logo ukuran penuh untuk sidebar, halaman login, dan pratinjau |

Kedua rute **publik** (tanpa login) karena browser meminta favicon juga di halaman login.
Pada semua layout dipasang:

```blade
<link rel="icon" href="{{ company_favicon_url() }}" sizes="any">
<link rel="apple-touch-icon" href="{{ company_favicon_url() }}">
```

> Catatan: berkas bawaan `public/favicon.ico` (0 byte) dihapus agar tidak menutupi rute dinamis.
> Setelah mengganti logo, lakukan hard refresh (`Ctrl + F5`) bila tab browser masih menampilkan ikon lama.

Nama perusahaan otomatis dipakai pada judul halaman (`<title>`), sidebar, footer, halaman login,
 serta kop dan footer dokumen PDF.

---

## 7b. DataTable (Pencarian Instan + Autocomplete)

Semua tabel daftar memakai komponen DataTable buatan sendiri (tanpa library eksternal):

- **Ketik langsung terfilter** — baris yang tidak cocok disembunyikan seketika tanpa menekan tombol.
- **Autocomplete** — daftar saran muncul dari data yang ada; navigasi dengan panah atas/bawah, `Enter` untuk memilih, `Esc` untuk menutup.
- **Live search ke server** — setelah 280 ms tanpa ketikan, hasil diambil dari server (mendukung pagination & filter status/periode) lalu isi tabel diganti tanpa reload.
- **Penanda jumlah** — “Menampilkan X dari Y baris” plus indikator memuat.
- **Pintasan** — tekan `/` untuk fokus ke kolom pencarian.

Markup yang dipakai: `table[data-datatable]`, `tbody[data-datatable-body]`, `input[data-datatable-search]`, `[data-datatable-suggestions]`, `[data-datatable-pagination]`, `[data-datatable-count]`.

---

## 7d. Proteksi "419 Page Expired"

Aplikasi dirancang agar **419 Page Expired tidak pernah muncul sebagai jalan buntu**.
Ada empat lapis perlindungan:

### Lapis 1 — Pencegahan (sesi tidak mudah kedaluwarsa)

| Setelan | Nilai | Alasan |
| --- | --- | --- |
| `SESSION_LIFETIME` | `480` (8 jam) | Form yang lama terbuka tetap bisa dikirim |
| `SESSION_EXPIRE_ON_CLOSE` | `false` | Menutup tab tidak langsung menghapus sesi |
| `SESSION_SECURE_COOKIE` | `null` | Otomatis mengikuti skema; **jangan** `true` saat memakai http |
| `SESSION_SAME_SITE` | `lax` | Navigasi biasa tidak kehilangan sesi |
| `SESSION_DOMAIN` | `null` | Cookie mengikuti host yang dipakai |

### Lapis 2 — Keep-alive otomatis

`resources/js/csrf.js` memanggil `GET /csrf-token`:

- setiap **4 menit** selama halaman terbuka,
- saat tab kembali aktif (`visibilitychange` / `focus`),
- saat halaman dipulihkan dari bfcache (`pageshow`).

Setiap panggilan **memperpanjang umur sesi** dan mengembalikan token terbaru yang langsung
diterapkan ke `<meta name="csrf-token">` serta semua `input[name="_token"]`.

### Lapis 3 — Pemulihan otomatis

- **Request AJAX/fetch** yang dijawab `419` → token disegarkan, lalu request **dikirim ulang
otomatis sekali** (transparan bagi pengguna).
- **Form biasa** yang kena `419` → input pengguna (tanpa kata sandi) disimpan, lalu diarahkan
kembali ke halaman form dengan token baru + pesan *“Sesi Anda telah berakhir…”*.
- **Halaman 419** (`resources/views/errors/419.blade.php`) tampil bila redirect tidak dimungkinkan:
  desain mandiri (tanpa aset build), hitung mundur 10 detik, tombol *Kembali & Kirim Ulang*.

### Lapis 4 — Diagnosa & pencegahan dini

```bash
php artisan simkeu:cek            # periksa APP_KEY, driver sesi, cookie, cache, storage, CSRF
php artisan simkeu:cek --bersihkan # sekaligus hapus sesi kedaluwarsa
```

Pemeriksaan yang dilakukan: `APP_KEY`, tabel `sessions`, `SESSION_LIFETIME`, cookie `secure`
vs skema `APP_URL`, `SameSite`, cookie domain, cache store, izin folder, config cache,
endpoint `/csrf-token`, `post_max_size`/`upload_max_filesize`, dan `APP_URL`.

Bila tabel `sessions`/`cache` hilang, aplikasi menampilkan halaman panduan perbaikan
(`resources/views/errors/session.blade.php`) — bukan error 500.

> Catatan: `php artisan migrate:fresh` menghapus tabel `sessions` sehingga semua pengguna
> ter-logout. Setelah menjalankannya, cukup login kembali.

---

## 8. Aturan Bisnis Penting

1. **Pemisahan kas** — uang tunai petugas tidak dihitung sebagai kas utama sampai setoran diverifikasi.
2. **Satu tagihan per periode** — kombinasi `customer_id` + `billing_period` unik.
3. **Komisi hanya untuk tunai** — `commission_earned` dihitung dari nominal pembayaran tunai yang dicatat petugas.
4. **Petugas tidak bisa transfer** — petugas hanya dapat mencatat `cash_collector`; admin mencatat `transfer_admin`/`cash_admin`.
5. **Honor dikunci setelah dicairkan** — rekap periode berstatus `paid` tidak dapat dihitung ulang.
6. **Audit setoran** — selisih dihitung dari nominal setoran terverifikasi dikurangi total transaksi yang dilampirkan; nilai ideal `0`.
7. **Hapus data** — pelanggan dengan riwayat dapat dihapus beserta tagihannya; pembayaran yang sudah masuk setoran terverifikasi tidak dapat dibatalkan langsung.

---

## 9. Tampilan & Responsivitas

- Tema Tailwind v4 kustom: skala `brand` (merah), `accent` (oranye), `emerald` (positif), latar putih/slate.
- Layout responsif: sidebar off-canvas di mobile, topbar sticky, tabel dengan scroll horizontal, dan kartu ringkas pada layar kecil.
- Komponen Blade reusable: `x-icon`, `x-badge`, `x-stat-card`, `x-chart-bars`, `x-progress`, `x-empty`, `x-alerts`, `x-avatar`, `x-datatable-search`, `x-datatable-status`, `x-export-menu`.
- Grafik dibuat dengan HTML/CSS (tanpa dependensi chart eksternal).
- Mendukung mode cetak (`window.print()`) untuk tagihan, setoran, dan honor.
- Tailwind v4 menargetkan browser modern (Chrome/Edge 111+, Safari 16.4+, Firefox 128+).

### Sidebar maximize / minimize

- Tombol minimize/maximize tersedia di header sidebar dan topbar (desktop).
- Saat diperkecil, sidebar menyusut menjadi 5rem dan hanya menampilkan ikon; label muncul sebagai tooltip.
- Status disimpan di `localStorage` (`simkeu-sidebar`) sehingga tetap konsisten antar halaman, dan diterapkan sebelum render agar tidak berkedip.
- Pintasan keyboard: **Ctrl/Cmd + B**. Di mobile sidebar tetap berupa off-canvas drawer.

---

## 9a. Ekspor PDF & Excel

Hampir semua halaman daftar/laporan memiliki tombol **Ekspor** dengan dua pilihan: **Cetak PDF** (A4, siap cetak) dan **Unduh Excel** (`.xlsx`).

| Dataset | Halaman | Format |
| --- | --- | --- |
| `customers` | Data Pelanggan | PDF, XLSX |
| `invoices` | Tagihan Bulanan | PDF, XLSX |
| `payments` | Pembayaran | PDF, XLSX |
| `deposits` | Setoran Kas | PDF, XLSX |
| `payrolls` | Honor Petugas / Honor Saya | PDF, XLSX |
| `expenses` | Pengeluaran | PDF, XLSX |
| `collectors` | Rekap Petugas | PDF, XLSX |
| `ledgers` | Buku Kas | PDF, XLSX |
| `cashflow` | Laporan Arus Kas | PDF, XLSX |
| `audit` | Audit Setoran | PDF, XLSX |
| `summary` | Laporan Keuangan | PDF, XLSX |

Rute: `GET /ekspor/{dataset}/{format}` (`format` = `pdf` atau `xlsx`).

Perilaku penting:

- **Mengikuti filter aktif** — parameter `q`, `status`, `period`, `collector`, `from`, `to`, `type`, `category` diteruskan dari halaman asal sehingga hasil ekspor identik dengan yang tampil di layar.
- **Menghormati role** — petugas hanya bisa mengekspor datanya sendiri (`customers`, `invoices`, `payments`, `deposits`, `payrolls`, `expenses`, `collectors`); dataset kas utama (`ledgers`, `cashflow`, `audit`, `summary`) hanya untuk admin (403 bila dipaksa).
- **Logika query tunggal** — `app/Queries/ListQueries.php` dipakai bersama oleh halaman index dan ekspor agar filter tidak pernah berbeda.
- **Excel** (PhpSpreadsheet): judul, ringkasan filter, header berwarna brand, baris total, format `Rp #,##0`, freeze pane, autofilter, lebar kolom otomatis, dan pengaturan cetak (A4, fit-to-width, header baris berulang).
- **PDF** (DomPDF): header/footer berulang tiap halaman, nomor halaman, tabel bergaris, baris total, dan orientasi otomatis (portrait untuk laporan ringkas, landscape untuk tabel lebar).

---

## 10. Pengujian

```bash
php artisan test
```

Test mencakup autentikasi, kontrol akses per role, alur pembayaran tunai/transfer, verifikasi & penolakan setoran, perhitungan honor, validasi nominal pembayaran, pengaturan sistem (simpan token terenkripsi, migrasi, clear cache, symlink, log terminal), pencarian DataTable, ekspor PDF/Excel (semua dataset, filter, dan batasan role), serta profil perusahaan (simpan data, logo base64, batas 500 KB, validasi gambar, hapus logo, dan favicon dinamis), pemulihan akun (seeder idempoten, perintah `simkeu:akun`, pesan login, peringatan akun kosong), dan proteksi 419 (endpoint token, redirect dengan input tersimpan, respons AJAX, halaman 419, `@csrf` pada semua form). Test memakai SQLite in-memory (lihat `phpunit.xml`) sehingga tidak mengganggu database MySQL.

---

## 11. Troubleshooting

| Masalah | Solusi |
| --- | --- |
| `php artisan` tidak menemukan helper `rupiah()` | Jalankan `composer dump-autoload` (autoload `files` di `composer.json`) |
| Aset tampil tanpa gaya | Jalankan `npm install` lalu `npm run build`; pastikan `public/build/manifest.json` ada |
| Tidak bisa konek MySQL | Cek service MySQL, kredensial `.env`, dan pastikan database `simkeu_mnet` sudah dibuat |
| Bukti transfer tidak tampil | Pastikan folder `public/uploads/proofs` dapat ditulis (dibuat otomatis saat upload) |
| Ingin mengulang data demo | `php artisan migrate:fresh --seed` |
| Git pull gagal “Could not resolve host” | Server tidak dapat mengakses internet/DNS; jalankan pull dari jaringan yang memiliki akses ke GitHub |
| Token GitHub ditolak (403/401) | Pastikan token masih aktif dan memiliki izin **Contents: Read** pada repositori |
| Symlink gagal di Windows | Aktifkan **Developer Mode** Windows atau jalankan `php artisan storage:link --force` di terminal Administrator |
| Pencarian tabel tidak live | Pastikan `npm run build` sudah dijalankan agar `resources/js/datatable.js` ikut terkompilasi |
| Ekspor PDF gagal / font kotak | Pastikan ekstensi `gd` & `dom` aktif; DomPDF memakai font DejaVu Sans bawaan |
| Ekspor Excel error `ZipArchive` | Aktifkan ekstensi `zip` pada `php.ini` |
| File ekspor menumpuk di `storage/app/exports` | File dihapus otomatis setelah diunduh; hapus manual bila proses terputus |
| Logo tidak mau diunggah | Pastikan ukuran ≤ 500 KB dan format PNG/JPG/JPEG/WEBP |
| Favicon tidak berubah | Hard refresh (`Ctrl + F5`); pastikan `public/favicon.ico` tidak ada (agar rute dinamis dipakai) |
| **Tidak bisa login** | Jalankan `php artisan simkeu:akun --demo` (akun demo dipulihkan, password `password`) |
| Login selalu kembali ke halaman login | Cek pesan error: “kata sandi salah” vs “akun dinonaktifkan”. Aktifkan dengan `php artisan simkeu:akun --email=... --activate` |
| Login gagal / error 419 | Hapus cookie situs, atau kosongkan tabel `sessions`; jalankan `php artisan config:clear` |
| **419 Page Expired** | Sudah ditangani otomatis. Bila masih muncul: `php artisan simkeu:cek` untuk diagnosa |
| 419 muncul terus setelah deploy | Pastikan `APP_URL` sesuai host yang diakses & `SESSION_SECURE_COOKIE=null` saat http |
| 419 setelah `migrate:fresh` | Tabel `sessions` baru dibuat — semua sesi lama hilang, cukup login ulang |
| Tabel `users`/`companies` tidak ditemukan | `php artisan migrate --force` lalu `php artisan simkeu:akun --demo` |

---

© SIMKEU RT/RW Net — dibangun untuk transparansi keuangan jaringan lingkungan.
