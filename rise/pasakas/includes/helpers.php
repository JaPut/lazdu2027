<?php
// includes/helpers.php

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function nl2p(string $s): string {
    // Droša teksta renderēšana ar rindkopām
    $s = trim($s);
    if ($s === '') return '';
    $parts = preg_split("/\R{2,}/u", $s);
    $out = '';
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') continue;
        $out .= "<p>" . nl2br(h($p)) . "</p>";
    }
    return $out;
}

function first_sentences(string $text, int $n = 3): string {
    $text = trim(preg_replace("/\s+/u", " ", $text));
    if ($text === '') return '';
    // Sadala pa teikumiem (.?!), saglabājot pieturzīmi
    $sentences = preg_split('/(?<=[.!?…])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if (!$sentences) return mb_substr($text, 0, 220, 'UTF-8') . '…';
    $sel = array_slice($sentences, 0, max(1, $n));
    $out = implode(' ', $sel);
    // Ja pirmie teikumi sanāca pārāk gari, apgriež
    if (mb_strlen($out, 'UTF-8') > 420) {
        $out = mb_substr($out, 0, 420, 'UTF-8');
        $out = preg_replace('/\s+\S*$/u', '', $out);
        $out .= '…';
    }
    return $out;
}

function get_categories(PDO $pdo): array {
    $stmt = $pdo->query("SELECT DISTINCT category FROM table1 ORDER BY category ASC");
    $cats = [];
    foreach ($stmt->fetchAll() as $r) $cats[] = (string)$r['category'];
    return $cats;
}

function category_label(string $cat): string {
    // Skaistākas pogas, bet saglabā DB vērtības
    $map = [
        'Sat[R]aucošās' => 'SatRaucošās',
        'Nenopietnas'   => 'NeNopietnās',
        'Nesaprotamas'  => 'NeSaprotamās',
        'Pamācošās'     => 'Prātīgās',
    ];
    return $map[$cat] ?? $cat;
}

function category_emoji(string $cat): string {
    $map = [
        'Sat[R]aucošās' => '🌩️',
        'Nenopietnas'   => '🎈',
        'Nesaprotamas'  => '🌀',
        'Pamācošās'     => '🧠',
    ];
    return $map[$cat] ?? '✨';
}
