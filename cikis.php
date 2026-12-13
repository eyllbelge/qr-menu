<?php
require_once __DIR__ . "/api/veri.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: yonetim.php");
    exit;
}

$token = $_POST["csrf"] ?? "";
if (!is_string($token) || !isset($_SESSION["csrf"]) || !hash_equals($_SESSION["csrf"], $token)) {
    http_response_code(403);
    exit("İstek doğrulanamadı. Sayfayı yenileyip tekrar deneyin.");
}

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}

session_destroy();
header("Location: giris.php?cikis=1", true, 303);
exit;
