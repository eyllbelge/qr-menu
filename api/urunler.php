<?php
require_once __DIR__ . "/veri.php";

function urunAlanlariniKontrolEt(array $girdi, bool $tamami): array
{
    $alanlar = [];
    $hatalar = [];

    if ($tamami || array_key_exists("ad", $girdi)) {
        $ad = $girdi["ad"] ?? null;
        if (!is_string($ad) || trim($ad) === "") {
            $hatalar[] = "Ürün adı boş bırakılamaz.";
        } elseif (mb_strlen(trim($ad)) > 60) {
            $hatalar[] = "Ürün adı en fazla 60 karakter olabilir.";
        } else {
            $alanlar["ad"] = trim($ad);
        }
    }

    if ($tamami || array_key_exists("kategori", $girdi)) {
        $kategori = $girdi["kategori"] ?? null;
        if (!in_array($kategori, KATEGORILER, true)) {
            $hatalar[] = "Kategori listeden seçilmelidir.";
        } else {
            $alanlar["kategori"] = $kategori;
        }
    }

    if ($tamami || array_key_exists("fiyat", $girdi)) {
        $fiyat = $girdi["fiyat"] ?? null;
        if (is_string($fiyat)) {
            $fiyat = str_replace(",", ".", trim($fiyat));
        }
        if ($fiyat === "" || $fiyat === null || !is_numeric($fiyat)) {
            $hatalar[] = "Fiyat sayı olmalıdır.";
        } elseif ((float) $fiyat < 0) {
            $hatalar[] = "Fiyat negatif olamaz.";
        } elseif ((float) $fiyat > 100000) {
            $hatalar[] = "Fiyat 100.000 TL'den büyük olamaz.";
        } else {
            $alanlar["fiyat"] = round((float) $fiyat, 2);
        }
    }

    if ($tamami || array_key_exists("aciklama", $girdi)) {
        $aciklama = $girdi["aciklama"] ?? "";
        if (!is_string($aciklama)) {
            $hatalar[] = "Açıklama metin olmalıdır.";
        } elseif (mb_strlen(trim($aciklama)) > 200) {
            $hatalar[] = "Açıklama en fazla 200 karakter olabilir.";
        } else {
            $alanlar["aciklama"] = trim($aciklama);
        }
    }

    if ($tamami || array_key_exists("satista", $girdi)) {
        $satista = $girdi["satista"] ?? true;
        if (!is_bool($satista)) {
            $hatalar[] = "Satış durumu evet/hayır olmalıdır.";
        } else {
            $alanlar["satista"] = $satista;
        }
    }

    return [$alanlar, $hatalar];
}

try {
    $yontem = $_SERVER["REQUEST_METHOD"];

    if ($yontem === "GET") {
        yanit(urunleriOku());
    }

    if (!in_array($yontem, ["POST", "PATCH", "DELETE"], true)) {
        yanit(["mesaj" => "Bu istek yöntemi desteklenmiyor."], 405);
    }

    apiYoneticiGerekli(); // Mutfak personeli ürünleri değiştiremez.
    $girdi = girdiyiOku();

    if ($yontem === "POST") {
        [$alanlar, $hatalar] = urunAlanlariniKontrolEt($girdi, true);
        if ($hatalar) {
            yanit(["mesaj" => implode(" ", $hatalar)], 422);
        }
        $urunler = urunleriOku();
        $yeni = ["id" => yeniId()] + $alanlar;
        $urunler[] = $yeni;
        urunleriKaydet($urunler);
        yanit(["mesaj" => "Ürün eklendi.", "urun" => $yeni], 201);
    }

    $id = $girdi["id"] ?? null;
    if (!is_string($id) || $id === "") {
        yanit(["mesaj" => "Ürün kimliği eksik."], 422);
    }

    if ($yontem === "PATCH") {
        [$alanlar, $hatalar] = urunAlanlariniKontrolEt($girdi, false);
        if ($hatalar) {
            yanit(["mesaj" => implode(" ", $hatalar)], 422);
        }
        if (!$alanlar) {
            yanit(["mesaj" => "Güncellenecek alan gönderilmedi."], 422);
        }
        $urunler = urunleriOku();
        foreach ($urunler as $i => $urun) {
            if ($urun["id"] === $id) {
                $urunler[$i] = array_merge($urun, $alanlar);
                urunleriKaydet($urunler);
                yanit(["mesaj" => "Ürün güncellendi.", "urun" => $urunler[$i]]);
            }
        }
        yanit(["mesaj" => "Ürün bulunamadı."], 404);
    }

    if ($yontem === "DELETE") {
        $urunler = urunleriOku();
        foreach ($urunler as $i => $urun) {
            if ($urun["id"] === $id) {
                unset($urunler[$i]);
                urunleriKaydet($urunler);
                yanit(["mesaj" => "Ürün silindi."]);
            }
        }
        yanit(["mesaj" => "Ürün bulunamadı."], 404);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    yanit(["mesaj" => "İşlem tamamlanamadı. Veri dosyasını kontrol edin."], 500);
}
