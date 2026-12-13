<?php
require_once __DIR__ . "/api/veri.php";

if (girisYapildiMi()) {
    header("Location: " . (yoneticiMi() ? "yonetim.php" : "mutfak.php"));
    exit;
}

$hata = "";
$girilenAd = "";
$bilgi = isset($_GET["cikis"]) ? "Çıkış yapıldı." : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ad = $_POST["kullanici_adi"] ?? null;
    $parola = $_POST["parola"] ?? null;

    if (!is_string($ad) || !is_string($parola) || trim($ad) === "" || $parola === "") {
        $hata = "Kullanıcı adı ve parola boş bırakılamaz.";
    } else {
        $ad = trim($ad);
        $girilenAd = $ad;

        try {
            $kullanicilar = kullanicilariOku();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $kullanicilar = null;
            $hata = "Kullanıcı bilgileri okunamadı. Daha sonra tekrar deneyin.";
        }

        if ($kullanicilar !== null) {
            $kullanici = null;
            foreach ($kullanicilar as $kayit) {
                if ($kayit["kullanici_adi"] === $ad) {
                    $kullanici = $kayit;
                    break;
                }
            }

            $dogru = $kullanici !== null && password_verify($parola, $kullanici["parola_hash"]);

            if ($dogru) {
                session_regenerate_id(true);
                $_SESSION["kullanici_id"] = $kullanici["id"];
                $_SESSION["kullanici_adi"] = $kullanici["kullanici_adi"];
                $_SESSION["rol"] = $kullanici["rol"] ?? "yonetici";
                header("Location: " . ($_SESSION["rol"] === "yonetici" ? "yonetim.php" : "mutfak.php"), true, 303);
                exit;
            }
            $hata = "Kullanıcı adı veya parola hatalı.";
        }
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giriş — Kekik</title>
    <link rel="icon" href="bistro/dal.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/menu-stili.css">
    <script src="assets/ortak.js"></script>
</head>
<body>
<div class="giris-sayfa">
    <svg class="dekor don" aria-hidden="true" viewBox="0 0 400 400" fill="none" stroke-linecap="round">
        <circle cx="200" cy="200" r="194" stroke="#2E2923"/>
        <circle cx="200" cy="200" r="176" stroke="#4A433A" stroke-width="1.5" stroke-dasharray="2 10"/>
        <circle cx="200" cy="200" r="150" stroke="#4A433A" stroke-width="1.5"/>
        <circle cx="200" cy="200" r="104" stroke="#D4A857" stroke-width="1.5"/>
        <circle cx="200" cy="44" r="7" fill="#D4A857"/>
        <circle cx="76" cy="290" r="6" fill="#8A9A5B"/>
    </svg>
    <svg class="dekor-2 ters-don" aria-hidden="true" viewBox="0 0 200 200" fill="none">
        <circle cx="100" cy="100" r="96" stroke="#9A4029" stroke-dasharray="1 7" stroke-width="3" stroke-linecap="round"/>
        <circle cx="100" cy="100" r="60" stroke="#9A4029"/>
    </svg>

    <form class="giris-kart" method="post" action="giris.php" novalidate>
        <div>
            <span class="imza-logo"><svg viewBox="0 0 155 54" role="img" aria-label="Kekik"><path fill="currentColor" d="M12 48Q18 47 20 41L32 6C6 -4 -5 19 9 19Q17 19 19 12C19 24 -4 24 1 11Q6 -1 32 4L47 3Q41 4 39 10L27 42Q25 47 32 48ZM31 27L53 9Q60 3 52 3H70Q63 4 56 10L36 26C48 37 51 58 68 46C54 63 42 46 31 27Z"/><text x="47" y="44" font-size="58" letter-spacing="-3" fill="currentColor">ekik</text></svg><small>EGE BİSTRO</small></span>
            <p class="ust-etiket">Personel girişi</p>
            <h1>Giriş yap</h1>
        </div>

        <?php if ($hata !== ""): ?>
            <p class="form-hata" role="alert"><?= e($hata) ?></p>
        <?php elseif ($bilgi !== ""): ?>
            <p class="form-bilgi" role="status"><?= e($bilgi) ?></p>
        <?php endif; ?>

        <label>Kullanıcı adı
            <input name="kullanici_adi" autocomplete="username" required value="<?= e($girilenAd) ?>">
        </label>
        <label>Parola
            <input name="parola" type="password" autocomplete="current-password" required>
        </label>
        <button class="dugme kiremit" type="submit">Giriş yap</button>
        <a href="index.php?masa=1" style="font-size: 14px; color: var(--kiremit)">Müşteri menüsüne dön</a>
    </form>
</div>
</body>
</html>
