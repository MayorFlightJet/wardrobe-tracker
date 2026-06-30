<?php
$pageTitle = 'Tambah Pakaian';
require_once __DIR__ . '/../../layouts/header.php';

$errors     = [];
$categories = getCategories();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = sanitize($_POST['name']        ?? '');
    $category_id = (int)($_POST['category_id']    ?? 0);
    $brand       = sanitize($_POST['brand']        ?? '');
    $color       = sanitize($_POST['color']        ?? '');
    $size        = sanitize($_POST['size']         ?? '');
    $notes       = sanitize($_POST['notes']        ?? '');

    if (empty($name))        $errors[] = 'Nama pakaian wajib diisi.';
    if ($category_id === 0)  $errors[] = 'Kategori wajib dipilih.';

    $photo = null;
    if (!empty($_FILES['photo']['name'])) {
        $photo = uploadPhoto($_FILES['photo']);
        if (!$photo) $errors[] = 'Foto gagal diupload. Format: JPG/PNG/WEBP, maks 2MB.';
    }

    if (empty($errors)) {
        $db = getDB();
        $db->prepare("
            INSERT INTO clothes (user_id, category_id, name, brand, color, size, photo, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$user['id'], $category_id, $name, $brand, $color, $size, $photo, $notes]);

        setFlash('success', 'Pakaian berhasil ditambahkan.');
        redirect('pages/clothes/index.php');
    }
}
?>
<?php require_once __DIR__ . '/../../layouts/sidebar.php'; ?>

<div id="main">
    <?php require_once __DIR__ . '/../../layouts/topbar.php'; ?>
    <div class="p-4">
        <div class="card border-0 shadow-sm" style="max-width:600px">
            <div class="card-header bg-white fw-semibold">Tambah Pakaian</div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?><div><?= $e ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Nama Pakaian <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control"
                               value="<?= e($name ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"
                                    <?= (isset($category_id) && $category_id == $cat['id']) ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col">
                            <label class="form-label">Brand</label>
                            <input type="text" name="brand" class="form-control" value="<?= e($brand ?? '') ?>">
                        </div>
                        <div class="col">
                            <label class="form-label">Warna</label>
                            <input type="text" name="color" class="form-control" value="<?= e($color ?? '') ?>">
                        </div>
                        <div class="col">
                            <label class="form-label">Size</label>
                            <input type="text" name="size" class="form-control" value="<?= e($size ?? '') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Foto</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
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