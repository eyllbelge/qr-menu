<?php
require_once __DIR__ . "/api/veri.php";
sayfaYoneticiGerekli(); 

$sayfaBasligi = "Ürün yönetimi";
require __DIR__ . "/ust.php";
?>
<div class="panel-sayfa">
    <?= yanMenu("yonetim") ?>

    <main class="panel-icerik">
        <div class="panel-ust">
            <div>
                <h1>Ürünler</h1>
                <p id="ozet" class="ozet">Ürünler yükleniyor…</p>
            </div>
            <a href="#urunFormu" class="dugme kiremit" id="yeniUrunDugmesi">+ Yeni ürün</a>
        </div>

        <div class="yonetim-duzen">
            <form id="urunFormu" class="beyaz-kart" novalidate>
                <h2 id="formBasligi">Yeni ürün</h2>
                <input type="hidden" name="id">
                <div class="form-izgara">
                    <label class="tam">Ürün adı
                        <input name="ad" maxlength="60" required>
                    </label>
                    <label>Kategori
                        <select name="kategori" required>
                            <option value="">Seçin</option>
                            <?php foreach (KATEGORILER as $kategori): ?>
                                <option value="<?= e($kategori) ?>"><?= e($kategori) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Fiyat (TL)
                        <input name="fiyat" type="number" min="0" max="100000" step="0.01" inputmode="decimal" required>
                    </label>
                    <label class="tam">Açıklama
                        <textarea name="aciklama" maxlength="200"></textarea>
                    </label>
                    <label class="onay tam">
                        <input name="satista" type="checkbox" checked>
                        Satışta
                    </label>
                    <div class="form-dugmeler tam">
                        <button id="kaydetDugmesi" class="dugme kiremit" type="submit">Ürünü ekle</button>
                        <button id="vazgecDugmesi" class="dugme cerceve" type="button" hidden>Vazgeç</button>
                    </div>
                </div>
            </form>

            <section class="beyaz-kart" aria-labelledby="listeBasligi">
                <h2 id="listeBasligi">Menüdeki ürünler</h2>
                <div class="filtre">
                    <label>Kategori filtresi
                        <select id="kategoriFiltresi">
                            <option value="Tümü">Tümü</option>
                            <?php foreach (KATEGORILER as $kategori): ?>
                                <option value="<?= e($kategori) ?>"><?= e($kategori) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Sıralama
                        <select id="siralama">
                            <option value="ekleme">Eklenme sırası</option>
                            <option value="ad">Ada göre (A–Z)</option>
                            <option value="fiyat-artan">Fiyat (artan)</option>
                            <option value="fiyat-azalan">Fiyat (azalan)</option>
                        </select>
                    </label>
                    <span id="sayac" class="sayac"></span>
                </div>
                <div id="liste" class="tablo-kutu"></div>
            </section>
        </div>
    </main>
</div>

<p id="mesaj" class="mesaj" role="status" aria-live="polite"></p>

<script>
    const KATEGORILER = <?= json_encode(KATEGORILER, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="assets/yonetim.js"></script>
</body>
</html>
