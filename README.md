# ePolisi — Sistem Pengakuan Polisi Digital

PHP 8.1 + MySQL 8 (Laragon) · Bootstrap 5 · Font Awesome · Chart.js. Semua aset disimpan secara lokal, jadi sistem boleh digunakan tanpa internet.

## Cara guna

1. Buka Laragon dan tekan **Start All**.
2. Pasang pangkalan data dan data contoh. Pilih satu cara:
   - Pelayar: `http://localhost/epolisi/install.php`
   - CLI: `php install.php`. Gunakan `php install.php --force` untuk pasang semula (**semua data dipadam**).
3. Buka `http://localhost/epolisi/` (atau `http://epolisi.test` selepas Laragon → Reload).

| Peranan | Log masuk | Kata laluan |
|---|---|---|
| Super Admin | `admin@epolisi.local` / `A0001` | `Admin@123` |
| Admin (akses terhad) | `A0002` | `Admin@123` |
| Staf | `S10234`, `S10511`, `S10145` … | `Staf@1234` |

Tukar kata laluan lalai sebelum sistem digunakan secara sebenar. Jika MySQL anda menggunakan kata laluan, kemas kini `config/config.php`.

### Peranan & kawalan akses

- **Super Admin**: **seorang sahaja** dalam sistem (dikuatkuasakan di borang, pelayan dan pangkalan data). Akses penuh. Hanya peranan ini boleh mencipta atau mengurus akaun Admin, dan menetapkan modul yang boleh diakses oleh setiap Admin (menu **Kawalan Akses Admin**, atau semasa Tambah/Edit pengguna).
- **Admin**: hanya boleh melihat modul yang dibenarkan: Dashboard, Polisi, Kategori, Staf, Jabatan, Rekod, Laporan, Log Audit. Menu lain disembunyikan. Akses terus melalui URL disekat (403) dan direkodkan dalam Log Audit. Admin yang ada modul Staf hanya boleh mengurus akaun Staf dan Intern.
- **Staf**: membaca polisi dan membuat pengakuan.
- **Borang BYOD intern**: Admin Sumber Manusia (dan Super Admin) memuat naik borang BYOD rasmi (PDF) dan menghantarnya kepada intern terpilih melalui menu **Borang BYOD**, dengan arahan dan tarikh akhir pilihan. Intern memuat turun borang, mengisi dan menandatanganinya, kemudian memuat naik semula salinan yang diisi (PDF, JPG atau PNG). Borang dihantar terus kepada HR untuk dilihat, dicetak atau dimuat turun. Fail disimpan dalam `storage/byod` dan hanya boleh dibuka oleh HR dan intern pemilik.
- **Kunci polisi**: polisi yang sudah ada rekod pengakuan dikunci secara automatik (tidak boleh dipadam). Hanya **Super Admin** boleh mengunci atau membuka kunci mana-mana polisi melalui butang 🔒 di senarai atau halaman butiran. Polisi berpengakuan yang dibuka kunci boleh dipadam: ia hilang daripada senarai dan portal staf, tetapi rekod pengakuannya kekal dalam Rekod Pengakuan.
- **Intern**: menggunakan portal staf (baca & akui polisi), dengan lencana Intern tersendiri. Intern **hanya** menerima polisi yang diagihkan kepada "Pelajar Intern"; agihan jabatan dan "Semua jabatan" adalah untuk staf sahaja. Hanya **Super Admin** dan **Admin jabatan Sumber Manusia (kod `SM`)** yang ada modul Polisi boleh menambah atau membuang agihan kepada intern. Admin yang ada modul Staf boleh mengurus akaun Staf dan Intern.

### Bahasa (Bahasa Melayu / English)

- Tukar bahasa melalui butang 🌐 **BM / EN** di bar atas, atau di penjuru halaman log masuk.
- Pilihan disimpan dalam kuki pelayar dan profil pengguna, jadi bahasa yang sama digunakan semasa log masuk seterusnya.
- Teks sumber ialah Bahasa Melayu. Terjemahan English berada dalam `app/lang/en/*.php`, dalam bentuk `'teks BM' => 'English'`. Dalam kod, guna `t('...')`, atau `te('...')` untuk HTML.
- Bahasa lalai ditetapkan melalui `default_locale` dalam `config/config.php`. Jika `i18n_log_missing` dihidupkan, teks yang belum diterjemah direkodkan ke `storage/i18n_missing.log`.
- Data yang disimpan, seperti tajuk polisi, nama jabatan, notifikasi dan Log Audit, kekal dalam bahasa asal ia dimasukkan.

### Naik taraf pangkalan data sedia ada

Jika sistem dipasang sebelum ciri Super Admin wujud, jalankan `php database/migrate.php`. Data sedia ada dikekalkan: A0001 menjadi Super Admin, dan admin sedia ada mendapat semua modul.

## Struktur projek

```
index.php            Front controller (semua laluan: index.php?r=...)
install.php          Pemasang DB + data contoh (dikunci selepas pemasangan)
config/config.php    Tetapan DB, sesi, had muat naik, teks pengakuan
app/routes.php       Jadual laluan + kawalan akses (RBAC)
app/core/            bootstrap, db (PDO), helpers, auth, models, penjana PDF
app/controllers/     auth, staff, common, admin, policies, staff_admin, records
app/views/           layouts + paparan setiap modul
assets/              css, js, vendor (Bootstrap, Font Awesome, Chart.js)
database/schema.sql  9 jadual, VIEW v_assigned, TRIGGER audit
storage/             PDF polisi (tidak boleh diakses terus), app.key
design/              Flow diagram canvas UI/UX
```

## Keselamatan

- Kata laluan disimpan dengan `password_hash()`. Akaun dikunci 15 minit selepas 5 percubaan gagal.
- Sesi menggunakan cookie HttpOnly/SameSite dan `session_regenerate_id`. Sesi tamat selepas 30 minit tidak aktif.
- Token CSRF disemak pada **setiap** POST. Tindakan yang mengubah data hanya diterima melalui POST.
- RBAC (admin/staf) disemak di pelayan, dan cubaan akses tanpa kebenaran direkodkan.
- Semua pertanyaan menggunakan prepared statement PDO (emulasi dimatikan). Output di-escape untuk mencegah XSS.
- Fail yang dimuat naik disemak dari segi sambungan, MIME (finfo), bait `%PDF-` dan saiz (≤10 MB). Fail disimpan dengan nama rawak di `storage/` dan dihidang melalui PHP selepas semakan agihan.
- Rekod pengakuan dilindungi `UNIQUE(user_id, policy_id, policy_version)` dan cap HMAC-SHA256. TRIGGER MySQL menyekat UPDATE/DELETE pada `acknowledgements` dan `activity_logs`.
- Pengepala CSP, X-Frame-Options dan nosniff dihantar. Eksport CSV dilindungi daripada formula injection.
- Folder `app/`, `config/`, `database/` dan `storage/` disekat oleh `.htaccess`.

## Nota

- "Lupa kata laluan" menghantar permintaan kepada admin melalui notifikasi, kerana tiada pelayan e-mel. Admin kemudian menjana kata laluan sementara, dan pengguna dipaksa menukarnya.
- Laporan PDF dijana melalui halaman cetak (pilih *Save as PDF*). Laporan "Excel" ialah fail CSV UTF-8 yang boleh dibuka terus dalam Excel.
- Pilihan "tidak benarkan muat turun" menyembunyikan butang muat turun dan menyekat `dl=1`. Walau bagaimanapun, PDF yang dipaparkan dalam pelayar masih boleh disimpan oleh pengguna yang cekap teknikal.
