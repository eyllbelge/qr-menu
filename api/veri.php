<?php
// Ortak fonksiyonlar: JSON okuma/yazma, API yanıtı, oturum ve CSRF kontrolü.

date_default_timezone_set("Europe/Istanbul");

const VERI_KLASORU = __DIR__ . "/../data";
const KATEGORILER = ["Başlangıç", "Ana yemek", "Tatlı", "İçecek"];
const DURUMLAR = ["Alındı", "Hazırlanıyor", "Hazır", "Servis edildi"];
const MASA_SAYISI = 20;
const ODEME_YONTEMLERI = ["Nakit", "Kredi kartı"];

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function jsonOku(string $dosyaAdi): array
{
    $yol = VERI_KLASORU . "/" . $dosyaAdi;
    if (!file_exists($yol)) {
        return [];
    }
    $metin = file_get_contents($yol);
    if ($metin === false) {
        throw new RuntimeException("$dosyaAdi okunamadı.");
    }
    if (trim($metin) === "") {
        return [];
    }
    $veri = json_decode($metin, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($veri)) {
        throw new RuntimeException("$dosyaAdi beklenen biçimde değil.");
    }
    return $veri;
}

function jsonKaydet(string $dosyaAdi, array $veri): void
{
    $yol = VERI_KLASORU . "/" . $dosyaAdi;
    $json = json_encode(
        array_values($veri),
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
    );
    if (file_put_contents($yol, $json, LOCK_EX) === false) {
        throw new RuntimeException("$dosyaAdi yazılamadı.");
    }
}

function urunleriOku(): array
{
    return jsonOku("urunler.json");
}

function urunleriKaydet(array $urunler): void
{
    jsonKaydet("urunler.json", $urunler);
}

function siparisleriOku(): array
{
    return jsonOku("siparisler.json");
}

function siparisleriKaydet(array $siparisler): void
{
    jsonKaydet("siparisler.json", $siparisler);
}

function kullanicilariOku(): array
{
    return jsonOku("kullanicilar.json");
}

function kullanicilariKaydet(array $kullanicilar): void
{
    jsonKaydet("kullanicilar.json", $kullanicilar);
}

function cagrilariOku(): array
{
    return jsonOku("cagrilar.json");
}

function cagrilariKaydet(array $cagrilar): void
{
    jsonKaydet("cagrilar.json", $cagrilar);
}

function yeniId(): string
{
    return bin2hex(random_bytes(8));
}

function yanit($veri, int $kod = 200): void
{
    http_response_code($kod);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($veri, JSON_UNESCAPED_UNICODE);
    exit;
}

function girdiyiOku(): array
{
    try {
        $girdi = json_decode(file_get_contents("php://input"), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        yanit(["mesaj" => "JSON biçimi hatalı."], 400);
    }
    if (!is_array($girdi)) {
        yanit(["mesaj" => "İstek gövdesi bir nesne olmalı."], 400);
    }
    return $girdi;
}

function girisYapildiMi(): bool
{
    return isset($_SESSION["kullanici_id"]);
}

function apiOturumGerekli(): void
{
    if (!girisYapildiMi()) {
        yanit(["mesaj" => "Önce giriş yapmalısınız."], 401);
    }
    $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        yanit(["mesaj" => "İstek doğrulanamadı. Sayfayı yenileyin."], 403);
    }
}

function sayfaOturumGerekli(): void
{
    if (!girisYapildiMi()) {
        header("Location: giris.php");
        exit;
    }
}


function yoneticiMi(): bool
{
    return ($_SESSION["rol"] ?? "yonetici") === "yonetici";
}

function sayfaYoneticiGerekli(): void
{
    sayfaOturumGerekli();
    if (!yoneticiMi()) {
        header("Location: mutfak.php?yetki=yok");
        exit;
    }
}

function apiYoneticiGerekli(): void
{
    apiOturumGerekli();
    if (!yoneticiMi()) {
        yanit(["mesaj" => "Bu işlem için yönetici yetkisi gerekiyor."], 403);
    }
}

function csrfToken(): string
{
    $_SESSION["csrf"] ??= bin2hex(random_bytes(32));
    return $_SESSION["csrf"];
}

function e(string $metin): string
{
    return htmlspecialchars($metin, ENT_QUOTES, "UTF-8");
}
