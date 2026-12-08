<?php
// Bir marta oching: index.php bilan bir papkada http://localhost/usta_top/setup.php
require_once "config.php";
$phone = "admin";
$check = $pdo->prepare("SELECT id FROM users WHERE phone=?");
$check->execute([$phone]);
if (!$check->fetch()) {
    $hash = password_hash("Admin123!", PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users(role,full_name,phone,login_name,password_hash) VALUES('admin','Usta Top Admin',?,?,?)");
    $stmt->execute([$phone, "admin", $hash]);
}
echo "<h2>Admin tayyor!</h2><p>Login/telefon: <b>admin</b></p><p>Parol: <b>Admin123!</b></p><p>Xavfsizlik uchun setup.php faylini o'chiring.</p><a href='index.php'>Saytga o'tish</a>";
