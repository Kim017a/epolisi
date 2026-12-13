<?php
/**
 * Jalankan migrasi pangkalan data yang belum dijalankan (CLI sahaja).
 *   php database/migrate.php
 * Rekod migrasi disimpan dalam storage/migrations.json.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI sahaja.'); }
require dirname(__DIR__) . '/app/core/bootstrap.php';

$doneFile = BASE_PATH . '/storage/migrations.json';
$done = is_file($doneFile) ? (json_decode((string) file_get_contents($doneFile), true) ?: []) : [];
$files = glob(__DIR__ . '/migrations/*.sql') ?: [];
sort($files);
$ran = 0;
foreach ($files as $f) {
    $name = basename($f);
    if (in_array($name, $done, true)) continue;
    $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($f));
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $stmt) {
        if (trim($stmt) !== '') db()->exec($stmt);
    }
    $done[] = $name;
    file_put_contents($doneFile, json_encode($done, JSON_PRETTY_PRINT));
    echo "✓ {$name}\n";
    $ran++;
}
echo $ran ? "Selesai: {$ran} migrasi dijalankan.\n" : "Tiada migrasi baharu.\n";
