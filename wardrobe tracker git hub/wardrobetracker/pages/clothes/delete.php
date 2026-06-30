<?php
require_once __DIR__ . '/../../layouts/header.php';

$db  = getDB();
$uid = $user['id'];
$id  = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM clothes WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $uid]);
$cloth = $stmt->fetch();

if ($cloth) {
    if ($cloth['photo']) deletePhoto($cloth['photo']);
    $db->prepare("DELETE FROM clothes WHERE id = ? AND user_id = ?")->execute([$id, $uid]);
    setFlash('success', 'Pakaian berhasil dihapus.');
} else {
    setFlash('danger', 'Data tidak ditemukan.');
}

redirect('pages/clothes/index.php');