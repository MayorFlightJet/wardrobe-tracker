<?php
$pageTitle = 'Tambah Trip';
require_once __DIR__ . '/../../layouts/header.php';

$db     = getDB();
$uid    = $user['id'];
$errors = [];

$stmtO = $db->prepare("SELECT * FROM outfits WHERE user_id=? ORDER BY name");
$stmtO->execute([$uid]);
$allOutfits = $stmtO->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name        = sanitize($_POST['name']        ?? '');
    $destination = sanitize($_POST['destination'] ?? '');
    $start_date  = sanitize($_POST['start_date']  ?? '');
    $end_date    = sanitize($_POST['end_date']    ?? '');
    $notes       = sanitize($_POST['notes']       ?? '');
    $outfitIds   = array_map('intval', $_POST['outfit_ids'] ?? []);

    if (empty($name)) $errors[] = 'Nama trip wajib diisi.';
    if ($start_date && $end_date && $end_date < $start_date)
        $errors[] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';

    if (empty($errors)) {
        $db->prepare("
            INSERT INTO trips (user_id, name, destination, start_date, end_date, notes)
            VALUES (?,?,?,?,?,?)
        ")->execute([$uid, $name, $destination, $start_date ?: null, $end_date ?: null, $notes]);

        $tripId = (int)$db->lastInsertId();
        $ins    = $db->prepare("INSERT INTO trip_outfits (trip_id, outfit_id) VALUES (?,?)");
        foreach ($outfitIds as $oid) {
            $chk = $db->prepare("SELECT id FROM outfits WHERE id=? AND user_id=?");
            $chk->execute([$oid, $uid]);
            if ($chk->fetch()) $ins->execute([$tripId, $oid]);
        }

        setFlash('success', 'Trip berhasil ditambahkan.');
        redirect('pages/trips/index.php');
    }
}
?>
<?php require_once __DIR__ . '/../../layouts/sidebar.php'; ?>

<div id="main">
    <?php require_once __DIR__ . '/../../layouts/topbar.php'; ?>
    <div class="p-4">
        <div class="card border-0 shadow-sm" style="max-width:680px">
            <div class="card-header bg-white fw-semibold">Tambah Trip</div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?><div><?= $e ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label">Nama Trip <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control"
                               value="<?= e($name ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Destinasi</label>
                        <input type="text" name="destination" class="form-control"
                               placeholder="Contoh: Bali, Tokyo, Paris"
                               value="<?= e($destination ?? '') ?>">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date" name="start_date" class="form-control"
                                   value="<?= e($start_date ?? '') ?>">
                        </div>
                        <div class="col">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="date" name="end_date" class="form-control"
                                   value="<?= e($end_date ?? '') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pilih Outfit</label>
                        <?php if (empty($allOutfits)): ?>
                            <div class="alert alert-warning py-2">
                                Belum ada outfit. <a href="../outfits/create.php">Buat outfit dulu</a>.
                            </div>
                        <?php else: ?>
                        <div class="border rounded p-3" style="max-height:240px;overflow-y:auto">
                            <?php foreach ($allOutfits as $o): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox"
                                           name="outfit_ids[]" value="<?= $o['id'] ?>"
                                           id="o<?= $o['id'] ?>"
                                           <?= in_array($o['id'], $outfitIds ?? []) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="o<?= $o['id'] ?>">
                                        <?= e($o['name']) ?>
                                        <?php if ($o['occasion']): ?>
                                            <span class="text-muted small">(<?= e($o['occasion']) ?>)</span>
                                        <?php endif; ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="3"><?= e($notes ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>