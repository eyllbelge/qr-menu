<?php
//parola degistirme
require_once __DIR__ . "/api/veri.php";
sayfaOturumGerekli();

$hata = "";
$basari = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf"] ?? "";
    $mevcut = $_POST["mevcut"] ?? "";
    $yeni = $_POST["yeni"] ?? "";
    $tekrar = $_POST["tekrar"] ?? "";

    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        $hata = "İstek doğrulanamadı. Sayfayı yenileyip tekrar deneyin.";
    } elseif (!is_string($mevcut) || !is_string($yeni) || !is_string($tekrar) || $mevcut === "" || $yeni === "" || $tekrar === "") {
        $hata = "Bütün alanları doldurun.";
    } elseif (mb_strlen($yeni) < 8) {
        $hata = "Yeni parola en az 8 karakter olmalıdır.";
    } elseif ($yeni !== $tekrar) {
        $hata = "Yeni parola ile tekrarı aynı değil.";
    } elseif ($yeni === $mevcut) {
        $hata = "Yeni parola mevcut paroladan farklı olmalıdır.";
    } else {
        try {
            $kullanicilar = kullanicilariOku();
            $bulundu = false;
            foreach ($kullanicilar as $i => $kullanici) {
                if ($kullanici["id"] === $_SESSION["kullanici_id"]) {
                    $bulundu = true;
                    if (!password_verify($mevcut, $kullanici["parola_hash"])) {
                        $hata = "Mevcut parola hatalı.";
                    } else {
                        $kullanicilar[$i]["parola_hash"] = password_hash($yeni, PASSWORD_DEFAULT);
                        kullanicilariKaydet($kullanicilar);
                        session_regenerate_id(true);
                        $basari = "Parolanız değiştirildi.";
                    }
                    break;
                }
            }
            if (!$bulundu) {
                $hata = "Kullanıcı bulunamadı.";
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $hata = "Parola kaydedilemedi. Daha sonra tekrar deneyin.";
        }
    }
}

$sayfaBasligi = "Parola değiştir";
require __DIR__ . "/ust.php";
$geriAdres = yoneticiMi() ? "yonetim.php" : "mutfak.php";
?>
<div class="giris-sayfa">
    <form class="giris-kart" method="post" action="parola.php" novalidate>
        <div>
            <span class="imza-logo"><?= KEKIK_IMZA ?><small>EGE BİSTRO</small></span>
            <p class="ust-etiket"><?= e($_SESSION["kullanici_adi"] ?? "") ?> · <?= yoneticiMi() ? "Yönetici" : "Mutfak" ?></p>
            <h1>Parola değiştir</h1>
        </div>

        <?php if ($hata !== ""): ?>
            <p class="form-hata" role="alert"><?= e($hata) ?></p>
        <?php elseif ($basari !== ""): ?>
            <p class="form-bilgi" role="status"><?= e($basari) ?></p>
        <?php endif; ?>

        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Mevcut parola
            <input name="mevcut" type="password" autocomplete="current-password" required>
        </label>
        <label>Yeni parola (en az 8 karakter)
            <input name="yeni" type="password" autocomplete="new-password" minlength="8" required>
        </label>
        <label>Yeni parola (tekrar)
            <input name="tekrar" type="password" autocomplete="new-password" minlength="8" required>
        </label>
        <button class="dugme kiremit" type="submit">Parolayı değiştir</button>
        <a href="<?= $geriAdres ?>" style="font-size: 14px">← Geri dön</a>
    </form>
</div>
</body>
</html>
