<?php
require_once __DIR__ . "/api/veri.php";
sayfaYoneticiGerekli(); 


$sunucu = $_SERVER["HTTP_HOST"] ?? "localhost";
$klasor = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"])), "/");

if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $sunucu, $eslesme)) {
    $agIp = gethostbyname(gethostname());
    if (filter_var($agIp, FILTER_VALIDATE_IP) && strpos($agIp, "127.") !== 0) {
        $sunucu = $agIp . ($eslesme[2] ?? "");
    }
}
$onerilenAdres = "http://" . $sunucu . $klasor . "/index.php";

$sayfaBasligi = "Masalar ve QR kodlar";
require __DIR__ . "/ust.php";
?>
<div class="panel-sayfa">
    <?= yanMenu("masalar") ?>

    <main class="panel-icerik">
        <div class="panel-ust">
            <div>
                <h1>Masalar ve QR kodlar</h1>
                <p class="ozet"><?= MASA_SAYISI ?> masa · her kod o masanın menüsünü açar</p>
            </div>
            <button id="yazdirDugmesi" class="dugme kiremit" type="button">QR kodları yazdır</button>
        </div>

        <form id="adresFormu" class="beyaz-kart adres-formu" novalidate>
            <label>Menü adresi
                <input id="adres" type="url" required data-onerilen="<?= e($onerilenAdres) ?>" value="<?= e($onerilenAdres) ?>">
            </label>
            <button class="dugme" type="submit">Kodları güncelle</button>
            <button id="varsayilanDugmesi" class="dugme cerceve" type="button">Önerilen adres</button>
            <p class="sayac tam">
                Telefonla okutmak için adres <strong>localhost</strong> değil, bilgisayarın ağ adresi
                (ör. http://192.168.1.20/qr-menu/index.php) olmalı ve telefon aynı Wi-Fi'ye bağlı olmalıdır.
                Girdiğiniz adres bu tarayıcıda hatırlanır.
            </p>
        </form>

        <div id="qrIzgara" class="qr-izgara"></div>
    </main>
</div>

<p id="mesaj" class="mesaj" role="status" aria-live="polite"></p>

<script>
    const MASA_SAYISI = <?= MASA_SAYISI ?>;
</script>
<script src="assets/qrcode.js"></script>
<script src="assets/masalar.js"></script>
</body>
</html>
