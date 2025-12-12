<?php
session_start();
include 'auth.php';
include 'db.php';

$error = '';
$success = '';

// Jika sudah login, redirect berdasarkan role atau redirect parameter
if (isLoggedIn()) {
    // Jika ada parameter redirect, arahkan ke sana
    if (isset($_GET['redirect'])) {
        $redirect = $_GET['redirect'];
        $menu = isset($_GET['menu']) ? '?menu=' . $_GET['menu'] : '';
        header('Location: ' . $redirect . $menu);
        exit;
    }
    redirectBasedOnRole();
}

// Tampilkan pesan sukses dari registrasi jika ada
if (isset($_SESSION['register_success'])) {
    $success = $_SESSION['register_success'];
    unset($_SESSION['register_success']);
}

// Tampilkan pesan logout sukses jika ada
if (isset($_GET['message']) && $_GET['message'] === 'logout_success') {
    $success = 'Anda telah berhasil logout. Silakan login kembali untuk melanjutkan.';
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi';
    } else {
        $db = new Database();
        $conn = $db->getConnection();

        // Cari user berdasarkan username atau email
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check password dengan berbagai metode (password_hash, MD5, atau plain text)
        $password_valid = false;
        if ($user) {
            // Cek password_hash (bcrypt/argon2)
            if (password_verify($password, $user['password'])) {
                $password_valid = true;
            }
            // Fallback: MD5 (untuk kompatibilitas)
            elseif (md5($password) === $user['password']) {
                $password_valid = true;
            }
            // Fallback: plain text (untuk testing)
            elseif ($password === $user['password']) {
                $password_valid = true;
            }
        }

        if ($user && $password_valid) {
            // Login berhasil
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Jika ada parameter redirect, arahkan ke sana
            if (isset($_POST['redirect']) || isset($_GET['redirect'])) {
                $redirect = $_POST['redirect'] ?? $_GET['redirect'];
                // Jika redirect adalah index.php, tambahkan anchor ke testimoni section
                if (strpos($redirect, 'index.php') !== false && strpos($redirect, '#') === false) {
                    $redirect .= '#testimoni-section';
                }
                header('Location: ' . $redirect);
                exit;
            }

            // Redirect berdasarkan role
            redirectBasedOnRole();
        } else {
            $error = 'Username atau password salah';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Mie Goreng Kamu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <style>
        :root {
            --primary: #7B241C;
            --accent: #D4AF37;
            --light: #FAF9F6;
            --dark: #1C1C1C;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #7B241C 0%, #5a1a14 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            border: none;
            box-shadow: 0 10px 60px rgba(0, 0, 0, 0.2);
            border-radius: 20px;
            overflow: hidden;
            background: white;
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary) 0%, #5a1a14 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .login-header h2 {
            margin: 0;
            font-family: 'Playfair Display', serif;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(123, 36, 28, 0.25);
        }

        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
            padding: 12px;
            font-weight: 500;
        }

        .btn-primary:hover {
            background-color: #5a1a14;
            border-color: #5a1a14;
        }

        .input-group-text {
            background-color: #f8f9fa;
            border-right: none;
        }

        .form-control {
            border-left: none;
        }

        .form-control:focus {
            border-left: none;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card login-card">
                    <div class="login-header">
                        <h2><i class="fas fa-utensils me-2"></i>🍜 Mie Goreng Kamu</h2>
                        <p class="mb-0 mt-2">Silakan login untuk melanjutkan</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?= htmlspecialchars($error) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>
                                <?= htmlspecialchars($success) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <?php if (isset($_GET['redirect'])): ?>
                                <input type="hidden" name="redirect" value="<?= htmlspecialchars($_GET['redirect']) ?>">
                            <?php endif; ?>
                            <div class="mb-3">
                                <label for="username" class="form-label">Username atau Email</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <input type="text" class="form-control" id="username" name="username"
                                        placeholder="Masukkan username atau email"
                                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control" id="password" name="password"
                                        placeholder="Masukkan password" required>
                                </div>
                            </div>

                            <?php if (isset($_GET['redirect'])): ?>
                                <input type="hidden" name="redirect" value="<?= htmlspecialchars($_GET['redirect']) ?>">
                            <?php endif; ?>

                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </button>
                        </form>

                        <div class="text-center">
                            <p class="mb-0">Belum punya akun?
                                <a href="register.php" class="text-decoration-none fw-bold">Daftar di sini</a>
                            </p>
                            <hr class="my-3">
                            <a href="index.php" class="text-decoration-none text-muted">
                                <i class="fas fa-arrow-left me-1"></i>Kembali ke Beranda
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>