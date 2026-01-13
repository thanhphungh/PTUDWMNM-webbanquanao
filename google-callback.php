<?php
session_start();
require 'db.php';
require_once 'vendor/autoload.php';

$client = new Google_Client();
$client->setClientId('');
$client->setClientSecret('');
$client->setRedirectUri('http://localhost:8080/MOANE/google-callback.php');

if (!isset($_GET['code'])) {
    header('Location: login.php');
    exit;
}

$token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
if (isset($token['error'])) {
    header('Location: login.php');
    exit;
}

$client->setAccessToken($token);
$oauth = new Google_Service_Oauth2($client);
$googleUser = $oauth->userinfo->get();

$email = $googleUser->email;
$name = $googleUser->name;
$google_id = $googleUser->id;

// Kiểm tra người dùng đã tồn tại
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, google_id, password, created_at) VALUES (?, ?, ?, '', UNIX_TIMESTAMP())");
    $stmt->execute([$name, $email, $google_id]);

    // Lấy lại thông tin sau khi tạo
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Lưu session đầy đủ
$_SESSION['user'] = [
    'id' => $user['id'],
    'name' => $user['name'],
    'email' => $user['email'],
    'role' => $user['role'] ?? 'user'
];

header('Location: Trangchu.php');
exit;
