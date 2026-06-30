<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../layouts/header.php';

$db     = getDB();
$uid    = $user['id'];

$totalClothes = $db->prepare("SELECT COUNT(*) FROM clothes WHERE user_id = ?");
$totalClothes->execute([$uid]);
$totalClothes = $totalClothes->fetchColumn();

$totalOutfits = $db->prepare("SELECT COUNT(*) FROM outfits WHERE user_id = ?");
$totalOutfits->execute([$uid]);
$totalOutfits = $totalOutfits->fetchColumn();

$totalTrips = $db->prepare("SELECT COUNT(*) FROM trips WHERE user_id = ?");
$totalTrips->execute([$uid]);
$totalTrips = $totalTrips->fetchColumn();

$recentClothes = $db->prepare("
    SELECT c.*, cat.name AS category
    FROM clothes c
    JOIN categories cat ON c.category_id = cat.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC LIMIT 5
");
$recentClothes->execute([$uid]);
$recentClothes = $recentClothes->fetchAll();
?>

<?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

<div id="main">
    <?php require_once __DIR__ . '/../layouts/topbar.php'; ?>

    <div class="p-4">
        <?= flashAlert() ?>

        <!-- Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-4">
                <div class="stat-card card bg-white shadow-sm">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-tags"></i>
                        </div>
                        <div>
                            <div class="fs-4 fw-bold"><?= $totalClothes ?></div>
                            <div class="text-muted small">Total Pakaian</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="stat-card card bg-white shadow-sm">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-layers"></i>
                        </div>
                        <div>
                            <div class="fs-4 fw-bold"><?= $totalOutfits ?></div>
                            <div class="text-muted small">Total Outfit</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="stat-card card bg-white shadow-sm">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-airplane"></i>
                        </div>
                        <div>
                            <div class="fs-4 fw-bold"><?= $totalTrips ?></div>
                            <div class="text-muted small">Total Trip</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Clothes -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Pakaian Terbaru</span>
                <a href="/pages/clothes/index.php" class="btn btn-sm btn-outline-primary">
                    Lihat Semua
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentClothes)): ?>
                    <p class="text-muted text-center py-4">Belum ada pakaian.</p>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Brand</th>
                            <th>Warna</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentClothes as $row): ?>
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
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>