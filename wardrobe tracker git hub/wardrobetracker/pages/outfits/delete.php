<?php
require_once __DIR__ . '/../../layouts/header.php';

$db  = getDB();
$uid = $user['id'];
$id  = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT id FROM outfits WHERE id=? AND user_id=?");
$stmt->execute([$id, $uid]);

if ($stmt->fetch()) {
    // outfit_items terhapus otomatis via ON DELETE CASCADE
    $db->prepare("DELETE FROM outfits WHERE id=? AND user_id=?")->execute([$id, $uid]);
    setFlash('success', 'Outfit berhasil dihapus.');
} else {
    setFlash('danger', 'Data tidak ditemukan.');
}

redirect('pages/outfits/index.php');