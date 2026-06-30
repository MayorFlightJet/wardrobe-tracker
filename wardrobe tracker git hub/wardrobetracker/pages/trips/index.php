<?php
$pageTitle = 'Trip';
require_once __DIR__ . '/../../layouts/header.php';

$db  = getDB();
$uid = $user['id'];

$stmt = $db->prepare("
    SELECT t.*,
           COUNT(to2.outfit_id) AS total_outfits
    FROM trips t
    LEFT JOIN trip_outfits to2 ON t.id = to2.trip_id
    WHERE t.user_id = ?
    GROUP BY t.id
    ORDER BY t.created_at DESC
");
$stmt->execute([$uid]);
$trips = $stmt->fetchAll();
?>
<?php require_once __DIR__ . '/../../layouts/sidebar.php'; ?>

<div id="main">
    <?php require_once __DIR__ . '/../../layouts/topbar.php'; ?>
    <div class="p-4">
        <?= flashAlert() ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Daftar Trip</span>
                <a href="create.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> Tambah
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($trips)): ?>
                    <p class="text-muted text-center py-4">Belum ada trip. <a href="create.php">Tambah sekarang</a>.</p>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Nama Trip</th>
                            <th>Destinasi</th>
                            <th>Tanggal</th>
                            <th>Outfit</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($trips as $row): ?>
                        <tr>
                            <td class="align-middle fw-semibold"><?= e($row['name']) ?></td>
                            <td class="align-middle"><?= e($row['destination'] ?? '-') ?></td>
                            <td class="align-middle small">
                                <?php if ($row['start_date'] && $row['end_date']): ?>
                                    <?= date('d M Y', strtotime($row['start_date'])) ?>
                                    &rarr;
                                    <?= date('d M Y', strtotime($row['end_date'])) ?>
                                <?php elseif ($row['start_date']): ?>
                                    <?= date('d M Y', strtotime($row['start_date'])) ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="align-middle">
                                <span class="badge bg-success"><?= $row['total_outfits'] ?> outfit</span>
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