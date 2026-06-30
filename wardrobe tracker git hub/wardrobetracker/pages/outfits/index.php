<?php
$pageTitle = 'Outfit';
require_once __DIR__ . '/../../layouts/header.php';

$db   = getDB();
$uid  = $user['id'];

$stmt = $db->prepare("
    SELECT o.*,
           COUNT(oi.clothes_id) AS total_items
    FROM outfits o
    LEFT JOIN outfit_items oi ON o.id = oi.outfit_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$stmt->execute([$uid]);
$outfits = $stmt->fetchAll();
?>
<?php require_once __DIR__ . '/../../layouts/sidebar.php'; ?>

<div id="main">
    <?php require_once __DIR__ . '/../../layouts/topbar.php'; ?>
    <div class="p-4">
        <?= flashAlert() ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Daftar Outfit</span>
                <a href="create.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> Tambah
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($outfits)): ?>
                    <p class="text-muted text-center py-4">Belum ada outfit. <a href="create.php">Tambah sekarang</a>.</p>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Nama Outfit</th>
                            <th>Occasion</th>
                            <th>Jumlah Pakaian</th>
                            <th>Catatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($outfits as $row): ?>
                        <tr>
                            <td class="align-middle fw-semibold"><?= e($row['name']) ?></td>
                            <td class="align-middle"><?= e($row['occasion'] ?? '-') ?></td>
                            <td class="align-middle">
                                <span class="badge bg-primary"><?= $row['total_items'] ?> item</span>
                            </td>
                            <td class="align-middle text-muted small">
                                <?= e(mb_strimwidth($row['notes'] ?? '', 0, 50, '...')) ?>
                            </td>
                            <td class="align-middle">
                                <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger btn-delete">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>