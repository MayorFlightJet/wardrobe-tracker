<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../config/functions.php';

if (isLoggedIn()) redirect('pages/dashboard.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $email    = sanitize($_POST['email']    ?? '');
    $password =          $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = 'Email dan password wajib diisi.';
    } elseif (!checkLoginRateLimit()) {
        $errors[] = 'Terlalu banyak percobaan login. Coba lagi dalam 5 menit.';
    } else {
        $stmt = getDB()->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            resetLoginAttempts();
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            redirect('pages/dashboard.php');
        } else {
            recordLoginAttempt();
            $errors[] = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Wardrobe Tracker</title>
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
                        Masuk ke akun kamu ✨
                    </p>
                </div>

                <?= flashAlert() ?>

                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?><div><?= $e ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= e($email ?? '') ?>" placeholder="kamu@email.com" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="passwordInput"
                                   class="form-control" placeholder="••••••••" required>
                            <button type="button" class="btn btn-outline-secondary" id="togglePassword"
                                    style="border-left:none!important">
                                <i class="bi bi-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2" style="font-size:.95rem">
                        Login 🚀
                    </button>
                </form>
                <p class="text-center mt-3 mb-0" style="font-size:.88rem;font-weight:600;color:var(--text-muted)">
                    Belum punya akun?
                    <a href="register.php" style="color:var(--primary-dark);text-decoration:none;font-weight:800">
                        Daftar yuk!
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePassword')?.addEventListener('click', function () {
    const input = document.getElementById('passwordInput');
    const icon  = document.getElementById('eyeIcon');
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
});
</script>
</body>
</html>