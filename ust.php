<?php
if (!isset($sayfaBasligi) || !function_exists("e")) {
    header("Location: yonetim.php");
    exit;
}

function cikisFormu(): string
{
    return '<form method="post" action="cikis.php">'
        . '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">'
        . '<button type="submit">Çıkış yap</button>'
        . '</form>';
}

const KEKIK_IMZA = '<svg viewBox="0 0 155 54" role="img" aria-label="Kekik"><path fill="currentColor" d="M12 48Q18 47 20 41L32 6C6 -4 -5 19 9 19Q17 19 19 12C19 24 -4 24 1 11Q6 -1 32 4L47 3Q41 4 39 10L27 42Q25 47 32 48ZM31 27L53 9Q60 3 52 3H70Q63 4 56 10L36 26C48 37 51 58 68 46C54 63 42 46 31 27Z"/><text x="47" y="44" font-size="58" letter-spacing="-3" fill="currentColor">ekik</text></svg>';

function yanMenu(string $aktif): string
{
    $baglantilar = [
        "yonetim" => ["yonetim.php", "Ürünler"],
        "masalar" => ["masalar.php", "Masalar ve QR kodlar"],
    ];
    $html = '<aside class="yan-menu">'
        . '<svg class="dekor don" aria-hidden="true" viewBox="0 0 200 200" fill="none">'
        . '<circle cx="100" cy="100" r="96" stroke="#C9CFB8" stroke-dasharray="2 9" stroke-width="3" stroke-linecap="round"/>'
        . '<circle cx="100" cy="100" r="66" stroke="#D4A857" stroke-width="1"/></svg>'
        . '<div><a class="imza-logo" href="yonetim.php">' . KEKIK_IMZA . '<small>EGE BİSTRO</small></a>'
        . '<small class="panel-kullanici">İşletme paneli · ' . e($_SESSION["kullanici_adi"] ?? "") . '</small></div>'
        . '<nav aria-label="Panel menüsü">';
    foreach ($baglantilar as $anahtar => [$adres, $metin]) {
        $aktifMi = $anahtar === $aktif;
        $html .= '<a href="' . $adres . '"' . ($aktifMi ? ' class="aktif" aria-current="page"' : '') . '>' . e($metin) . '</a>';
    }
    $html .= '<a href="mutfak.php">Siparişler (mutfak)</a>'
        . '<a href="index.php?masa=1">Müşteri menüsünü gör</a>'
        . '<a href="parola.php">Parola değiştir</a>'
        . cikisFormu()
        . '</nav></aside>';
    return $html;
}

function halkaLogo(): string
{
    return '<span class="halka-logo">'
        . '<svg class="don-hizli" aria-hidden="true" viewBox="0 0 52 52" fill="none">'
        . '<circle cx="26" cy="26" r="24" stroke="#D4A857" stroke-width="2" stroke-dasharray="6 6" stroke-linecap="round"/></svg>'
        . '<span>K</span></span>';
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= e(csrfToken()) ?>">
    <title><?= e($sayfaBasligi) ?> — Kekik</title>
    <link rel="icon" href="bistro/dal.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/menu-stili.css">
    <script src="assets/ortak.js"></script>
</head>
<body data-korumali="evet">