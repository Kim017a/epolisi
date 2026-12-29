<?php
/**
 * Penjana PDF ringkas (tanpa pustaka luar) untuk dokumen polisi contoh.
 * Menghasilkan PDF 1.4 sah dengan fon Helvetica standard.
 */
function pdf_esc(string $s): string
{
    $s = iconv('UTF-8', 'Windows-1252//TRANSLIT', $s) ?: $s;
    return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ''], $s);
}

/**
 * @param array $blocks senarai ['h'|'p'|'li', teks]
 */
function pdf_policy(string $title, string $ref, string $version, string $effective, string $category, array $blocks): string
{
    // Susun baris mengikut halaman
    $lines = [];
    foreach ($blocks as [$type, $text]) {
        if ($type === 'h') {
            $lines[] = ['gap', ''];
            $lines[] = ['h', $text];
        } elseif ($type === 'li') {
            $w = explode("\n", wordwrap($text, 92));
            foreach ($w as $i => $l) $lines[] = ['li', ($i === 0 ? '- ' : '  ') . $l];
        } else {
            foreach (explode("\n", wordwrap($text, 96)) as $l) $lines[] = ['p', $l];
            $lines[] = ['gap', ''];
        }
    }
    $perPage = 46;
    $pages = array_chunk($lines, $perPage);
    $n = count($pages);

    $objects = [];
    $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
    $id = 5;
    $kids = [];
    foreach ($pages as $pi => $pl) {
        $s = "0.043 0.145 0.271 rg 0 792 595 50 re f\n";
        $s .= "BT 1 1 1 rg /F2 13 Tf 40 812 Td (e-Polisi MBAS) Tj ET\n";
        $s .= "BT 0.75 0.82 0.9 rg /F1 9 Tf 100 812 Td (" . pdf_esc('Dokumen Polisi Rasmi  |  ' . $ref . '  |  Versi ' . $version) . ") Tj ET\n";
        $y = 760;
        if ($pi === 0) {
            $s .= "BT 0.043 0.145 0.271 rg /F2 18 Tf 40 $y Td (" . pdf_esc($title) . ") Tj ET\n";
            $y -= 22;
            $s .= "BT 0.4 0.45 0.5 rg /F1 10 Tf 40 $y Td (" . pdf_esc("No. Rujukan: $ref     Kategori: $category     Versi: $version     Berkuat kuasa: $effective") . ") Tj ET\n";
            $y -= 12;
            $s .= "0.55 0.66 0.77 RG 1 w 40 $y m 555 $y l S\n";
            $y -= 22;
        }
        foreach ($pl as [$type, $text]) {
            if ($type === 'gap') { $y -= 6; continue; }
            if ($type === 'h') {
                $s .= "BT 0.075 0.192 0.361 rg /F2 12 Tf 40 $y Td (" . pdf_esc($text) . ") Tj ET\n";
                $y -= 18;
            } else {
                $x = $type === 'li' ? 52 : 40;
                $s .= "BT 0.17 0.18 0.21 rg /F1 10.5 Tf $x $y Td (" . pdf_esc($text) . ") Tj ET\n";
                $y -= 14.5;
            }
        }
        $s .= "0.86 0.89 0.93 RG 0.8 w 40 50 m 555 50 l S\n";
        $s .= "BT 0.45 0.5 0.55 rg /F1 8.5 Tf 40 36 Td (" . pdf_esc('Dokumen terkawal. Salinan bercetak tidak dikawal.') . ") Tj ET\n";
        $s .= "BT 0.45 0.5 0.55 rg /F1 8.5 Tf 490 36 Td (" . pdf_esc('Halaman ' . ($pi + 1) . ' / ' . $n) . ") Tj ET\n";

        $pageId = $id++;
        $contId = $id++;
        $kids[] = "$pageId 0 R";
        $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $contId 0 R >>";
        $objects[$contId] = '<< /Length ' . strlen($s) . " >>\nstream\n" . $s . "\nendstream";
    }
    $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count $n >>";
    $infoId = $id;
    $objects[$infoId] = '<< /Title (' . pdf_esc($title) . ') /Producer (e-Polisi MBAS) /Creator (e-Polisi MBAS) >>';
    ksort($objects);

    $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $off = [];
    foreach ($objects as $k => $o) {
        $off[$k] = strlen($out);
        $out .= "$k 0 obj\n$o\nendobj\n";
    }
    $xref = strlen($out);
    $size = $infoId + 1;
    $out .= "xref\n0 $size\n0000000000 65535 f \n";
    for ($k = 1; $k < $size; $k++) $out .= sprintf("%010d 00000 n \n", $off[$k]);
    $out .= "trailer\n<< /Size $size /Root 1 0 R /Info $infoId 0 R >>\nstartxref\n$xref\n%%EOF\n";
    return $out;
}
