<?php
require_once __DIR__ . "/api/veri.php";

// QR kod her masa için index.php?masa=5 gibi bir adres açar.
$masa = filter_input(INPUT_GET, "masa", FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1, "max_range" => MASA_SAYISI],
]);
$masaGecerli = is_int($masa);
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $masaGecerli ? "Masa $masa — " : "" ?>Kekik QR Menü</title>

    <link rel="icon" href="bistro/dal.svg" type="image/svg+xml">
    <link rel="stylesheet" href="bistro/menu.css?v=5">
    <script src="assets/ortak.js"></script>
    <script>
        // Gece/gündüz tercihi (localStorage: "tema"). Sayfa çizilmeden önce uygulanır.
        document.documentElement.dataset.tema = depoOku("tema", "acik") === "koyu" ? "koyu" : "acik";
    </script>
</head>
<body class="<?= $masaGecerli ? 'giris' : '' ?>" data-masa="<?= $masaGecerli ? $masa : "" ?>">
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="heart" viewBox="0 0 24 24"><path d="M12 21C9 18 2 14 2 8a5.4 5.4 0 0 1 10-3 5.4 5.4 0 0 1 10 3c0 6-7 10-10 13Z"/></symbol>
</svg>
<?php if ($masaGecerli): ?>
<section data-sayfa="hosgeldin" class="karsilama">
    <div class="k-ust">
        <a class="k-logo" href="#/hosgeldin"><svg viewBox="0 0 155 54" role="img" aria-label="Kekik"><path fill="currentColor" d="M12 48Q18 47 20 41L32 6C6 -4 -5 19 9 19Q17 19 19 12C19 24 -4 24 1 11Q6 -1 32 4L47 3Q41 4 39 10L27 42Q25 47 32 48ZM31 27L53 9Q60 3 52 3H70Q63 4 56 10L36 26C48 37 51 58 68 46C54 63 42 46 31 27Z"/><text x="47" y="44" font-size="58" letter-spacing="-3" fill="currentColor">ekik</text></svg><small>EGE BİSTRO</small></a>
        <nav class="k-menu" aria-label="Hızlı geçiş">
            <a href="#/menu">Menü</a>
            <a href="#/favoriler">Favoriler</a>
            <a href="#/siparisler">Sipariş durumu</a>
            <a href="#/hesap">Hesap</a>
            <button id="temaDugmesiKarsilama" class="tema-dugme" type="button" aria-label="Gece moduna geç"><svg class="ay" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 1 1 9.8 3.5a6.8 6.8 0 0 0 10.7 10.7Z"/></svg><svg class="gunes" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/></svg></button>
            <a class="k-hap" href="#/menu">Sipariş ver</a>
        </nav>
    </div>

    <div class="k-ana">
        <div class="k-yazi">
            <p class="k-etiket">Masa <?= $masa ?> · QR menü</p>
            <h2>Menü masanda,<br>sipariş bir<br>dokunuşta.</h2>
            <p class="k-imza">masanıza hoş geldiniz</p>
            <p class="k-aciklama">QR kodu okut, sepetini doldur, garsonu beklemeden siparişini ver. Hazırlandığını ekrandan izle.</p>
            <div class="k-dugmeler">
                <a class="kesfet" href="#/menu">Menüyü aç <span>→</span></a>
                <a class="k-ince" href="#/siparisler">Sipariş takibi</a>
            </div>
        </div>

        <!-- Dönen halkalar, ortada zeytin dalı, dış çemberde tur atan görseller -->
        <div class="k-gorsel" aria-hidden="true">
            <svg class="k-tabak" viewBox="0 0 400 400" fill="none" stroke-linecap="round">
                <circle cx="200" cy="200" r="194" stroke="#711d2f" stroke-opacity=".22"/>
                <circle cx="200" cy="200" r="176" stroke="#711d2f" stroke-opacity=".35" stroke-width="1.5" stroke-dasharray="2 10"/>
                <circle cx="200" cy="200" r="150" stroke="#711d2f" stroke-opacity=".3" stroke-width="1.5"/>
                <circle cx="200" cy="200" r="104" stroke="#711d2f" stroke-opacity=".85" stroke-width="1.5"/>
                <circle cx="200" cy="44" r="7" fill="#711d2f"/>
                <circle cx="356" cy="200" r="5" fill="#C8603F"/>
                <circle cx="76" cy="290" r="6" fill="#8A9A5B"/>
            </svg>
            <img class="k-zeytin" src="bistro/zeytin-dali.png" alt="" width="598" height="498">
            <div class="k-yorunge-kutu">
                <div class="k-yorunge">
                    <span class="k-oge o1"><img src="bistro/uzum-salkimi.png" alt=""></span>
                    <span class="k-oge o2"><img src="bistro/sarap.png" alt=""></span>
                    <span class="k-oge o3"><img src="bistro/uzum-kase.png" alt=""></span>
                </div>
            </div>
            <svg class="k-rozet" viewBox="0 0 120 120">
                <defs><path id="rozetYolu" d="M60 60 m-44 0 a44 44 0 1 1 88 0 a44 44 0 1 1 -88 0"/></defs>
                <circle cx="60" cy="60" r="58" fill="#711d2f"/>
                <text fill="#fff9ef" style="font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; letter-spacing: 3px"><textPath href="#rozetYolu">OKUT · SEÇ · SİPARİŞ VER · </textPath></text>
                <rect x="44" y="44" width="32" height="32" rx="4" fill="none" stroke="#fff9ef" stroke-width="3"/>
                <rect x="52" y="52" width="16" height="16" fill="#fff9ef"/>
            </svg>
        </div>
    </div>
