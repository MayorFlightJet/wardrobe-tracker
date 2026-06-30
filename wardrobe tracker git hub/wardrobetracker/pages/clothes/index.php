<?php
$pageTitle = 'Pakaian';
require_once __DIR__ . '/../../layouts/header.php';

$db   = getDB();
$uid  = $user['id'];
$page = max(1, (int)($_GET['page'] ?? 1));

$sql    = "SELECT c.*, cat.name AS category
           FROM clothes c
           JOIN categories cat ON c.category_id = cat.id
           WHERE c.user_id = ?
           ORDER BY c.created_at DESC";
$result = paginate($db, $sql, [$uid], $page, 10);
$clothes = $result['data'];
$baseUrl = '?';
?>
<?php require_once __DIR__ . '/../../layouts/sidebar.php'; ?>

<div id="main">
    <?php require_once __DIR__ . '/../../layouts/topbar.php'; ?>
    <div class="p-4">
        <?= flashAlert() ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">
                    Daftar Pakaian
                    <span class="text-muted small ms-1">(<?= $result['total'] ?> item)</span>
                </span>
                <a href="create.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> Tambah
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($clothes)): ?>
                    <p class="text-muted text-center py-4">Belum ada pakaian. <a href="create.php">Tambah sekarang</a>.</p>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Brand</th>
                            <th>Warna</th>
                            <th>Size</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($clothes as $row): ?>
                        <tr>
                            <td>
                                <?php if ($row['photo']): ?>
                                    <img src="/uploads/clothes/<?= e($row['photo']) ?>"
                                         class="thumb" alt="">
                                <?php else: ?>
                                    <div class="thumb-placeholder"><i class="bi bi-image"></i></div>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle"><?= e($row['name']) ?></td>
                            <td class="align-middle"><?= e($row['category']) ?></td>
                            <td class="align-middle"><?= e($row['brand'] ?? '-') ?></td>
                            <td class="align-middle"><?= e($row['color'] ?? '-') ?></td>
                            <td class="align-middle"><?= e($row['size']  ?? '-') ?></td>
                            <td class="align-middle">
                                <a href="edit.php?id=<?= $row['id'] ?>"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="delete.php?id=<?= $row['id'] ?>"
                                   class="btn btn-sm btn-outline-danger btn-delete">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
            <?php if ($result['pages'] > 1): ?>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    Halaman <?= $result['page'] ?> dari <?= $result['pages'] ?>
                </small>
                <?= paginationLinks($result['page'], $result['pages'], $baseUrl) ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>