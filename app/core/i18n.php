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
            return t($tpl, array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
        }
    }
    return $s;
}
