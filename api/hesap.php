<?php
require_once __DIR__ . "/veri.php";

function hesapDurumu(array $siparis): string
{
    return $siparis["hesap"] ?? "Yok";
}

function masaHesabi(array $siparisler, int $masa): array
{
    $kalemler = [];
    $toplam = 0;
    $durum = "Yok";
    $yontem = null;

    foreach ($siparisler as $siparis) {
        if ($siparis["masa"] !== $masa || hesapDurumu($siparis) === "Ödendi") {
            continue;
        }
        // Aynı ürün birden fazla siparişte varsa adetleri birleştirilir.
        foreach ($siparis["kalemler"] as $kalem) {
            if (isset($kalemler[$kalem["urunId"]])) {
                $kalemler[$kalem["urunId"]]["adet"] += $kalem["adet"];
            } else {
                $kalemler[$kalem["urunId"]] = $kalem;
            }
        }
        $toplam += $siparis["toplam"];
        if (hesapDurumu($siparis) === "İstendi") {
            $durum = "İstendi";
            $yontem = $siparis["odemeYontemi"] ?? null;
        }
    }

    return [
        "masa" => $masa,
        "kalemler" => array_values($kalemler),
        "toplam" => round($toplam, 2),
        "durum" => $durum,
        "odemeYontemi" => $yontem,
    ];
}

function masaKontrol($masa): int
{
    if (!is_int($masa) || $masa < 1 || $masa > MASA_SAYISI) {
        yanit(["mesaj" => "Masa numarası 1 ile " . MASA_SAYISI . " arasında olmalıdır."], 422);
    }
    return $masa;
}

try {
    $yontem = $_SERVER["REQUEST_METHOD"];

    if ($yontem === "GET") {
        if (isset($_GET["masa"])) {
            $masa = filter_input(INPUT_GET, "masa", FILTER_VALIDATE_INT, [
                "options" => ["min_range" => 1, "max_range" => MASA_SAYISI],
            ]);
            if (!is_int($masa)) {
                yanit(["mesaj" => "Masa numarası geçersiz."], 422);
            }
            yanit(masaHesabi(siparisleriOku(), $masa));
        }

        if (!girisYapildiMi()) {
            yanit(["mesaj" => "Önce giriş yapmalısınız."], 401);
        }
        $siparisler = siparisleriOku();
        $istekler = [];
        foreach ($siparisler as $siparis) {
            if (hesapDurumu($siparis) === "İstendi" && !isset($istekler[$siparis["masa"]])) {
                $istekler[$siparis["masa"]] = masaHesabi($siparisler, $siparis["masa"]);
            }
        }
        ksort($istekler);
        yanit(array_values($istekler));
    }

    if ($yontem === "POST") {
        $girdi = girdiyiOku();
        $masa = masaKontrol($girdi["masa"] ?? null);
        $odemeYontemi = $girdi["yontem"] ?? null;
        if (!in_array($odemeYontemi, ODEME_YONTEMLERI, true)) {
            yanit(["mesaj" => "Ödeme yöntemi seçin: " . implode(" veya ", ODEME_YONTEMLERI) . "."], 422);
        }

        $siparisler = siparisleriOku();
        $degisti = 0;
        foreach ($siparisler as $i => $siparis) {
            if ($siparis["masa"] === $masa && hesapDurumu($siparis) !== "Ödendi") {
                $siparisler[$i]["hesap"] = "İstendi";
                $siparisler[$i]["odemeYontemi"] = $odemeYontemi;
                $degisti++;
            }
        }
        if ($degisti === 0) {
            yanit(["mesaj" => "Bu masada ödenmemiş sipariş yok."], 422);
        }
        siparisleriKaydet($siparisler);
        yanit([
            "mesaj" => "Hesabınız istendi. Personel masanıza geliyor.",
            "hesap" => masaHesabi($siparisler, $masa),
        ]);
    }

    if ($yontem === "PATCH") {
        apiOturumGerekli();
        $girdi = girdiyiOku();
        $masa = masaKontrol($girdi["masa"] ?? null);

        $siparisler = siparisleriOku();
        $degisti = 0;
        foreach ($siparisler as $i => $siparis) {
            if ($siparis["masa"] === $masa && hesapDurumu($siparis) === "İstendi") {
                $siparisler[$i]["hesap"] = "Ödendi";
                $degisti++;
            }
        }
        if ($degisti === 0) {
            yanit(["mesaj" => "Masa $masa için bekleyen hesap isteği bulunamadı."], 404);
        }
        siparisleriKaydet($siparisler);
        yanit(["mesaj" => "Masa $masa ödendi olarak işaretlendi."]);
    }

    yanit(["mesaj" => "Bu istek yöntemi desteklenmiyor."], 405);
} catch (Throwable $e) {
    error_log($e->getMessage());
    yanit(["mesaj" => "İşlem tamamlanamadı. Veri dosyasını kontrol edin."], 500);
}
