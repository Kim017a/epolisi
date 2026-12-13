<?php
/**
 * ePolisi — Pemasang pangkalan data & data contoh.
 *  Pelayar : http://localhost/epolisi/install.php  (hanya dari komputer ini)
 *  CLI     : php install.php [--force]
 * Selepas berjaya, fail storage/installed.lock dicipta dan pemasang dikunci.
 */
require __DIR__ . '/app/core/bootstrap.php';
require BASE_PATH . '/app/core/pdf.php';

$lock = BASE_PATH . '/storage/installed.lock';
$isCli = PHP_SAPI === 'cli';

function run_install(): array
{
    $log = [];
    $c = config('db');
    if (!preg_match('/^[A-Za-z0-9_]+$/', $c['name'])) throw new RuntimeException('Nama pangkalan data tidak sah.');

    $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$c['name']}`");
    $log[] = "Pangkalan data '{$c['name']}' sedia.";

    $sql = file_get_contents(BASE_PATH . '/database/schema.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $stmt) {
        if (trim($stmt) !== '') $pdo->exec($stmt);
    }
    $log[] = 'Jadual, VIEW dan TRIGGER dicipta.';

    // Buang fail PDF lama
    foreach (glob(BASE_PATH . '/storage/policies/*.pdf') ?: [] as $f) @unlink($f);

    seed_data($log);

    // Skema penuh sudah merangkumi semua migrasi — tandakan sebagai selesai
    $migs = array_map('basename', glob(BASE_PATH . '/database/migrations/*.sql') ?: []);
    sort($migs);
    file_put_contents(BASE_PATH . '/storage/migrations.json', json_encode($migs, JSON_PRETTY_PRINT));
    return $log;
}

function seed_data(array &$log): void
{
    mt_srand(20261213);
    $now = time();
    $dt = fn(int $ts) => date('Y-m-d H:i:s', $ts);

    /* Jabatan */
    $depts = [['PENT', 'Pentadbiran'], ['KEW', 'Kewangan'], ['ICT', 'Teknologi Maklumat'], ['SM', 'Sumber Manusia'], ['KEJ', 'Kejuruteraan'], ['UND', 'Undang-Undang']];
    $deptId = [];
    foreach ($depts as [$code, $name]) {
        q('INSERT INTO departments (code, name) VALUES (?,?)', [$code, $name]);
        $deptId[$code] = last_id();
    }

    /* Kategori */
    $cats = [
        ['Keselamatan ICT', 'Keselamatan maklumat, rangkaian dan penggunaan aset ICT'],
        ['Sumber Manusia', 'Kehadiran, cuti, perjawatan dan kebajikan kakitangan'],
        ['Kewangan', 'Perolehan, tuntutan dan tatacara kewangan'],
        ['Integriti & Etika', 'Kod etika, konflik kepentingan dan integriti'],
        ['Am & Pentadbiran', 'Garis panduan am, keselamatan pekerjaan dan pentadbiran'],
    ];
    $catId = [];
    foreach ($cats as [$n, $d]) {
        q('INSERT INTO policy_categories (name, description) VALUES (?,?)', [$n, $d]);
        $catId[$n] = last_id();
    }

    /* Pengguna */
    $adminHash = password_hash('Admin@123', PASSWORD_DEFAULT);
    $staffHash = password_hash('Staf@1234', PASSWORD_DEFAULT);
    q('INSERT INTO users (staff_no, name, email, phone, position, password_hash, role, department_id, last_login) VALUES (?,?,?,?,?,?,?,?,?)',
      ['A0001', 'Pentadbir Sistem', 'admin@epolisi.local', '03-8888 1001', 'Super Admin ePolisi', $adminHash, 'superadmin', $deptId['PENT'], $dt($now - 3600)]);
    $adminId = last_id();
    // Admin contoh dengan akses terhad (ditetapkan oleh Super Admin)
    q('INSERT INTO users (staff_no, name, email, phone, position, password_hash, role, department_id) VALUES (?,?,?,?,?,?,?,?)',
      ['A0002', 'Faizal Hakim bin Omar', 'faizal.a0002@epolisi.local', '03-8888 1002', 'Ketua Unit Integriti', $adminHash, 'admin', $deptId['PENT']]);
    $a2 = last_id();
    foreach (['dashboard', 'policies', 'records', 'reports'] as $perm) {
        q('INSERT INTO admin_permissions (user_id, permission, granted_by) VALUES (?,?,?)', [$a2, $perm, $adminId]);
    }

    $staff = [
        ['S10234', 'Aisyah binti Rahman', 'ICT', 'Pegawai Teknologi Maklumat'],
        ['S10511', 'Daniel Lim Wei Jie', 'KEW', 'Akauntan'],
        ['S10398', 'Kumar a/l Rajendran', 'KEJ', 'Jurutera Awam'],
        ['S10145', 'Nurul Huda binti Ismail', 'ICT', 'Penolong Pegawai Teknologi Maklumat'],
        ['S10276', 'Muhammad Hafiz bin Zainal', 'PENT', 'Pembantu Tadbir'],
        ['S10302', 'Siti Aminah binti Yusof', 'SM', 'Pegawai Sumber Manusia'],
        ['S10419', 'Tan Mei Ling', 'KEW', 'Penolong Akauntan'],
        ['S10433', 'Ahmad Firdaus bin Kamal', 'KEJ', 'Penolong Jurutera'],
        ['S10457', 'Priya a/p Subramaniam', 'UND', 'Pegawai Undang-Undang'],
        ['S10468', 'Mohd Azlan bin Hassan', 'PENT', 'Pegawai Tadbir'],
        ['S10472', 'Farah Nadia binti Abdullah', 'SM', 'Pembantu Tadbir (P/O)'],
        ['S10488', 'Lee Kah Hoe', 'ICT', 'Juruteknik Komputer'],
        ['S10495', 'Nor Azizah binti Salleh', 'KEW', 'Pembantu Akauntan'],
        ['S10503', 'Rajesh a/l Muniandy', 'KEJ', 'Jurutera Elektrik'],
        ['S10517', 'Zulkifli bin Mansor', 'PENT', 'Pembantu Operasi'],
        ['S10526', 'Wong Siew Lan', 'SM', 'Penolong Pegawai Sumber Manusia'],
        ['S10534', 'Hairul Nizam bin Abu Bakar', 'ICT', 'Pegawai Keselamatan ICT'],
        ['S10541', 'Nabilah binti Rosli', 'UND', 'Penolong Pegawai Undang-Undang'],
        ['S10558', 'Ganesh a/l Krishnan', 'KEJ', 'Penolong Jurutera'],
        ['S10562', 'Intan Syafiqah binti Razak', 'KEW', 'Pegawai Kewangan'],
        ['S10579', 'Amirul Hakim bin Jaafar', 'PENT', 'Pembantu Tadbir'],
        ['S10583', 'Chong Pei Shan', 'ICT', 'Penganalisis Sistem'],
        ['S10596', 'Roslan bin Ibrahim', 'KEJ', 'Juruteknik'],
        ['S10604', 'Haslinda binti Mat Isa', 'SM', 'Pembantu Tadbir'],
    ];
    $staffRows = [];
    foreach ($staff as $i => [$no, $name, $dc, $pos]) {
        $email = strtolower(preg_replace('/[^a-z]/i', '', explode(' ', $name)[0])) . '.' . substr($no, -3) . '@epolisi.local';
        q('INSERT INTO users (staff_no, name, email, phone, position, password_hash, role, department_id, last_login) VALUES (?,?,?,?,?,?,?,?,?)',
          [$no, $name, $email, '01' . mt_rand(2, 9) . '-' . mt_rand(100, 999) . ' ' . mt_rand(1000, 9999), $pos, $staffHash, 'staff', $deptId[$dc], $dt($now - mt_rand(3600, 86400 * 20))]);
        $staffRows[] = ['id' => last_id(), 'dept' => $dc, 'name' => $name];
    }
    q('INSERT INTO users (staff_no, name, email, position, password_hash, role, department_id, status) VALUES (?,?,?,?,?,?,?,?)',
      ['S10610', 'Kamarul Ariffin bin Sulaiman', 'kamarul.610@epolisi.local', 'Pembantu Operasi', $staffHash, 'staff', $deptId['PENT'], 'inactive']);
    $log[] = 'Jabatan (6), kategori (5), admin (2) dan staf (25) dicipta.';

    /* Polisi */
    $D = 86400;
    $policies = [
        ['EP/ICT/2026/004', 'Polisi Keselamatan ICT', 'Keselamatan ICT', '2.1', '2027-01-01', 'active', 2, 'all', 30, 1, .25,
         'Menetapkan kawalan keselamatan maklumat bagi penggunaan aset ICT, akaun pengguna, e-mel dan rangkaian organisasi.',
         ['Setiap kakitangan bertanggungjawab melindungi ID pengguna dan kata laluan masing-masing dan tidak boleh berkongsi akaun.',
          'Kata laluan mestilah sekurang-kurangnya 12 aksara gabungan huruf, nombor dan simbol serta ditukar setiap 180 hari.',
          'Pengesahan dua faktor (2FA) wajib digunakan untuk akses e-mel dan sistem kritikal dari luar rangkaian pejabat.',
          'Perisian yang tidak berlesen atau tidak diluluskan oleh Jabatan Teknologi Maklumat dilarang dipasang.',
          'Sebarang insiden keselamatan seperti e-mel pancingan data (phishing) mesti dilaporkan dalam tempoh 24 jam.',
          'Skrin komputer mesti dikunci apabila meninggalkan meja kerja.',
          'Data terperingkat tidak boleh disimpan di storan awan peribadi atau peranti mudah alih tanpa penyulitan.'],
         ['2.0', 200, .85]],
        ['EP/IE/2025/011', 'Kod Etika & Integriti Kakitangan', 'Integriti & Etika', '1.4', '2025-11-01', 'active', 45, 'all', 10, 1, .8,
         'Garis panduan tingkah laku, integriti dan pengurusan konflik kepentingan untuk semua kakitangan.',
         ['Kakitangan hendaklah bertugas dengan jujur, amanah, bertanggungjawab dan berintegriti tinggi.',
          'Sebarang hadiah melebihi nilai RM100 berkaitan tugas rasmi mesti diisytiharkan kepada Ketua Jabatan.',
          'Konflik kepentingan sebenar atau yang dilihat wujud perlu diisytiharkan secara bertulis.',
          'Kakitangan dilarang menggunakan kedudukan untuk kepentingan peribadi, keluarga atau rakan.',
          'Maklumat rasmi tidak boleh didedahkan kepada pihak luar tanpa kebenaran.',
          'Salah laku boleh dilaporkan melalui saluran pemberi maklumat yang dilindungi.']],
        ['EP/ICT/2025/002', 'Polisi Perlindungan Data Peribadi', 'Keselamatan ICT', '1.0', '2025-09-01', 'active', 70, 'all', -5, 1, .7,
         'Prinsip pengumpulan, pemprosesan, penyimpanan dan pelupusan data peribadi pelanggan dan kakitangan.',
         ['Data peribadi hanya dikumpul untuk tujuan yang sah dan dimaklumkan kepada subjek data.',
          'Akses kepada data peribadi dihadkan kepada kakitangan yang memerlukannya untuk tugas rasmi sahaja.',
          'Data peribadi tidak boleh dipindahkan ke luar organisasi tanpa kelulusan Pegawai Perlindungan Data.',
          'Dokumen mengandungi data peribadi mesti dilupuskan secara selamat (penghancur kertas / pemadaman selamat).',
          'Sebarang kebocoran data mesti dilaporkan serta-merta kepada Pegawai Perlindungan Data.']],
        ['EP/KEW/2025/007', 'Prosedur Perolehan & Tatacara Kewangan', 'Kewangan', '1.3', '2025-10-15', 'active', 30, ['KEW', 'PENT'], 15, 1, .6,
         'Tatacara perolehan bekalan, perkhidmatan dan kerja serta kawalan perbelanjaan.',
         ['Semua perolehan mesti mematuhi had nilai dan kaedah perolehan yang ditetapkan.',
          'Perolehan melebihi RM50,000 memerlukan sebut harga daripada sekurang-kurangnya lima pembekal.',
          'Pemecahan perolehan untuk mengelak had nilai adalah dilarang sama sekali.',
          'Setiap pembayaran mesti disokong oleh dokumen sokongan yang lengkap dan disahkan.',
          'Ahli jawatankuasa penilaian mesti mengisytiharkan tiada konflik kepentingan.']],
        ['EP/SM/2024/003', 'Polisi Kehadiran & Waktu Bekerja Fleksibel', 'Sumber Manusia', '3.0', '2024-07-01', 'active', 120, 'all', 0, 1, .95,
         'Peraturan kehadiran, waktu bekerja berperingkat dan bekerja dari rumah.',
         ['Waktu bekerja fleksibel: masuk antara 7.30 pagi hingga 9.00 pagi dengan 9 jam di pejabat termasuk rehat.',
          'Kehadiran direkodkan melalui sistem kehadiran biometrik atau aplikasi mudah alih rasmi.',
          'Bekerja dari rumah tertakluk kepada kelulusan Ketua Jabatan dan maksimum dua hari seminggu.',
          'Lewat hadir melebihi tiga kali sebulan akan direkodkan dan dimaklumkan kepada Ketua Jabatan.']],
        ['EP/AM/2024/001', 'Garis Panduan Etika Berpakaian', 'Am & Pentadbiran', '1.0', '2024-05-01', 'active', 150, 'all', 0, 0, .92,
         'Garis panduan pakaian kemas dan sopan semasa waktu bekerja dan majlis rasmi.',
         ['Kakitangan hendaklah berpakaian kemas, bersih dan sopan sepanjang waktu bekerja.',
          'Pakaian batik digalakkan setiap hari Khamis.',
          'Kad pengenalan kakitangan mesti dipakai dan kelihatan sepanjang berada di premis.',
          'Pakaian keselamatan (PPE) wajib dipakai di kawasan tapak dan bengkel.']],
        ['EP/KEJ/2026/002', 'Prosedur Keselamatan & Kesihatan Pekerjaan', 'Am & Pentadbiran', '1.1', '2026-12-01', 'active', 5, ['KEJ'], 21, 1, .3,
         'Prosedur keselamatan di tapak kerja, pelaporan kemalangan dan penggunaan PPE.',
         ['Taklimat keselamatan wajib dihadiri sebelum memasuki tapak projek.',
          'Topi keselamatan, kasut keselamatan dan jaket pantulan wajib dipakai di tapak.',
          'Sebarang kemalangan atau nyaris kemalangan mesti dilaporkan dalam tempoh 24 jam.',
          'Kerja di tempat tinggi memerlukan permit kerja dan abah-abah keselamatan.']],
        ['EP/ICT/2026/009', 'Polisi Penggunaan Peranti Mudah Alih (BYOD)', 'Keselamatan ICT', '0.9', '2027-03-01', 'draft', 0, null, 0, 1, 0,
         'Draf polisi penggunaan peranti peribadi untuk mengakses sistem organisasi.',
         ['Peranti peribadi mesti didaftarkan dengan Jabatan Teknologi Maklumat sebelum digunakan.',
          'Peranti mesti mempunyai kunci skrin dan sistem operasi yang dikemas kini.',
          'Organisasi berhak memadam data organisasi dari peranti yang hilang.']],
        ['EP/SM/2023/005', 'Polisi Cuti Tahunan', 'Sumber Manusia', '2.0', '2023-01-01', 'archived', 400, 'all', 0, 1, 1,
         'Polisi cuti tahunan (telah digantikan).',
         ['Permohonan cuti tahunan dibuat sekurang-kurangnya tiga hari bekerja lebih awal.',
          'Baki cuti maksimum yang boleh dibawa ke hadapan ialah 15 hari.']],
    ];

    $notif = db()->prepare('INSERT INTO notifications (user_id, title, message, link, is_read, created_at) VALUES (?,?,?,?,?,?)');
    $logSt = db()->prepare('INSERT INTO activity_logs (user_id, action, module, description, ip_address, user_agent, created_at) VALUES (?,?,?,?,?,?,?)');
    $ackSt = db()->prepare('INSERT INTO acknowledgements (user_id, policy_id, policy_version, declaration, acknowledged_at, ip_address, user_agent, record_hash) VALUES (?,?,?,?,?,?,?,?)');
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
    $decl = config('declaration');
    $ackCount = 0;

    foreach ($policies as $P) {
        [$ref, $title, $cat, $ver, $eff, $status, $pubDays, $assign, $dueDays, $allowDl, $rate, $desc, $points] = $P;
        $prev = $P[13] ?? null;
        $pubTs = $now - $pubDays * $D - mt_rand(0, 6 * 3600);

        // Fail PDF untuk setiap versi
        $versions = [];
        if ($prev) $versions[] = [$prev[0], $now - $prev[1] * $D, date('Y-m-d', $now - ($prev[1] - 10) * $D)];
        $versions[] = [$ver, $pubTs, $eff];
        $files = [];
        foreach ($versions as [$v, $vts, $veff]) {
            $blocks = seed_blocks($title, $v, $points);
            $bin = pdf_policy($title, $ref, $v, date('d/m/Y', strtotime($veff)), $cat, $blocks);
            $stored = bin2hex(random_bytes(16)) . '.pdf';
            file_put_contents(BASE_PATH . '/storage/policies/' . $stored, $bin);
            $files[$v] = ['path' => 'policies/' . $stored, 'name' => str_replace('/', '-', $ref) . "_v{$v}.pdf", 'size' => strlen($bin), 'ts' => $vts, 'eff' => $veff];
        }
        $cur = $files[$ver];
        q('INSERT INTO policies (ref_no, title, description, category_id, version, effective_date, file_path, file_name, file_size, allow_download, status, published_at, created_by, updated_by, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
          [$ref, $title, $desc, $catId[$cat], $ver, $eff, $cur['path'], $cur['name'], $cur['size'], $allowDl, $status, $status === 'draft' ? null : $dt($pubTs), $adminId, $adminId, $dt($prev ? $now - $prev[1] * $D : $pubTs)]);
        $pid = last_id();
        foreach ($files as $v => $f) {
            q('INSERT INTO policy_versions (policy_id, version, effective_date, file_path, file_name, file_size, change_note, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
              [$pid, $v, $f['eff'], $f['path'], $f['name'], $f['size'], $v === $ver && $prev ? 'Kemas kini keperluan 2FA dan pelaporan insiden' : 'Versi awal', $adminId, $dt($f['ts'])]);
        }
        $logSt->execute([$adminId, 'CREATE_POLICY', 'policy', "Cipta polisi {$ref} v{$ver}", '127.0.0.1', $ua, $dt($pubTs - 3600)]);

        if (!$assign) continue;

        // Agihan
        $assignTs = $prev ? $now - $prev[1] * $D : $pubTs;
        $due = $dueDays ? date('Y-m-d', $now + $dueDays * $D) : null;
        if ($assign === 'all') {
            q('INSERT INTO policy_assignments (policy_id, target_type, department_id, due_date, assigned_by, assigned_at) VALUES (?,?,?,?,?,?)', [$pid, 'all', null, $due, $adminId, $dt($assignTs)]);
            $targets = $staffRows;
        } else {
            foreach ($assign as $dc) q('INSERT INTO policy_assignments (policy_id, target_type, department_id, due_date, assigned_by, assigned_at) VALUES (?,?,?,?,?,?)', [$pid, 'department', $deptId[$dc], $due, $adminId, $dt($assignTs)]);
            $targets = array_values(array_filter($staffRows, fn($s) => in_array($s['dept'], $assign, true)));
        }
        $logSt->execute([$adminId, 'ASSIGN_POLICY', 'policy', "Agih {$ref} kepada " . ($assign === 'all' ? 'semua staf' : 'jabatan ' . implode(', ', $assign)), '127.0.0.1', $ua, $dt($assignTs)]);

        // Pengakuan versi terdahulu (jika ada)
        $rounds = [];
        if ($prev) $rounds[] = [$prev[0], $now - $prev[1] * $D, $pubTs, $prev[2]];
        $rounds[] = [$ver, $pubTs, $now - 1800, $rate];
        foreach ($rounds as [$v, $from, $to, $r]) {
            foreach ($targets as $s) {
                $isCurrent = $v === $ver;
                $acked = mt_rand() / mt_getrandmax() < $r;
                if ($isCurrent && $status !== 'archived' && $pubDays <= 90) {
                    $notif->execute([$s['id'], "Polisi baharu: {$title}", "Polisi {$ref} versi {$v} telah diagihkan kepada anda. Sila baca dan buat pengakuan.", url('staff/policy', ['id' => $pid]), $acked ? 1 : 0, $dt($from)]);
                }
                if (!$acked) continue;
                $ts = $dt(min($to, $from + mt_rand(3600, max(7200, (int) (($to - $from) * .8)))));
                $ip = '10.10.' . mt_rand(1, 20) . '.' . mt_rand(2, 250);
                $ackSt->execute([$s['id'], $pid, $v, $decl, $ts, $ip, $ua, ack_hash($s['id'], $pid, $v, $ts)]);
                $logSt->execute([$s['id'], 'ACKNOWLEDGE', 'acknowledgement', "Pengakuan polisi {$ref} versi {$v}", $ip, $ua, $ts]);
                $ackCount++;
            }
        }

        if ($dueDays < 0) {
            foreach ($targets as $s) {
                if (!val('SELECT 1 FROM acknowledgements WHERE user_id=? AND policy_id=? AND policy_version=?', [$s['id'], $pid, $ver])) {
                    $notif->execute([$s['id'], "Peringatan: {$title}", "Tarikh akhir pengakuan polisi {$ref} telah tamat. Sila buat pengakuan dengan segera.", url('staff/policy', ['id' => $pid]), 0, $dt($now - 2 * $D)]);
                }
            }
        }
    }

    // Log masuk contoh
    foreach ($staffRows as $s) {
        $logSt->execute([$s['id'], 'LOGIN', 'auth', 'Log masuk berjaya', '10.10.' . mt_rand(1, 20) . '.' . mt_rand(2, 250), $ua, $dt($now - mt_rand(3600, 86400 * 10))]);
    }
    $notif->execute([$adminId, 'Selamat datang ke ePolisi', 'Sistem telah dipasang dengan data contoh. Sila tukar kata laluan lalai anda.', url('profile'), 0, $dt($now)]);
    $logSt->execute([$adminId, 'INSTALL', 'system', 'Pemasangan sistem dan data contoh', client_ip(), user_agent(), $dt($now)]);

    $log[] = 'Polisi (9) dengan dokumen PDF, agihan dan ' . $ackCount . ' rekod pengakuan dicipta.';
}

function seed_blocks(string $title, string $ver, array $points): array
{
    $b = [
        ['h', '1. Tujuan'],
        ['p', "Polisi ini bertujuan menetapkan prinsip, peraturan dan tanggungjawab berkaitan {$title} bagi memastikan semua warga organisasi memahami, menghayati dan mematuhi keperluan yang ditetapkan."],
        ['h', '2. Skop'],
        ['p', 'Polisi ini terpakai kepada semua kakitangan tetap, kontrak, sambilan dan pelatih industri, serta pihak ketiga yang diberi akses kepada aset, premis dan maklumat organisasi.'],
        ['h', '3. Definisi'],
        ['li', '"Organisasi" bermaksud jabatan, bahagian dan unit di bawah pentadbiran organisasi.'],
        ['li', '"Kakitangan" bermaksud semua individu yang berkhidmat dengan organisasi tanpa mengira taraf jawatan.'],
        ['li', '"Ketua Jabatan" bermaksud pegawai yang bertanggungjawab ke atas sesebuah jabatan atau bahagian.'],
        ['h', '4. Peruntukan Polisi'],
    ];
    foreach ($points as $i => $p) $b[] = ['li', '4.' . ($i + 1) . '  ' . $p];
    return array_merge($b, [
        ['h', '5. Tanggungjawab'],
        ['li', 'Ketua Jabatan memastikan semua kakitangan di bawah seliaan membaca dan mematuhi polisi ini.'],
        ['li', 'Kakitangan membaca, memahami dan mematuhi semua peruntukan polisi ini.'],
        ['li', 'Pentadbir ePolisi memantau status pengakuan dan menyediakan laporan pematuhan berkala.'],
        ['h', '6. Pematuhan dan Tindakan'],
        ['p', 'Ketidakpatuhan terhadap polisi ini boleh menyebabkan tindakan tatatertib diambil mengikut peraturan yang berkuat kuasa, tanpa menjejaskan sebarang tindakan undang-undang lain yang berkaitan.'],
        ['h', '7. Pengakuan Kakitangan'],
        ['p', 'Setiap kakitangan dikehendaki membaca dokumen ini sepenuhnya dan membuat pengakuan secara dalam talian melalui sistem ePolisi. Pengakuan direkodkan bersama tarikh, masa dan versi dokumen sebagai bukti pematuhan.'],
        ['h', '8. Semakan Polisi'],
        ['p', "Polisi ini akan disemak sekurang-kurangnya sekali setiap dua tahun atau apabila terdapat perubahan keperluan. Versi {$ver} menggantikan semua versi terdahulu."],
    ]);
}

/* ======================== CLI ======================== */
if ($isCli) {
    if (is_file($lock) && !in_array('--force', $argv ?? [], true)) {
        fwrite(STDERR, "Sistem sudah dipasang. Gunakan --force untuk pasang semula (SEMUA DATA AKAN DIPADAM).\n");
        exit(1);
    }
    try {
        foreach (run_install() as $l) echo "✓ $l\n";
        file_put_contents($lock, date('c'));
        echo "Selesai. Super Admin: admin@epolisi.local / Admin@123  |  Admin terhad: A0002 / Admin@123  |  staf: S10234 / Staf@1234\n";
    } catch (Throwable $t) {
        fwrite(STDERR, 'Ralat: ' . $t->getMessage() . "\n");
        exit(1);
    }
    exit;
}

/* ======================== Pelayar ======================== */
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$state = 'form';
$log = [];
$error = '';
if (is_file($lock)) $state = 'locked';
elseif (!$local) $state = 'remote';
elseif (is_post()) {
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        $error = 'Token borang tidak sah. Sila cuba lagi.';
    } else {
        try {
            $log = run_install();
            file_put_contents($lock, date('c'));
            $state = 'done';
        } catch (Throwable $t) {
            $error = $t->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pemasangan · ePolisi</title>
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="assets/css/app.css">
<link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body class="auth-body">
<div class="install-card">
  <div class="d-flex align-items-center gap-3 mb-4"><span class="logo-lg"><img src="assets/img/logo.png" alt="Logo ePolisi"></span><div><h1 class="h4 mb-0 text-navy">Pemasangan ePolisi</h1><small class="text-muted">Pangkalan data, jadual dan data contoh</small></div></div>
  <?php if ($state === 'locked'): ?>
    <div class="alert alert-info"><i class="fa-solid fa-lock me-2"></i>Sistem sudah dipasang. Pemasang dikunci untuk keselamatan.</div>
    <p class="small text-muted">Untuk pasang semula (semua data akan dipadam), padam fail <code>storage/installed.lock</code> dahulu.</p>
    <a class="btn btn-navy" href="index.php">Pergi ke log masuk</a>
  <?php elseif ($state === 'remote'): ?>
    <div class="alert alert-danger">Pemasangan hanya dibenarkan dari komputer pelayan (localhost).</div>
  <?php elseif ($state === 'done'): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check me-2"></i>Pemasangan berjaya.</div>
    <ul class="small"><?php foreach ($log as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
    <div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Peranan</th><th>Log masuk</th><th>Kata laluan</th></tr></thead><tbody>
      <tr><td>Super Admin</td><td><code>admin@epolisi.local</code> atau <code>A0001</code></td><td><code>Admin@123</code></td></tr>
      <tr><td>Admin (akses terhad)</td><td><code>A0002</code></td><td><code>Admin@123</code></td></tr>
      <tr><td>Staf</td><td><code>S10234</code> (Aisyah) · <code>S10511</code> (Daniel) dll.</td><td><code>Staf@1234</code></td></tr>
    </tbody></table></div>
    <p class="small text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i>Tukar kata laluan lalai sebelum digunakan secara sebenar.</p>
    <a class="btn btn-navy" href="index.php">Pergi ke log masuk</a>
  <?php else: ?>
    <?php if ($error): ?><div class="alert alert-danger"><b>Pemasangan gagal:</b> <?= e($error) ?><br><small>Pastikan MySQL berjalan (Laragon → Start All) dan tetapan dalam <code>config/config.php</code> betul.</small></div><?php endif; ?>
    <p>Pemasang akan:</p>
    <ul class="small">
      <li>Mencipta pangkalan data <code><?= e(config('db.name')) ?></code> pada <code><?= e(config('db.host')) ?>:<?= e(config('db.port')) ?></code></li>
      <li>Mencipta 9 jadual, 1 VIEW dan TRIGGER perlindungan rekod audit</li>
      <li>Memasukkan data contoh: 6 jabatan, 27 pengguna, 9 polisi dengan dokumen PDF dan rekod pengakuan</li>
    </ul>
    <div class="alert alert-warning small mb-3"><i class="fa-solid fa-triangle-exclamation me-1"></i>Jika jadual ePolisi sudah wujud, ia akan digantikan.</div>
    <form method="post"><?= csrf_field() ?><button class="btn btn-navy btn-lg w-100" data-loading="Sedang memasang…"><i class="fa-solid fa-download me-2"></i>Pasang sekarang</button></form>
  <?php endif; ?>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
