<?php
// ==========================================
// LOGIN.PHP - PORTAL AUTENTIKASI PENGGUNA
// ==========================================
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = htmlspecialchars(trim($_POST['username']));
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // password_verify checks if the password matches the BCrypt hash
            if ($user && password_verify($password, $user['password'])) {
                // Initialize session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Load extra details depending on role
                if ($user['role'] === 'student') {
                    $stmtM = $pdo->prepare("SELECT * FROM mahasiswa WHERE user_id = ?");
                    $stmtM->execute([$user['id']]);
                    $mhs = $stmtM->fetch();
                    if ($mhs) {
                        $_SESSION['nim'] = $mhs['nim'];
                        $_SESSION['nama'] = $mhs['nama'];
                    } else {
                        // User exists but mahasiswa profile not yet completed by admin
                        $_SESSION['nim'] = 'PENDING';
                        $_SESSION['nama'] = 'Mahasiswa Baru';
                    }
                } elseif ($user['role'] === 'lecturer') {
                    $stmtD = $pdo->prepare("SELECT * FROM dosen WHERE user_id = ?");
                    $stmtD->execute([$user['id']]);
                    $dosen = $stmtD->fetch();
                    if ($dosen) {
                        $_SESSION['nidn'] = $dosen['nidn'];
                        $_SESSION['nama'] = $dosen['nama'];
                    } else {
                        $_SESSION['nidn'] = 'PENDING';
                        $_SESSION['nama'] = 'Dosen Baru';
                    }
                } else {
                    $_SESSION['nama'] = 'Admin Utama';
                }

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Username atau password salah!";
            }
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan sistem: " . $e->getMessage();
        }
    } else {
        $error = "Harap masukkan username dan password.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Portal - SIAKAD</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Font: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
            background-color: white;
            overflow: hidden;
        }
        .login-header {
            background-color: #212529;
            color: white;
            padding: 25px;
            text-align: center;
        }
        .login-body {
            padding: 35px;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card border-0">
                    <div class="login-header">
                        <h3 class="fw-bold mb-1"><i class="fa-solid fa-graduation-cap text-warning me-2"></i>PORTAL SIAKAD</h3>
                        <p class="small text-muted mb-0">Masukkan akun akademik Anda untuk melanjutkan</p>
                    </div>
                    <div class="login-body">
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger d-flex align-items-center" role="alert">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                                <div><?php echo $error; ?></div>
                            </div>
                        <?php endif; ?>

                        <form action="login.php" method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label small fw-semibold">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-user"></i></span>
                                    <input type="text" class="form-control bg-light" id="username" name="username" required placeholder="NIM / NIDN / Admin">
                                </div>
                                <div class="form-text small">Gunakan <code>mhs1</code>, <code>dosen1</code>, atau <code>admin</code> (password: <code>password123</code>) untuk demo.</div>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-lock"></i></span>
                                    <input type="password" class="form-control bg-light" id="password" name="password" required placeholder="Masukkan kata sandi">
                                </div>
                            </div>
                            <button type="submit" name="login" class="btn btn-primary btn-lg w-100 fw-semibold mb-3 shadow"><i class="fa-solid fa-right-to-bracket me-2"></i>Masuk</button>
                        </form>
                        
                        <div class="text-center mt-4 border-top pt-3">
                            <p class="small text-muted mb-1">Belum memiliki akun mahasiswa?</p>
                            <a href="register.php" class="small fw-bold text-decoration-none">Registrasi Akun Baru</a>
                            <br>
                            <a href="index.php" class="small text-muted text-decoration-none d-block mt-3"><i class="fa-solid fa-arrow-left me-1"></i>Kembali ke Beranda</a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
