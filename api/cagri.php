<?php
require_once __DIR__ . "/veri.php";

function masaDogrula($masa): int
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
            foreach (cagrilariOku() as $cagri) {
                if ($cagri["masa"] === $masa) {
                    yanit(["acik" => true, "tarih" => $cagri["tarih"]]);
                }
            }
            yanit(["acik" => false]);
        }
        if (!girisYapildiMi()) {
            yanit(["mesaj" => "Önce giriş yapmalısınız."], 401);
        }
        yanit(cagrilariOku());
    }

    if ($yontem === "POST") {
        $girdi = girdiyiOku();
        $masa = masaDogrula($girdi["masa"] ?? null);
        $cagrilar = cagrilariOku();
        foreach ($cagrilar as $cagri) {
            if ($cagri["masa"] === $masa) {
                yanit(["mesaj" => "Garson zaten çağrıldı, birazdan masanızda."], 200);
            }
        }
        $cagrilar[] = ["id" => yeniId(), "masa" => $masa, "tarih" => date("c")];
        cagrilariKaydet($cagrilar);
        yanit(["mesaj" => "Garson çağrıldı, birazdan masanızda."], 201);
    }

    if ($yontem === "DELETE") {
        apiOturumGerekli();
        $girdi = girdiyiOku();
        $id = $girdi["id"] ?? null;
        if (!is_string($id) || $id === "") {
            yanit(["mesaj" => "Çağrı kimliği eksik."], 422);
        }
        $cagrilar = cagrilariOku();
        foreach ($cagrilar as $i => $cagri) {
            if ($cagri["id"] === $id) {
                unset($cagrilar[$i]);
                cagrilariKaydet($cagrilar);
                yanit(["mesaj" => "Masa " . $cagri["masa"] . " çağrısı kapatıldı."]);
            }
        }
        yanit(["mesaj" => "Çağrı bulunamadı."], 404);
    }

    yanit(["mesaj" => "Bu istek yöntemi desteklenmiyor."], 405);
} catch (Throwable $e) {
    error_log($e->getMessage());
    yanit(["mesaj" => "İşlem tamamlanamadı. Veri dosyasını kontrol edin."], 500);
}
