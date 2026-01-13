<?php
$host = 'localhost';
$dbname = 'moane_db';
$username = 'root';
$password = ''; 

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
  error_log("Kết nối thất bại: " . $e->getMessage());
  header('Location: login.php');
  exit;
}
?>
