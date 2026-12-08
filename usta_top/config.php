<?php
// Usta Top: MySQL ulanish sozlamalari
session_start();

$host = "localhost";
$dbname = "usta_top";
$dbuser = "root";
$dbpass = ""; // XAMPP standart paroli bo'sh

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die("Ma'lumotlar bazasiga ulanib bo'lmadi. Avval README.txt dagi ko'rsatmalarni bajaring. Xato: " . htmlspecialchars($e->getMessage()));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function user() {
    return $_SESSION['user'] ?? null;
}
function go($page = 'home') {
    header("Location: index.php?page=" . urlencode($page));
    exit;
}
function notice($text, $type = 'success') {
    $_SESSION['notice'] = ['text' => $text, 'type' => $type];
}
function require_login() {
    if (!user()) { notice("Avval tizimga kiring.", "error"); go('login'); }
}
function require_role($role) {
    require_login();
    if (user()['role'] !== $role) { notice("Bu sahifaga ruxsatingiz yo'q.", "error"); go('home'); }
}
function csrf_field() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}
function check_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf'], $_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
            die("Xavfsizlik tekshiruvi bajarilmadi. Sahifani yangilang.");
        }
    }
}
check_csrf();
