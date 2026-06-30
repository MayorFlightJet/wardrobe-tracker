<?php
$pageTitle = 'Pencarian';
require_once __DIR__ . '/../layouts/header.php';

$db      = getDB();
$uid     = $user['id'];
$keyword = sanitize($_GET['q'] ?? '');
$type    = sanitize($_GET['type'] ?? 'all');

$clothes = [];
$outfits = [];
$trips   = [];

if ($keyword !== '') {
    $like = '%' . $keyword . '%';

    if (in_array($type, ['all', 'clothes'])) {
        $stmt = $db->prepare("
            SELECT c.*, cat.name AS category
            FROM clothes c
            JOIN categories cat ON c.category_id = cat.id
            WHERE c.user_id = ?
              AND (c.name LIKE ? OR c.brand LIKE ? OR c.color LIKE ?
                   OR c.size LIKE ? OR c.notes LIKE ? OR cat.name LIKE ?)
            ORDER BY c.name
        ");
        $stmt->execute([$uid, $like, $like, $like, $like, $like, $like]);
        $clothes = $stmt->fetchAll();
    }

    if (in_array($type, ['all', 'outfits'])) {
        $stmt = $db->prepare("
            SELECT o.*,
                   COUNT(oi.clothes_id) AS total_items
            FROM outfits o
            LEFT JOIN outfit_items oi ON o.id = oi.outfit_id
            WHERE o.user_id = ?
              AND (o.name LIKE ? OR o.occasion LIKE ? OR o.notes LIKE ?)
            GROUP BY o.id
            ORDER BY o.name
        ");
        $stmt->execute([$uid, $like, $like, $like]);
        $outfits = $stmt->fetchAll();
    }

    if (in_array($type, ['all', 'trips'])) {
        $stmt = $db->prepare("
            SELECT t.*,
                   COUNT(to2.outfit_id) AS total_outfits
            FROM trips t
            LEFT JOIN trip_outfits to2 ON t.id = to2.trip_id
            WHERE t.user_id = ?
              AND (t.name LIKE ? OR t.destination LIKE ? OR t.notes LIKE ?)
            GROUP BY t.id
            ORDER BY t.name
        ");
        $stmt->execute([$uid, $like, $like, $like]);
        $trips = $stmt->fetchAll();
    }
}

$totalResults = count($clothes) + count($outfits) + count($trips);

function highlight(string $text, string $keyword): string {
    if (empty($keyword)) return e($text);
    $escaped = preg_quote($keyword, '/');
    return preg_replace(
        "/({$escaped})/i",
        '<mark class="px-0 bg-warning bg-opacity-40">$1</mark>',
        e($text)
    );
}
?>
<?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

<div id="main">
    <?php require_once __DIR__ . '/../layouts/topbar.php'; ?>
    <div class="p-4">

        <!-- Search Form -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-sm-6">
                        <label class="form-label fw-semibold">Kata Kunci</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" name="q" class="form-control"
                                   placeholder="Cari nama, brand, warna, destinasi..."
                                   value="<?= e($keyword) ?>" autofocus>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label fw-semibold">Filter</label>
                        <select name="type" class="form-select">
                            <option value="all"     <?= $type === 'all'     ? 'selected' : '' ?>>Semua</option>
                            <option value="clothes" <?= $type === 'clothes' ? 'selected' : '' ?>>Pakaian</option>
                            <option value="outfits" <?= $type === 'outfits' ? 'selected' : '' ?>>Outfit</option>
                            <option value="trips"   <?= $type === 'trips'   ? 'selected' : '' ?>>Trip</option>
                        </select>
                    </div>
                    <div class="col-sm-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">Cari</button>
                        <?php if ($keyword): ?>
                            <a href="search.php" class="btn btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($keyword === ''): ?>
            <div class="text-center text-muted py-5">
                <i class="bi bi-search fs-1 d-block mb-2"></i>
                Masukkan kata kunci untuk mulai mencari.
            </div>

        <?php elseif ($totalResults === 0): ?>
            <div class="text-center text-muted py-5">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                Tidak ada hasil untuk <strong>"<?= e($keyword) ?>"</strong>.
            </div>

        <?php else: ?>
            <p class="text-muted mb-3">
                Ditemukan <strong><?= $totalResults ?></strong> hasil untuk
                "<strong><?= e($keyword) ?></strong>"
            </p>

            <!-- CLOTHES -->
            <?php if (!empty($clothes)): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-tags me-1"></i> Pakaian</span>
                    <span class="badge bg-primary"><?= count($clothes) ?></span>
                </div>
                <div class="card-body p-0">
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
                                <td class="align-middle"><?= highlight($row['name'], $keyword) ?></td>
                                <td class="align-middle"><?= highlight($row['category'], $keyword) ?></td>
                                <td class="align-middle"><?= highlight($row['brand'] ?? '-', $keyword) ?></td>
                                <td class="align-middle"><?= highlight($row['color'] ?? '-', $keyword) ?></td>
                                <td class="align-middle"><?= e($row['size'] ?? '-') ?></td>
                                <td class="align-middle">
                                    <a href="/pages/clothes/edit.php?id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- OUTFITS -->
            <?php if (!empty($outfits)): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-layers me-1"></i> Outfit</span>
                    <span class="badge bg-success"><?= count($outfits) ?></span>
                </div>
                <div class="card-body p-0">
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
                                <td class="align-middle fw-semibold">
                                    <?= highlight($row['name'], $keyword) ?>
                                </td>
                                <td class="align-middle">
                                    <?= highlight($row['occasion'] ?? '-', $keyword) ?>
                                </td>
                                <td class="align-middle">
                                    <span class="badge bg-primary"><?= $row['total_items'] ?> item</span>
                                </td>
                                <td class="align-middle text-muted small">
                                    <?= highlight(mb_strimwidth($row['notes'] ?? '', 0, 60, '...'), $keyword) ?>
                                </td>
                                <td class="align-middle">
                                    <a href="/pages/outfits/edit.php?id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- TRIPS -->
            <?php if (!empty($trips)): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-airplane me-1"></i> Trip</span>
                    <span class="badge bg-warning text-dark"><?= count($trips) ?></span>
                </div>
                <div class="card-body p-0">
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
                                <td class="align-middle fw-semibold">
                                    <?= highlight($row['name'], $keyword) ?>
                                </td>
                                <td class="align-middle">
                                    <?= highlight($row['destination'] ?? '-', $keyword) ?>
                                </td>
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
                                    <a href="/pages/trips/edit.php?id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>