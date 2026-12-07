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
| Petugas | CRUD akun petugas, atur skema komisi, tunjangan, izin klaim pengeluaran |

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

Catatan implementasi:

- `payments.deposit_id` diisi saat petugas **mengajukan** setoran (dana dikunci), lalu status setoran berubah saat admin memverifikasi/menolak.
- Setiap pembayaran transfer/tunai ke admin, verifikasi setoran, pencairan honor, dan pengeluaran yang disetujui otomatis menulis mutasi ke `cash_ledger`.
- Kolom tambahan `expenses` & `reference_type` pada `cash_ledger` melengkapi skema dasar agar laporan laba/rugi dan audit dapat ditelusuri.

---

## 4. Persyaratan

- PHP 8.2+ (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`)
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

---

## 7. Struktur Folder Penting

```
app/
  Http/Controllers/        # Auth, Dashboard, Customer, Invoice, Payment, Deposit,
                           # Payroll, Expense, Report, Collector, Ledger
  Http/Middleware/         # EnsureUserHasRole (role:admin / role:petugas)
  Models/                  # User, Customer, Invoice, Payment, CollectorDeposit,
                           # PayrollPayout, Expense, CashLedger
  Services/                # PaymentService, DepositService, PayrollService,
                           # ExpenseService, LedgerService, ReportService
  Support/helpers.php      # rupiah(), periode_id(), tanggal_id(), month_options()
database/
  migrations/              # 8 migrasi utama (users + 7 tabel keuangan)
  seeders/DatabaseSeeder.php
lang/id/                   # Pesan validasi & auth bahasa Indonesia
resources/
  css/app.css              # Tailwind v4 + tema merah/oranye/emerald
  js/app.js                # Sidebar mobile, dropdown, konfirmasi, form setoran
  views/                   # Layout, komponen UI, halaman per modul
routes/web.php             # Route admin & petugas (middleware role)
tests/Feature/             # Authentication, AccessControl, CashFlow
```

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
- Komponen Blade reusable: `x-icon`, `x-badge`, `x-stat-card`, `x-chart-bars`, `x-progress`, `x-empty`, `x-alerts`, `x-avatar`.
- Grafik dibuat dengan HTML/CSS (tanpa dependensi chart eksternal).
- Mendukung mode cetak (`window.print()`) untuk tagihan, setoran, dan honor.
- Tailwind v4 menargetkan browser modern (Chrome/Edge 111+, Safari 16.4+, Firefox 128+).

---

## 10. Pengujian

```bash
php artisan test
```

Test mencakup autentikasi, kontrol akses per role, alur pembayaran tunai/transfer, verifikasi & penolakan setoran, perhitungan honor, serta validasi nominal pembayaran. Test memakai SQLite in-memory (lihat `phpunit.xml`) sehingga tidak mengganggu database MySQL.

---

## 11. Troubleshooting

| Masalah | Solusi |
| --- | --- |
| `php artisan` tidak menemukan helper `rupiah()` | Jalankan `composer dump-autoload` (autoload `files` di `composer.json`) |
| Aset tampil tanpa gaya | Jalankan `npm install` lalu `npm run build`; pastikan `public/build/manifest.json` ada |
| Tidak bisa konek MySQL | Cek service MySQL, kredensial `.env`, dan pastikan database `simkeu_mnet` sudah dibuat |
| Bukti transfer tidak tampil | Pastikan folder `public/uploads/proofs` dapat ditulis (dibuat otomatis saat upload) |
| Ingin mengulang data demo | `php artisan migrate:fresh --seed` |

---

© SIMKEU RT/RW Net — dibangun untuk transparansi keuangan jaringan lingkungan.