</section>
<?php endif; ?>
<header>
    <?php if ($masaGecerli): ?>
    <a class="masa" href="#/siparisler" aria-label="Masa <?= $masa ?>, sipariş takibi">
        <svg viewBox="0 0 32 24" aria-hidden="true"><path d="M1 4l2 11h5l1 7m-6-7-2 7M31 4l-2 11h-5l-1 7m6-7 2 7M16 10v12"/><ellipse cx="16" cy="8" rx="10" ry="2"/></svg>
        Masa <?= $masa ?>
    </a>
    <?php endif; ?>
    <h1><a href="#/hosgeldin"><svg viewBox="0 0 155 54" role="img" aria-label="Kekik"><path fill="currentColor" d="M12 48Q18 47 20 41L32 6C6 -4 -5 19 9 19Q17 19 19 12C19 24 -4 24 1 11Q6 -1 32 4L47 3Q41 4 39 10L27 42Q25 47 32 48ZM31 27L53 9Q60 3 52 3H70Q63 4 56 10L36 26C48 37 51 58 68 46C54 63 42 46 31 27Z"/><text x="47" y="44" font-size="58" letter-spacing="-3" fill="currentColor">ekik</text></svg><small>EGE BİSTRO</small></a></h1>
    <?php if ($masaGecerli): ?>
    <div class="sag-araclar">
        <button id="temaDugmesi" class="tema-dugme" type="button" aria-label="Gece moduna geç"><svg class="ay" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 1 1 9.8 3.5a6.8 6.8 0 0 0 10.7 10.7Z"/></svg><svg class="gunes" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/></svg></button>
        <a id="favoriler" href="#/favoriler" aria-label="Favorilerim"><svg aria-hidden="true"><use href="#heart"/></svg></a>
    </div>
    <?php endif; ?>
