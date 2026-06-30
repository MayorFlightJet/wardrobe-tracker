<?php
$current = basename($_SERVER['PHP_SELF']);

function navLink(string $href, string $icon, string $label, string $current, string $match): string {
    $active = str_contains($href, $current) || str_contains($href, $match) ? 'active' : '';
    return "<a href=\"/{$href}\" class=\"nav-link {$active}\">
                <i class=\"bi bi-{$icon}\"></i> {$label}
            </a>";
}
?>
<nav id="sidebar">
    <div class="brand">
        <i class="bi bi-bag-heart-fill"></i>
        <span> Wardrobe</span>
    </div>
    <div class="py-2 flex-grow-1">
        <div class="nav-section">Menu</div>
        <?= navLink('pages/dashboard.php',      'speedometer2',   'Dashboard',  $current, '') ?>
        <?= navLink('pages/clothes/index.php',  'tags',           'Pakaian',    $current, 'clothes') ?>
        <?= navLink('pages/outfits/index.php',  'layers',         'Outfit',     $current, 'outfits') ?>
        <?= navLink('pages/trips/index.php',    'airplane',       'Trip',       $current, 'trips') ?>

        <div class="nav-section">Lainnya</div>
        <?= navLink('pages/search.php',         'search',         'Pencarian',  $current, '') ?>
        <?= navLink('pages/stats.php',          'bar-chart-line', 'Statistik',  $current, '') ?>

        <div class="nav-section">Akun</div>
        <a href="/auth/logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </div>
</nav>