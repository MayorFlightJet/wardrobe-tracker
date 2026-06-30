<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../config/functions.php';

if (isLoggedIn()) redirect('pages/dashboard.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name     = sanitize($_POST['name']     ?? '');
    $email    = sanitize($_POST['email']    ?? '');
    $password =          $_POST['password'] ?? '';
    $confirm  =          $_POST['confirm']  ?? '';

    if (empty($name))                               $errors[] = 'Nama wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
    if (strlen($password) < 6)                      $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $confirm)                     $errors[] = 'Konfirmasi password tidak cocok.';

    if (empty($errors)) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors[] = 'Email sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $db->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)")
               ->execute([$name, $email, $hash]);

            setFlash('success', 'Registrasi berhasil! Silakan login.');
            redirect('auth/login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register — Wardrobe Tracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-wrapper">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="auth-card card">
                <div class="text-center mb-4">
                    <div class="auth-logo mb-1">
                        <i class="bi bi-bag-heart-fill" style="color:var(--primary)"></i>
                        <span>Wardrobe</span>
                    </div>
                    <p class="text-muted mb-0" style="font-size:.9rem;font-weight:600">
                        Buat akun baru 🌸
                    </p>
                </div>

                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?><div><?= $e ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control"
                               value="<?= e($name ?? '') ?>" placeholder="Nama kamu" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= e($email ?? '') ?>" placeholder="kamu@email.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">
                            Password
                            <span class="text-muted" style="font-weight:600;font-size:.8rem">(min. 6 karakter)</span>
                        </label>
                        <input type="password" name="password" class="form-control"
                               placeholder="••••••••" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="confirm" class="form-control"
                               placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2" style="font-size:.95rem">
                        Daftar Sekarang 🌟
                    </button>
                </form>
                <p class="text-center mt-3 mb-0" style="font-size:.88rem;font-weight:600;color:var(--text-muted)">
                    Sudah punya akun?
                    <a href="login.php" style="color:var(--primary-dark);text-decoration:none;font-weight:800">
                        Login aja!
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>