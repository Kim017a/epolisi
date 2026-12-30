<?php
/* ------------------------------------------------------------------
 *  Pelbagai bahasa (i18n): Bahasa Melayu (asal) & English
 *
 *  Teks sumber ditulis dalam Bahasa Melayu dan digunakan sebagai kunci:
 *      t('Senarai staf')                      → "Staff list" (jika bahasa = en)
 *      t('{n} staf dimaklumkan', ['n' => 5])  → "5 staff notified"
 *  Kamus English: app/lang/en/*.php (setiap fail memulangkan ['teks BM' => 'English']).
 *  Kunci yang tiada dalam kamus dipaparkan dalam Bahasa Melayu (fallback).
 * ------------------------------------------------------------------ */

const LOCALES = ['ms' => 'Bahasa Melayu', 'en' => 'English'];
const LOCALE_SHORT = ['ms' => 'BM', 'en' => 'EN'];

/** Bahasa semasa: sesi → kuki → lalai. */
function lang(): string
{
    $l = $_SESSION['lang'] ?? $_COOKIE['epolisi_lang'] ?? config('default_locale', 'ms');
    return is_string($l) && isset(LOCALES[$l]) ? $l : 'ms';
}

/** Tetapkan bahasa (sesi + kuki 1 tahun). */
function set_lang(string $l): void
{
    if (!isset(LOCALES[$l])) return;
    $_SESSION['lang'] = $l;
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie('epolisi_lang', $l, [
            'expires'  => time() + 365 * 86400,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
    }
}

/** Kamus bagi bahasa bukan asal (dimuat sekali setiap permintaan). */
function lang_dict(string $l): array
{
    static $cache = [];
    if (!isset($cache[$l])) {
        $cache[$l] = [];
        foreach (glob(BASE_PATH . "/app/lang/{$l}/*.php") ?: [] as $f) {
            $part = require $f;
            if (is_array($part)) $cache[$l] = $part + $cache[$l];
        }
    }
    return $cache[$l];
}

/** Terjemah teks (hasil TIDAK di-escape — guna te() dalam HTML). */
function t(string $s, array $vars = []): string
{
    $l = lang();
    if ($l !== 'ms') {
        $d = lang_dict($l);
        if (isset($d[$s])) {
            $s = $d[$s];
        } elseif (config('i18n_log_missing')) {
            @file_put_contents(BASE_PATH . '/storage/i18n_missing.log', $s . "\n", FILE_APPEND | LOCK_EX);
        }
    }
    if ($vars) {
        $rep = [];
        foreach ($vars as $k => $v) $rep['{' . $k . '}'] = (string) $v;
        $s = strtr($s, $rep);
    }
    return $s;
}

/** Terjemah + escape untuk output HTML. */
function te(string $s, array $vars = []): string
{
    return e(t($s, $vars));
}

/**
 * Terjemah dengan konteks — untuk perkataan BM yang sama tetapi berbeza dalam English
 * (cth. menu "Jabatan" → "Departments", tajuk lajur "Jabatan" → "Department").
 * Kunci kamus: "konteks|teks"; jika tiada, guna terjemahan biasa.
 */
function tx(string $ctx, string $s, array $vars = []): string
{
    $l = lang();
    $d = $l !== 'ms' ? lang_dict($l) : [];
    if (!isset($d["{$ctx}|{$s}"])) return t($s, $vars);
    $out = $d["{$ctx}|{$s}"];
    foreach ($vars as $k => $v) $out = str_replace('{' . $k . '}', (string) $v, $out);
    return $out;
}

/**
 * Notifikasi disimpan dalam DB dalam Bahasa Melayu. Semasa dipaparkan, teks dipadankan
 * dengan templat di bawah, nilai dinamik (tajuk, no. rujukan, versi, tarikh) diekstrak,
 * dan templat diterjemah — jadi notifikasi lama juga dipaparkan dalam bahasa pengguna.
 * Tambah templat di sini jika memanggil notify() dengan ayat baharu.
 */
const NOTIFICATION_TEMPLATES = [
    // Tajuk
    'Permintaan reset kata laluan',
    'Pengakuan direkodkan',
    'Selamat datang ke ePolisi',
    'Versi baharu: {title}',
    'Polisi baharu: {title}',
    'Peringatan: {title}',
    // Mesej
    '{name} ({no}) meminta kata laluan ditetapkan semula. Sahkan identiti sebelum menjana kata laluan sementara.',
    'Polisi {ref} versi {ver} telah dikemas kini. Sila baca dan buat pengakuan semula.',
    'Polisi {ref} versi {ver} telah diterbitkan. Sila baca dan buat pengakuan.',
    'Polisi {ref} versi {ver} telah diagihkan kepada anda (tarikh akhir {due}). Sila baca dan buat pengakuan.',
    'Polisi {ref} versi {ver} telah diagihkan kepada anda. Sila baca dan buat pengakuan.',
    'Anda belum membuat pengakuan untuk polisi {ref} (tarikh akhir {due}). Sila baca dan buat pengakuan dengan segera.',
    'Anda belum membuat pengakuan untuk polisi {ref}. Sila baca dan buat pengakuan dengan segera.',
    'Tarikh akhir pengakuan polisi {ref} telah tamat. Sila buat pengakuan dengan segera.',
    'Pengakuan anda untuk {title} (v{ver}) telah direkodkan pada {time}.',
    'Sistem telah dipasang dengan data contoh. Sila tukar kata laluan lalai anda.',
    'Borang perlu diisi: {form}',
    'Borang diterima: {name}',
    'Borang ditolak: {form}',
    'Borang diluluskan: {form}',
    'Borang disokong: {form}',
    'Sila isi borang "{title}" dalam sistem sebelum {due}.',
    'Sila isi borang "{title}" dalam sistem.',
    '{name} ({no}) telah mengisi borang {form} ({ref}) dan menunggu "{step}".',
    '{name} ({no}) telah mengisi borang {form} ({ref}).',
    'Borang {ref} ditolak pada peringkat "{step}". Catatan: {remarks}',
    'Borang {ref} telah diluluskan sepenuhnya.',
    'Borang {ref} telah melepasi peringkat "{step}" dan kini menunggu "{next}".',
];

/** Terjemah teks notifikasi tersimpan (tajuk / mesej). Teks tanpa templat dipulangkan asal. */
function tn(?string $s): string
{
    $s = (string) $s;
    if (lang() === 'ms' || $s === '') return $s;
    static $rx = null;
    if ($rx === null) {
        $rx = [];
        foreach (NOTIFICATION_TEMPLATES as $tpl) {
            $re = preg_replace_callback('/\\\\\{(\w+)\\\\\}/', fn($m) => '(?<' . $m[1] . '>.+?)', preg_quote($tpl, '/'));
            $rx[$tpl] = '/^' . $re . '$/su';
        }
    }
    foreach ($rx as $tpl => $re) {
        if (preg_match($re, $s, $m)) {
            $v = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            foreach (['form', 'title', 'step', 'next'] as $k) if (isset($v[$k])) $v[$k] = tc($v[$k]);
            return t($tpl, $v);
        }
    }
    return $s;
}

/**
 * Kandungan dari pangkalan data (templat borang: nama, tajuk, label, pilihan, syarat, peringkat).
 * Dicari dahulu sebagai "c|teks", kemudian "teks". Teks berbilang baris diterjemah baris demi baris
 * (penomboran / bullet dikekalkan). Teks yang tiada dalam kamus (cth. telah diubah admin) dipaparkan asal.
 */
function tc(?string $s): string
{
    $s = (string) $s;
    if ($s === '' || lang() === 'ms') return $s;
    if (preg_match('/\R/', $s)) return implode("\n", array_map('tc', preg_split('/\R/', $s)));
    if (!preg_match('/^(\s*(?:(?:\d+[.)]|\([a-z]\)|[-•*])\s*)?)(.*?)(\s*)$/su', $s, $m) || $m[2] === '') return $s;
    $d = lang_dict(lang());
    $core = $m[2];
    if (isset($d["c|{$core}"])) $out = $d["c|{$core}"];
    elseif (isset($d[$core])) $out = $d[$core];
    elseif (preg_match('/^cth[:.]+\s*(.*)$/su', $core, $x)) $out = 'e.g. ' . tc($x[1]);
    else return $s;
    return $m[1] . $out . $m[3];
}

/** Escape + tc() untuk HTML. */
function tce(?string $s): string
{
    return e(tc($s));
}

/**
 * Penerangan log aktiviti disimpan dalam BM. Semasa dipaparkan dipadankan dengan templat di bawah
 * (sama seperti notifikasi) dan diterjemah. Tambah templat di sini jika memanggil log_activity()
 * dengan ayat baharu. Templat yang lebih khusus mesti diletakkan dahulu.
 */
const LOG_TEMPLATES = [
    'Cubaan log masuk semasa akaun dikunci ({login})',
    'Log masuk berjaya',
    'Akaun dikunci {min} minit selepas {max} percubaan gagal',
    'Log masuk gagal untuk: {login}',
    'Permintaan reset kata laluan',
    'Log keluar',
    'Cubaan akses fail polisi #{id} tanpa agihan',
    'Cubaan muat turun polisi {ref} yang tidak dibenarkan',
    'Muat turun {ref}',
    'Kemas kini profil',
    'Kata laluan semasa salah',
    'Kata laluan ditukar',
    'Cubaan akses fail borang #{id}',
    'Hantar borang {form} kepada {to} (tarikh akhir {due})',
    'Hantar borang {form} kepada {to}',
    'Hantar borang {ref} ({form})',
    'Lihat borang {ref} ({no})',
    'Tolak borang {ref} ({no}) pada peringkat "{step}"',
    'Lulus borang {ref} ({no}) - peringkat akhir "{step}"',
    'Sokong borang {ref} ({no}) pada peringkat "{step}"',
    'Cubaan cetak borang #{id}',
    'Cetak borang {ref} ({no})',
    'Kemas kini templat borang {form} ({fields})',
    'Cipta templat borang {form} ({ref}) daripada {src}',
    'Cipta templat borang {form} ({ref})',
    'Padam templat borang {form} ({ref})',
    'Batal borang {form} untuk {no}',
    'Padam borang: {list}',
    'Cipta polisi {ref} v{ver}',
    'Agih {ref} kepada {who} (tarikh akhir {due})',
    'Agih {ref} kepada {who}',
    'Versi baharu {ref}: v{old} → v{new}',
    'Kemas kini maklumat polisi {ref} (status: {status})',
    'Padam polisi {ref} ({title}); {n} rekod pengakuan disimpan',
    'Padam polisi {ref} ({title})',
    'Buka kunci polisi {ref}',
    'Kunci polisi {ref}',
    'Buang agihan {ref} daripada {who}',
    'Kemas kini kategori {name}',
    'Cipta kategori {name}',
    'Padam kategori {name}',
    'Hantar {n} peringatan pengakuan',
    'Eksport rekod pengakuan ({n} baris)',
    'Eksport laporan jabatan',
    'Eksport laporan polisi',
    'Jana laporan cetak / PDF',
    'Buka polisi {ref} v{ver}',
    'Pengakuan polisi {ref} versi {ver} ({ack})',
    'Admin cuba mengurus akaun {role} {no}',
    'Admin cuba mengubah akaun {role} {no}',
    'Kemas kini akaun {no} ({changes})',
    'Kemas kini akaun {no}',
    'Cipta akaun {no} ({role})',
    'Akses modul {no}: {mods}',
    '{no} → {status} (padam pukal: ada rekod pengakuan)',
    'Tetapan semula kata laluan {no} (akaun turut dibuka kunci)',
    'Kemas kini jabatan {code}',
    'Cipta jabatan {code}',
    'Padam jabatan {code}',
    'Padam akaun {no} ({name})',
    'Sesi tamat kerana tidak aktif',
    'Token CSRF tidak sah pada laluan: {route}',
    // Format lama (rekod daripada versi sistem terdahulu)
    'Pengakuan polisi {ref} versi {ver}',
    'Lihat borang {form} {no}',
    'Cetak borang {form} {no}',
    'Batal borang {form} {no}',
    'Cubaan akses fail borang {form} #{id}',
    'Hantar borang {form} dalam talian{rest}',
    'Hantar borang {form} dalam talian',
    'Kemas kini kandungan borang {form} ({fields})',
    'Admin tiada kebenaran modul \'{mod}\' (laluan \'{route}\')',
    'Cubaan akses laluan \'{route}\' tanpa kebenaran',
    '{no} → {status} (padam pukal: ada rekod audit)',
    'Pemasangan sistem dan data contoh',
    'Tukar semua nama pengguna sedia ada kepada huruf besar ({n} akaun)',
    'rekod ujian padam pukal',
    'Pembetulan: {no} dikembalikan kepada Admin ({mods}). Peranan Super Admin terpilih akibat pepijat borang kosong; sistem kini hanya membenarkan seorang Super Admin.',
    'Jana kod QR log masuk untuk {no}',
    'Batal kod QR log masuk {no}',
    'Kod QR {no} dibatalkan kerana peranan bukan lagi Intern',
    'PIN QR salah',
    'Log masuk melalui kod QR',
    'PIN log masuk QR ditukar',
    'Imbasan kod QR yang tidak sah atau telah dibatalkan',
];

/** Terjemah penerangan log aktiviti tersimpan. Teks tanpa templat dipulangkan asal. */
function tl(?string $s): string
{
    $s = (string) $s;
    if (lang() === 'ms' || $s === '') return $s;
    static $rx = null;
    if ($rx === null) {
        $rx = [];
        foreach (LOG_TEMPLATES as $tpl) {
            $re = preg_replace_callback('/\\\\\{(\w+)\\\\\}/', fn($m) => '(?<' . $m[1] . '>.+?)', preg_quote($tpl, '/'));
            $rx[$tpl] = '/^' . $re . '$/su';
        }
    }
    foreach ($rx as $tpl => $re) {
        if (!preg_match($re, $s, $m)) continue;
        $v = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
        foreach (['form', 'step'] as $k) if (isset($v[$k])) $v[$k] = tc($v[$k]);
        if (isset($v['who'])) {
            $v['who'] = implode(' + ', array_map(function ($p) {
                if ($p === 'semua staf') return t('semua staf');
                if ($p === 'pelajar intern') return t('pelajar intern');
                if ($p === 'tiada') return t('tiada');
                if (str_starts_with($p, 'jabatan ')) return t('jabatan {names}', ['names' => substr($p, 8)]);
                return $p;
            }, explode(' + ', $v['who'])));
        }
        return t($tpl, $v);
    }
    return $s;
}
