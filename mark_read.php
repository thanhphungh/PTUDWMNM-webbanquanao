<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tb_id'])) {
    $tb_id = (int)$_POST['tb_id'];
    $user_id = $_SESSION['user']['id'] ?? null;

    if ($user_id) {
        $stmt = $pdo->prepare("UPDATE thong_bao_nguoi_dung SET da_doc = 1, ngay_xem = NOW() WHERE tb_id = :tbid AND user_id = :uid");
        $stmt->execute(['tbid' => $tb_id, 'uid' => $user_id]);
    }
}

?>