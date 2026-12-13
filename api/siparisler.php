<?php
require_once __DIR__ . "/veri.php";

try {
    $yontem = $_SERVER["REQUEST_METHOD"];

    if ($yontem === "GET") {
        $id = $_GET["id"] ?? null;

        if ($id !== null) {
            if (!is_string($id) || $id === "") {
                yanit(["mesaj" => "Sipariş kimliği geçersiz."], 422);
            }
            foreach (siparisleriOku() as $siparis) {
                if ($siparis["id"] === $id) {
                    yanit($siparis);
                }
            }
            yanit(["mesaj" => "Sipariş bulunamadı."], 404);
        }

        if (!girisYapildiMi()) {
            yanit(["mesaj" => "Önce giriş yapmalısınız."], 401);
        }
        yanit(siparisleriOku());
    }

    if ($yontem === "POST") {
        $girdi = girdiyiOku();

        $masa = $girdi["masa"] ?? null;
        if (!is_int($masa) || $masa < 1 || $masa > MASA_SAYISI) {
            yanit(["mesaj" => "Masa numarası 1 ile " . MASA_SAYISI . " arasında olmalıdır."], 422);
        }

        $not = $girdi["not"] ?? "";
        if (!is_string($not)) {
            yanit(["mesaj" => "Sipariş notu metin olmalıdır."], 422);
        }
        $not = trim($not);
        if (mb_strlen($not) > 200) {
            yanit(["mesaj" => "Sipariş notu en fazla 200 karakter olabilir."], 422);
        }

        $kalemler = $girdi["kalemler"] ?? null;
        if (!is_array($kalemler) || count($kalemler) === 0) {
            yanit(["mesaj" => "Sepetiniz boş. Sipariş için en az bir ürün ekleyin."], 422);
        }
        if (count($kalemler) > 30) {
            yanit(["mesaj" => "Bir siparişte en fazla 30 farklı ürün olabilir."], 422);
        }

        $urunlerById = [];
        foreach (urunleriOku() as $urun) {
            $urunlerById[$urun["id"]] = $urun;
        }

        $adetler = [];
        foreach ($kalemler as $kalem) {
            $urunId = $kalem["urunId"] ?? null;
            $adet = $kalem["adet"] ?? null;
            if (!is_string($urunId) || !is_int($adet) || $adet < 1 || $adet > 20) {
                yanit(["mesaj" => "Her ürünün adedi 1 ile 20 arasında olmalıdır."], 422);
            }
            if (!isset($urunlerById[$urunId])) {
                yanit(["mesaj" => "Sepetteki bir ürün artık menüde yok. Sepetinizi kontrol edin."], 422);
            }
            if (!$urunlerById[$urunId]["satista"]) {
                yanit(["mesaj" => $urunlerById[$urunId]["ad"] . " şu an tükendi. Sepetten çıkarın."], 422);
            }
            $adetler[$urunId] = ($adetler[$urunId] ?? 0) + $adet;
        }

        $satirlar = [];
        $toplam = 0;
        foreach ($adetler as $urunId => $adet) {
            $urun = $urunlerById[$urunId];
            $satirlar[] = [
                "urunId" => $urunId,
                "ad" => $urun["ad"],
                "adet" => $adet,
                "fiyat" => $urun["fiyat"],
            ];
            $toplam += $urun["fiyat"] * $adet;
        }

        $yeni = [
            "id" => yeniId(),
            "masa" => $masa,
            "kalemler" => $satirlar,
            "toplam" => round($toplam, 2),
            "not" => $not,
            "durum" => DURUMLAR[0],
            "tarih" => date("c"),
            "hesap" => "Yok",          // Yok → İstendi → Ödendi (api/hesap.php)
            "odemeYontemi" => null,
        ];
        $siparisler = siparisleriOku();
        $siparisler[] = $yeni;
        siparisleriKaydet($siparisler);
        yanit(["mesaj" => "Siparişiniz mutfağa iletildi.", "siparis" => $yeni], 201);
    }

    if ($yontem !== "PATCH") {
        yanit(["mesaj" => "Bu istek yöntemi desteklenmiyor."], 405);
    }

    apiOturumGerekli();
    $girdi = girdiyiOku();
    $id = $girdi["id"] ?? null;
    if (!is_string($id) || $id === "") {
        yanit(["mesaj" => "Sipariş kimliği eksik."], 422);
    }

    $durum = $girdi["durum"] ?? null;
    if (!in_array($durum, DURUMLAR, true)) {
        yanit(["mesaj" => "Durum şunlardan biri olmalıdır: " . implode(", ", DURUMLAR) . "."], 422);
    }
    $siparisler = siparisleriOku();
    foreach ($siparisler as $i => $siparis) {
        if ($siparis["id"] === $id) {
            $eski = array_search($siparis["durum"], DURUMLAR, true);
            $yeni = array_search($durum, DURUMLAR, true);
            if ($yeni <= $eski) {
                yanit(["mesaj" => "Sipariş zaten '" . $siparis["durum"] . "' durumunda; geri alınamaz."], 422);
            }
            $siparisler[$i]["durum"] = $durum;
            siparisleriKaydet($siparisler);
            yanit(["mesaj" => "Masa " . $siparis["masa"] . " siparişi: $durum."]);
        }
    }
    yanit(["mesaj" => "Sipariş bulunamadı."], 404);
} catch (Throwable $e) {
    error_log($e->getMessage());
    yanit(["mesaj" => "İşlem tamamlanamadı. Veri dosyasını kontrol edin."], 500);
}
