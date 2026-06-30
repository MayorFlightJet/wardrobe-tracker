<?php
$pageTitle = 'Statistik';
require_once __DIR__ . '/../layouts/header.php';

$db  = getDB();
$uid = $user['id'];

// ── Total ringkasan ───────────────────────────────────────────
$totals = [];
foreach ([
    'clothes' => "SELECT COUNT(*) FROM clothes WHERE user_id=?",
    'outfits' => "SELECT COUNT(*) FROM outfits WHERE user_id=?",
    'trips'   => "SELECT COUNT(*) FROM trips   WHERE user_id=?",
] as $key => $sql) {
    $s = $db->prepare($sql);
    $s->execute([$uid]);
    $totals[$key] = (int)$s->fetchColumn();
}

// ── Pakaian per kategori ──────────────────────────────────────
$stmtCat = $db->prepare("
    SELECT cat.name, COUNT(c.id) AS total
    FROM categories cat
    LEFT JOIN clothes c ON c.category_id = cat.id AND c.user_id = ?
    GROUP BY cat.id, cat.name
    HAVING total > 0
    ORDER BY total DESC
");
$stmtCat->execute([$uid]);
$byCategory = $stmtCat->fetchAll();

// ── Pakaian per warna (top 6) ────────────────────────────────
$stmtColor = $db->prepare("
    SELECT COALESCE(NULLIF(TRIM(color),''), 'Tidak diketahui') AS color,
           COUNT(*) AS total
    FROM clothes
    WHERE user_id = ?
    GROUP BY color
    ORDER BY total DESC
    LIMIT 6
");
$stmtColor->execute([$uid]);
$byColor = $stmtColor->fetchAll();

// ── Pakaian per brand (top 5) ────────────────────────────────
$stmtBrand = $db->prepare("
    SELECT COALESCE(NULLIF(TRIM(brand),''), 'Tidak diketahui') AS brand,
           COUNT(*) AS total
    FROM clothes
    WHERE user_id = ?
    GROUP BY brand
    ORDER BY total DESC
    LIMIT 5
");
$stmtBrand->execute([$uid]);
$byBrand = $stmtBrand->fetchAll();

// ── Outfit paling banyak pakaian (top 5) ────────────────────
$stmtTopOutfit = $db->prepare("
    SELECT o.name, COUNT(oi.clothes_id) AS total
    FROM outfits o
    LEFT JOIN outfit_items oi ON o.id = oi.outfit_id
    WHERE o.user_id = ?
    GROUP BY o.id, o.name
    ORDER BY total DESC
    LIMIT 5
");
$stmtTopOutfit->execute([$uid]);
$topOutfits = $stmtTopOutfit->fetchAll();

// ── Trip terlama (top 5) ─────────────────────────────────────
$stmtTrips = $db->prepare("
    SELECT name, destination,
           start_date, end_date,
           CASE
               WHEN start_date IS NOT NULL AND end_date IS NOT NULL
               THEN DATEDIFF(end_date, start_date) + 1
               ELSE NULL
           END AS duration
    FROM trips
    WHERE user_id = ?
    ORDER BY duration DESC
    LIMIT 5
");
$stmtTrips->execute([$uid]);
$topTrips = $stmtTrips->fetchAll();

// ── Pakaian ditambahkan per bulan (12 bulan terakhir) ────────
$stmtMonthly = $db->prepare("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month,
           DATE_FORMAT(created_at, '%b %Y') AS label,
           COUNT(*) AS total
    FROM clothes
    WHERE user_id = ?
      AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY month, label
    ORDER BY month ASC
");
$stmtMonthly->execute([$uid]);
$monthly = $stmtMonthly->fetchAll();

// Encode untuk chart JS
$monthLabels = json_encode(array_column($monthly, 'label'));
$monthData   = json_encode(array_column($monthly, 'total'));
$catLabels   = json_encode(array_column($byCategory, 'name'));
$catData     = json_encode(array_column($byCategory, 'total'));

// Palet warna chart
$palette = ['#6c5ce7','#00b894','#fdcb6e','#e17055','#74b9ff','#fd79a8','#55efc4','#a29bfe'];
$catColors   = json_encode(array_slice($palette, 0, count($byCategory)));
?>
<?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

<div id="main">
    <?php require_once __DIR__ . '/../layouts/topbar.php'; ?>
    <div class="p-4">

        <!-- Ringkasan -->
        <div class="row g-3 mb-4">
            <?php
            $cards = [
                ['label' => 'Total Pakaian', 'value' => $totals['clothes'], 'icon' => 'tags',           'color' => 'primary'],
                ['label' => 'Total Outfit',  'value' => $totals['outfits'], 'icon' => 'layers',         'color' => 'success'],
                ['label' => 'Total Trip',    'value' => $totals['trips'],   'icon' => 'airplane',       'color' => 'warning'],
                ['label' => 'Kategori Aktif','value' => count($byCategory), 'icon' => 'grid',           'color' => 'info'],
            ];
            foreach ($cards as $card):
            ?>
            <div class="col-6 col-sm-3">
                <div class="stat-card card bg-white shadow-sm h-100">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon bg-<?= $card['color'] ?> bg-opacity-10 text-<?= $card['color'] ?>">
                            <i class="bi bi-<?= $card['icon'] ?>"></i>
                        </div>
                        <div>
                            <div class="fs-3 fw-bold"><?= $card['value'] ?></div>
                            <div class="text-muted small"><?= $card['label'] ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Chart baris 1: Line + Donut -->
        <div class="row g-3 mb-4">
            <!-- Pakaian per bulan -->
            <div class="col-md-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">
                        <i class="bi bi-graph-up me-1 text-primary"></i> Pakaian Ditambahkan (12 Bulan Terakhir)
                    </div>
                    <div class="card-body">
                        <?php if (empty($monthly)): ?>
                            <p class="text-muted text-center py-4">Belum ada data.</p>
                        <?php else: ?>
                        <canvas id="chartMonthly" height="100"></canvas>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Per kategori donut -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">
                        <i class="bi bi-pie-chart me-1 text-success"></i> Pakaian per Kategori
                    </div>
                    <div class="card-body d-flex flex-column align-items-center justify-content-center">
                        <?php if (empty($byCategory)): ?>
                            <p class="text-muted text-center">Belum ada data.</p>
                        <?php else: ?>
                        <canvas id="chartCategory" style="max-height:200px"></canvas>
                        <div class="mt-3 w-100">
                            <?php foreach ($byCategory as $i => $row): ?>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width:12px;height:12px;border-radius:3px;
                                                background:<?= $palette[$i % count($palette)] ?>"></div>
                                    <span class="small"><?= e($row['name']) ?></span>
                                </div>
                                <span class="badge bg-light text-dark"><?= $row['total'] ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart baris 2: Brand + Tabel -->
        <div class="row g-3 mb-4">
            <!-- Top brand -->
            <div class="col-md-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">
                        <i class="bi bi-bar-chart me-1 text-warning"></i> Top Brand
                    </div>
                    <div class="card-body">
                        <?php if (empty($byBrand)): ?>
                            <p class="text-muted text-center py-4">Belum ada data.</p>
                        <?php else: ?>
                            <?php
                            $maxBrand = max(array_column($byBrand, 'total'));
                            foreach ($byBrand as $i => $row):
                                $pct = $maxBrand > 0 ? round($row['total'] / $maxBrand * 100) : 0;
                            ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="small fw-semibold"><?= e($row['brand']) ?></span>
                                    <span class="small text-muted"><?= $row['total'] ?> item</span>
                                </div>
                                <div class="progress" style="height:8px">
                                    <div class="progress-bar"
                                         style="width:<?= $pct ?>%;background:<?= $palette[$i % count($palette)] ?>">
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Top outfit -->
            <div class="col-md-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">
                        <i class="bi bi-layers me-1 text-info"></i> Outfit dengan Pakaian Terbanyak
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($topOutfits)): ?>
                            <p class="text-muted text-center py-4">Belum ada data.</p>
                        <?php else: ?>
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama Outfit</th>
                                    <th>Jumlah Pakaian</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($topOutfits as $i => $row): ?>
                                <tr>
                                    <td class="align-middle text-muted"><?= $i + 1 ?></td>
                                    <td class="align-middle fw-semibold"><?= e($row['name']) ?></td>
                                    <td class="align-middle">
                                        <span class="badge bg-primary"><?= $row['total'] ?> item</span>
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

        <!-- Top warna + Top trip -->
        <div class="row g-3">
            <!-- Warna -->
            <div class="col-md-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">
                        <i class="bi bi-palette me-1 text-danger"></i> Top Warna Pakaian
                    </div>
                    <div class="card-body">
                        <?php if (empty($byColor)): ?>
                            <p class="text-muted text-center py-4">Belum ada data.</p>
                        <?php else: ?>
                            <?php
                            $maxColor = max(array_column($byColor, 'total'));
                            foreach ($byColor as $i => $row):
                                $pct = $maxColor > 0 ? round($row['total'] / $maxColor * 100) : 0;
                            ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="small fw-semibold"><?= e($row['color']) ?></span>
                                    <span class="small text-muted"><?= $row['total'] ?> item</span>
                                </div>
                                <div class="progress" style="height:8px">
                                    <div class="progress-bar"
                                         style="width:<?= $pct ?>%;background:<?= $palette[$i % count($palette)] ?>">
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Trip terlama -->
            <div class="col-md-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">
                        <i class="bi bi-airplane me-1 text-success"></i> Trip Terlama
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($topTrips)): ?>
                            <p class="text-muted text-center py-4">Belum ada data.</p>
                        <?php else: ?>
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Nama Trip</th>
                                    <th>Destinasi</th>
                                    <th>Durasi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($topTrips as $row): ?>
                                <tr>
                                    <td class="align-middle fw-semibold"><?= e($row['name']) ?></td>
                                    <td class="align-middle"><?= e($row['destination'] ?? '-') ?></td>
                                    <td class="align-middle">
                                        <?php if ($row['duration']): ?>
                                            <span class="badge bg-success"><?= $row['duration'] ?> hari</span>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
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

    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const palette = <?= json_encode($palette) ?>;

// Line chart — pakaian per bulan
<?php if (!empty($monthly)): ?>
new Chart(document.getElementById('chartMonthly'), {
    type: 'line',
    data: {
        labels: <?= $monthLabels ?>,
        datasets: [{
            label: 'Pakaian ditambahkan',
            data: <?= $monthData ?>,
            borderColor: palette[0],
            backgroundColor: palette[0] + '22',
            tension: 0.4,
            fill: true,
            pointBackgroundColor: palette[0],
            pointRadius: 4,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});
<?php endif; ?>

// Donut chart — per kategori
<?php if (!empty($byCategory)): ?>
new Chart(document.getElementById('chartCategory'), {
    type: 'doughnut',
    data: {
        labels: <?= $catLabels ?>,
        datasets: [{
            data: <?= $catData ?>,
            backgroundColor: <?= $catColors ?>,
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        cutout: '65%',
        plugins: {
            legend: { display: false }
        }
    }
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>