</header>
<?php if (!$masaGecerli): ?>
<main class="bos"><h2>Masa numarası bulunamadı</h2>
<p>Lütfen masanızdaki QR kodu tekrar okutun.</p><a href="index.php?masa=1">Masa 1 menüsünü aç</a></main>
<?php else: ?>
<main tabindex="-1">
    <section data-sayfa="menu" hidden>
    <section id="ayinFavorileri" aria-label="Öne çıkanlar"></section>
    <nav id="sekmeler" aria-label="Kategoriler"></nav>
    <div id="urunListesi" aria-live="polite">Menü yükleniyor…</div>
    </section>
    <section data-sayfa="favoriler" hidden>
        <h2 class="grup-baslik">Favorilerim</h2>
        <div class="grup-kalemler" id="favoriListe"></div>
        <a class="geri" href="#/menu">← Menüye dön</a>
    </section>
    <section data-sayfa="urun" id="detay" hidden></section>
    <section data-sayfa="sepet" id="sepet" class="dar" hidden>
        <h2 id="sepetBasligi">Sepetim</h2>
        <div id="sepetIcerik"></div>
        <label class="not-alani" id="notAlani"><span>Sipariş notu <small>(isteğe bağlı)</small></span>
            <textarea id="siparisNotu" maxlength="200" rows="2" placeholder="Örn. soğansız, az acılı"></textarea>
            <small id="notSayac" class="not-sayac">0 / 200</small>
        </label>
        <div class="toplam"><span>Toplam</span><span id="sepetToplam"></span></div>
        <button id="siparisDugmesi" class="dugme">Siparişi gönder</button>
        <p id="sepetHata" role="alert"></p>
        <a class="geri" href="#/menu">← Menüye dön</a>
    </section>
    <section data-sayfa="siparisler" class="dar" id="durum" hidden>
        <h2>Sipariş takibi</h2>
        <p id="durumMetni"></p>
        <ol id="adimlar"></ol>
        <ul id="durumKalemler"></ul>
        <a class="geri" href="#/hesap">Hesabı görüntüle →</a>
        <button class="garson-dugme" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 17h12M7 17a5 5 0 0 1 10 0M12 10V8M4 20h16M18 4l2-2M6 4 4 2M12 4V2"/></svg><span>Garson çağır</span></button>
    </section>
    <section data-sayfa="hesap" class="dar" id="hesap" hidden>
                <div class="hesap-ust">
                    <div>
                        <p class="ust-etiket">Masa <?= $masa ?> · Hesap</p>
                        <h3>Hesap iste</h3>
                        <p id="hesapMetni" class="durum-metni">Masanızın toplam tutarı yükleniyor…</p>
                    </div>
                    <div class="hesap-toplam">
                        <small>Masanın toplamı</small>
                        <strong id="hesapToplam">₺0,00</strong>
                    </div>
                </div>
                <ul id="hesapKalemler" class="durum-kalemler"></ul>
                <form id="hesapFormu" class="hesap-formu" novalidate>
                    <fieldset>
                        <legend>Ödeme yöntemi</legend>
                        <?php foreach (ODEME_YONTEMLERI as $odeme): ?>
                            <label class="secenek">
                                <input type="radio" name="yontem" value="<?= e($odeme) ?>">
                                <span><?= e($odeme) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                    <button id="hesapDugmesi" class="dugme altin" type="submit">Hesabı iste</button>
                </form>
                <p class="hesap-not">Ödemeyi masanızda yapabilirsiniz.</p>
                <button class="garson-dugme" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 17h12M7 17a5 5 0 0 1 10 0M12 10V8M4 20h16M18 4l2-2M6 4 4 2M12 4V2"/></svg><span>Garson çağır</span></button>

    </section>
</main>
<nav class="alt-menu" aria-label="Ana menü">
    <a href="#/menu"><svg viewBox="0 0 24 24"><path d="M12 6Q8 3 2 5v15q6-2 10 1 4-3 10-1V5q-6-2-10 1v15"/></svg>Menü</a>
    <a href="#/favoriler"><svg><use href="#heart"/></svg>Favoriler</a>
    <a href="#/sepet"><svg viewBox="0 0 24 24"><path d="M4 7h16l2 15H2ZM8 9V6a4 4 0 0 1 8 0v3"/></svg>Sepet<b id="mobilSepetSayi" hidden></b></a>
    <a href="#/siparisler"><svg viewBox="0 0 24 24"><path d="M2 18h20M4 18a8 8 0 0 1 16 0M12 10V7M10 7h4M3 21h18"/></svg>Siparişler</a>
    <a href="#/hesap"><svg viewBox="0 0 24 24"><path d="M5 22V2l3 2 4-2 4 2 3-2v20l-3-2-4 2-4-2ZM9 9h6m-6 4h6m-6 4h3"/></svg>Hesap</a>
</nav>
<?php endif; ?>
<footer><a href="#/hosgeldin">Kekik · Ege Bistro</a></footer>
<p id="mesaj" role="status"></p>
<?php if ($masaGecerli): ?>
<script>const DURUMLAR = <?= json_encode(DURUMLAR, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="bistro/menu.js?v=5"></script>
<?php endif; ?>
</body>
</html>
