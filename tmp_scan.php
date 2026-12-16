<?php
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('C:/xampp/htdocs/ARENASPORTS_WEB/resources/views'));
$bad = [];
foreach ($rii as $f) {
    if ($f->isDir()) continue;
    if (!str_ends_with($f->getFilename(), '.blade.php')) continue;
    $s = file_get_contents($f->getPathname());
    $issues = [];
    if (strpos($s, "\xEF\xBF\xBD") !== false) $issues[] = 'U+FFFD';
    if (strpos($s, "A,A") !== false) $issues[] = 'A,A';
    if (strpos($s, "ðŸ") !== false) $issues[] = 'mojibake-emoji';
    if (strpos($s, "Ã") !== false) $issues[] = 'mojibake-Atilde';
    if (strpos($s, "Â") !== false) $issues[] = 'mojibake-Acirc';
    // bullet used as separator in text (not in CSS content) - flag for review
    if (mb_strpos($s, "•") !== false) $issues[] = 'bullet';
    if ($issues) $bad[] = str_replace('C:/xampp/htdocs/ARENASPORTS_WEB/', '', str_replace('\\','/',$f->getPathname())) . ' => ' . implode(',', $issues);
}
echo implode("\n", $bad);
