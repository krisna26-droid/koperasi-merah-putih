# Koperasi Merah Putih

Sistem informasi simpan pinjam koperasi berbasis Laravel 11. Dua peran:

- **Pengurus** (`peran = Admin`): mendaftarkan anggota, mencatat setoran simpanan, mengajukan pinjaman, menerima angsuran, membuat jurnal manual dan jurnal pembalik, mengelola master akun serta pengaturan bunga/denda.
- **Ketua**: menyetujui atau menolak pinjaman, memantau seluruh data dan laporan, mengelola akun pengguna dan identitas koperasi.

Setiap transaksi simpanan, pencairan pinjaman, dan angsuran otomatis dijurnal (double entry). Laporan tersedia sebagai halaman cetak dan unduhan Excel, CSV, serta PDF.

## Koreksi transaksi

Data keuangan tidak diubah atau dihapus diam-diam. Setiap koreksi wajib beralasan dan tercatat di jurnal pembalik serta log aktivitas; Ketua melihat ringkasannya di dashboard.

| Data | Siapa | Cara koreksi |
| --- | --- | --- |
| Setoran simpanan | Pengurus | Ubah anggota/jenis/nominal (jurnal lama dibalik, jurnal baru diposting) atau batalkan |
| Pengajuan pinjaman (belum diputuskan) | Pengurus | Ubah langsung atau batalkan |
| Pinjaman yang sudah dicairkan | Ketua | Batalkan pencairan selama belum ada angsuran, lalu pengurus mengajukan ulang |
| Angsuran | Pengurus | Batalkan angsuran terakhir sebuah pinjaman, lalu catat ulang |
| Jurnal manual | Pengurus | Koreksi (dibalik lalu diganti) atau batalkan |
| Anggota | Pengurus | Ubah data; hapus hanya bila belum pernah bertransaksi |

Transaksi yang dibatalkan memakai soft delete: tidak dihitung di saldo dan laporan, tetapi tetap bisa dilihat (filter "dibatalkan") dan notanya dicetak ulang dengan tanda DIBATALKAN.

## Kebutuhan

- PHP 8.2+ dengan ekstensi `pdo_mysql`, `zip`, `mbstring`, `iconv`
- Composer 2
- Node.js 18+ dan npm
- MySQL 8 atau MariaDB 10.4+

## Instalasi lokal

```bash
composer install
npm install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
# atur DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env
php artisan migrate --seed    # --seed mengisi akun, bagan akun, dan data demo
npm run build                 # atau `npm run dev` saat pengembangan
php artisan serve
```

Akun dari seeder (kata sandi `password123`, segera ganti setelah masuk):

| Username | Peran |
| --- | --- |
| `ketua` | Ketua |
| `pengurus`, `bendahara`, `admin` | Pengurus |

Tanpa seeder, buka `/register` sekali untuk membuat akun Ketua pertama. Setelah ada pengguna, pendaftaran mandiri tertutup dan akun baru dibuat Ketua di menu **Pengguna**.

Untuk database yang sudah berjalan cukup jalankan `php artisan migrate` (migrasi bersifat tambahan, data lama tidak dihapus).

## Pengujian

Test memakai SQLite in-memory (lihat `phpunit.xml`), sehingga tidak menyentuh database lokal.

```bash
php artisan test
```

## Deploy produksi

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Pastikan di `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain HTTPS, `SESSION_SECURE_COOKIE=true`, dan konfigurasi `MAIL_*` bila fitur lupa kata sandi lewat email dipakai. Arahkan document root web server ke folder `public/`, dan pastikan `storage/` serta `bootstrap/cache/` dapat ditulis oleh web server.

## Struktur penting

- `app/Services`: logika bisnis (`SavingsService`, `LoanService`, `AccountingService`, `ReportService`, `DashboardService`, ekspor).
- `app/Support/Navigation.php`: menu sidebar per peran.
- `resources/views/components`: design system (layout, panel, stat, badge, modal, field, ikon SVG lokal).
- `resources/views/akuntansi`, `resources/views/laporan`: halaman yang dipakai bersama Pengurus dan Ketua.
- `lang/id`: pesan validasi dan autentikasi berbahasa Indonesia.
