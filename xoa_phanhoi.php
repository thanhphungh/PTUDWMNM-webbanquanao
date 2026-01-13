<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'];
$stmt = $pdo->prepare("DELETE FROM phanhoi WHERE id=:id");
$stmt->execute(['id' => $id]);

header("Location: quanly_danhgia.php");
exit;
