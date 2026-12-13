<?php
require_once __DIR__ . "/veri.php";

try {
    if ($_SERVER["REQUEST_METHOD"] !== "GET") {
        yanit(["mesaj" => "Bu istek yöntemi desteklenmiyor."], 405);
    }

    $buAy = date("Y-m"); // Örnek: 2026-12

    $adetler = [];
    foreach (siparisleriOku() as $siparis) {
        if (substr($siparis["tarih"], 0, 7) !== $buAy) {
            continue;
        }
        foreach ($siparis["kalemler"] as $kalem) {
            $adetler[$kalem["urunId"]] = ($adetler[$kalem["urunId"]] ?? 0) + $kalem["adet"];
        }
    }

    $populer = [];
    foreach (urunleriOku() as $urun) {
        if (isset($adetler[$urun["id"]]) && $urun["satista"]) {
            $populer[] = [
                "urunId" => $urun["id"],
                "ad" => $urun["ad"],
                "fiyat" => $urun["fiyat"],
                "adet" => $adetler[$urun["id"]],
            ];
        }
    }

    usort($populer, function ($a, $b) {
        return $b["adet"] <=> $a["adet"] ?: strcmp($a["ad"], $b["ad"]);
    });

    yanit(array_slice($populer, 0, 3));
} catch (Throwable $e) {
    error_log($e->getMessage());
    yanit(["mesaj" => "Ayın favorileri hesaplanamadı."], 500);
}
