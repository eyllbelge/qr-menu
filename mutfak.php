<?php
require_once __DIR__ . "/api/veri.php";
sayfaOturumGerekli();

$sayfaBasligi = "Mutfak ekranı";
require __DIR__ . "/ust.php";
?>
<div class="mutfak-sayfa">
    <header class="mutfak-ust">
        <a class="mutfak-logo" href="mutfak.php">
            <?= halkaLogo() ?>
            <span>
                <h1>Mutfak ekranı</h1>
                <small id="sonGuncelleme">Siparişler JSON'dan okunur · 5 saniyede bir yenilenir</small>
            </span>
        </a>
        <div id="sayilar" class="sayilar" aria-live="polite"></div>
        <div class="mutfak-arac">
            <label class="onay">
                <input id="servisGoster" type="checkbox">
                Servis edilenleri göster
            </label>
            <?php if (yoneticiMi()): ?>
                <a href="yonetim.php">Ürünler</a>
                <a href="masalar.php">QR kodlar</a>
            <?php endif; ?>
            <a href="parola.php">Parola</a>
            <?= cikisFormu() ?>
        </div>
    </header>

    <?php if (isset($_GET["yetki"]) && !yoneticiMi()): ?>
        <p class="yetki-uyari" role="alert">Bu sayfa için yönetici yetkisi gerekiyor. Mutfak hesabıyla yalnızca mutfak ekranını kullanabilirsiniz.</p>
    <?php endif; ?>

    <section id="cagrilar" class="hesap-serit cagri-serit" aria-live="polite"></section>

    <section id="hesapIstekleri" class="hesap-serit" aria-live="polite"></section>

    <div id="sutunlar" class="mutfak-sutunlar"></div>
</div>

<p id="mesaj" class="mesaj" role="status" aria-live="polite"></p>

<script>
    const DURUMLAR = <?= json_encode(DURUMLAR, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="assets/mutfak.js"></script>
</body>
</html>
