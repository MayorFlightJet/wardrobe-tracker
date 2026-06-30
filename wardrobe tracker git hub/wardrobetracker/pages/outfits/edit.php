<?php
$pageTitle = 'Edit Outfit';
require_once __DIR__ . '/../../layouts/header.php';

$db     = getDB();
$uid    = $user['id'];
$id     = (int)($_GET['id'] ?? 0);
$errors = [];

$stmt = $db->prepare("SELECT * FROM outfits WHERE id=? AND user_id=?");
$stmt->execute([$id, $uid]);
$outfit = $stmt->fetch();
if (!$outfit) { setFlash('danger', 'Data tidak ditemukan.'); redirect('pages/outfits/index.php'); }

$stmtSel = $db->prepare("SELECT clothes_id FROM outfit_items WHERE outfit_id=?");
$stmtSel->execute([$id]);
$selected = array_column($stmtSel->fetchAll(), 'clothes_id');

$stmtC = $db->prepare("
    SELECT c.*, cat.name AS category
    FROM clothes c
    JOIN categories cat ON c.category_id = cat.id
    WHERE c.user_id = ?
    ORDER BY cat.name, c.name
");
$stmtC->execute([$uid]);
$allClothes = $stmtC->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name       = sanitize($_POST['name']     ?? '');
    $occasion   = sanitize($_POST['occasion'] ?? '');
    $notes      = sanitize($_POST['notes']    ?? '');
    $clothesIds = array_map('intval', $_POST['clothes_ids'] ?? []);

    if (empty($name))       $errors[] = 'Nama outfit wajib diisi.';
    if (empty($clothesIds)) $errors[] = 'Pilih minimal satu pakaian.';

    if (empty($errors)) {
        $db->prepare("UPDATE outfits SET name=?, occasion=?, notes=? WHERE id=? AND user_id=?")
           ->execute([$name, $occasion, $notes, $id, $uid]);

        $db->prepare("DELETE FROM outfit_items WHERE outfit_id=?")->execute([$id]);
        $ins = $db->prepare("INSERT INTO outfit_items (outfit_id, clothes_id) VALUES (?,?)");
        foreach ($clothesIds as $cid) {
            $chk = $db->prepare("SELECT id FROM clothes WHERE id=? AND user_id=?");
            $chk->execute([$cid, $uid]);
            if ($chk->fetch()) $ins->execute([$id, $cid]);
        }

        setFlash('success', 'Outfit berhasil diperbarui.');
        redirect('pages/outfits/index.php');
    }
    $selected = $clothesIds;
} else {
    $name     = $outfit['name'];
    $occasion = $outfit['occasion'];
    $notes    = $outfit['notes'];
}
?>
<?php require_once __DIR__ . '/../../layouts/sidebar.php'; ?>

<div id="main">
    <?php require_once __DIR__ . '/../../layouts/topbar.php'; ?>
    <div class="p-4">
        <div class="card border-0 shadow-sm" style="max-width:680px">
            <div class="card-header bg-white fw-semibold">Edit Outfit</div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?><div><?= $e ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label">Nama Outfit <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="<?= e($name) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Occasion</label>
                        <input type="text" name="occasion" class="form-control"
                               value="<?= e($occasion ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pilih Pakaian <span class="text-danger">*</span></label>
                        <div class="border rounded p-3" style="max-height:280px;overflow-y:auto">
                            <?php
                            $currentCategory = '';
                            foreach ($allClothes as $c):
                                if ($c['category'] !== $currentCategory):
                                    $currentCategory = $c['category'];
                            ?>
                                <div class="text-muted small fw-bold mt-2 mb-1"><?= e($currentCategory) ?></div>
                            <?php endif; ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox"
                                           name="clothes_ids[]" value="<?= $c['id'] ?>"
                                           id="c<?= $c['id'] ?>"
                                           <?= in_array($c['id'], $selected) ? 'checked' : '' ?>>
                                    <label class="form-check-label d-flex align-items-center gap-2"
                                           for="c<?= $c['id'] ?>">
                                        <?php if ($c['photo']): ?>
                                            <img src="/uploads/clothes/<?= e($c['photo']) ?>"
                                                 style="width:32px;height:32px;object-fit:cover;border-radius:5px">
                                        <?php else: ?>
                                            <div style="width:32px;height:32px;border-radius:5px;background:#e8eaf0;
                                                        display:flex;align-items:center;justify-content:center">
                                                <i class="bi bi-image text-muted" style="font-size:.7rem"></i>
                                            </div>
                                        <?php endif; ?>
                                        <?= e($c['name']) ?>
                                        <?php if ($c['color']): ?>
                                            <span class="text-muted small">(<?= e($c['color']) ?>)</span>
                                        <?php endif; ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="3"><?= e($notes ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Update</button>
                        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>