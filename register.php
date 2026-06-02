<?php
// ==========================================
// REGISTER.PHP - REGISTRASI AKUN MAHASISWA BARU
// ==========================================
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = htmlspecialchars(trim($_POST['username']));
    $password = trim($_POST['password']);
    $nim = htmlspecialchars(trim($_POST['nim']));
    $nama = htmlspecialchars(trim($_POST['nama']));
    $prodi = htmlspecialchars(trim($_POST['prodi']));
    $angkatan = htmlspecialchars(trim($_POST['angkatan']));
    $email = htmlspecialchars(trim($_POST['email']));

    if (!empty($username) && !empty($password) && !empty($nim) && !empty($nama) && !empty($prodi) && !empty($angkatan) && !empty($email)) {
        try {
            // Check if username already exists
            $stmtCheckUser = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmtCheckUser->execute([$username]);
            if ($stmtCheckUser->fetch()) {
                $error = "Username sudah terdaftar! Harap gunakan username lain.";
            } else {
                // Check if NIM already exists
                $stmtCheckNim = $pdo->prepare("SELECT nim FROM mahasiswa WHERE nim = ?");
                $stmtCheckNim->execute([$nim]);
                if ($stmtCheckNim->fetch()) {
                    $error = "NIM sudah terdaftar! Harap gunakan NIM Anda yang valid.";
                } else {
                    // Start transaction to insert both User and Mahasiswa
                    $pdo->beginTransaction();

                    // Hash password using default BCrypt algorithm
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                    // Insert into users
                    $stmtUser = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'student')");
                    $stmtUser->execute([$username, $hashedPassword]);
                    $userId = $pdo->lastInsertId();

                    // Insert into mahasiswa
                    $stmtMhs = $pdo->prepare("INSERT INTO mahasiswa (nim, user_id, nama, prodi, angkatan, email) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmtMhs->execute([$nim, $userId, $nama, $prodi, $angkatan, $email]);

                    // Commit changes
                    $pdo->commit();

                    $success = "Akun berhasil didaftarkan! Silakan masuk menggunakan username Anda.";
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Gagal registrasi: " . $e->getMessage();
        }
    } else {
        $error = "Seluruh kolom registrasi wajib diisi!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Akun - SIAKAD</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Font -->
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
            padding: 40px 0;
        }
        .register-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
            background-color: white;
            overflow: hidden;
        }
        .register-header {
            background-color: #212529;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .register-body {
            padding: 30px;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7">
                <div class="card register-card border-0">
                    <div class="register-header">
                        <h3 class="fw-bold mb-1"><i class="fa-solid fa-user-plus text-warning me-2"></i>REGISTRASI SIAKAD</h3>
                        <p class="small text-muted mb-0">Formulir pendaftaran akun mahasiswa baru</p>
                    </div>
                    <div class="register-body">

                        <?php if ($error): ?>
                            <div class="alert alert-danger d-flex align-items-center" role="alert">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                                <div><?php echo $error; ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success d-flex align-items-center" role="alert">
                                <i class="fa-solid fa-circle-check me-2"></i>
                                <div>
                                    <?php echo $success; ?>
                                    <br>
                                    <a href="login.php" class="btn btn-sm btn-primary mt-2">Menuju Halaman Login</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!$success): ?>
                            <form action="register.php" method="POST">
                                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">Informasi Akun</h5>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="username" class="form-label small fw-semibold">Username Baru</label>
                                        <input type="text" class="form-control bg-light" id="username" name="username" required placeholder="Gunakan huruf kecil/angka">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="password" class="form-label small fw-semibold">Kata Sandi Baru</label>
                                        <input type="password" class="form-control bg-light" id="password" name="password" required placeholder="Masukkan kata sandi">
                                    </div>
                                </div>

                                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">Informasi Profil Mahasiswa</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="nim" class="form-label small fw-semibold">Nomor Induk Mahasiswa (NIM)</label>
                                        <input type="text" class="form-control" id="nim" name="nim" required placeholder="Contoh: 2205551003">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nama" class="form-label small fw-semibold">Nama Lengkap</label>
                                        <input type="text" class="form-control" id="nama" name="nama" required placeholder="Sesuai ijazah resmi">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="prodi" class="form-label small fw-semibold">Program Studi</label>
                                        <select class="form-select" id="prodi" name="prodi" required>
                                            <option value="">Pilih Program Studi...</option>
                                            <option value="Informatika">Informatika</option>
                                            <option value="Sistem Informasi">Sistem Informasi</option>
                                            <option value="Teknik Elektro">Teknik Elektro</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="angkatan" class="form-label small fw-semibold">Angkatan</label>
                                        <select class="form-select" id="angkatan" name="angkatan" required>
                                            <option value="">Pilih Tahun Angkatan...</option>
                                            <option value="2022">2022</option>
                                            <option value="2023">2023</option>
                                            <option value="2024">2024</option>
                                            <option value="2025">2025</option>
                                            <option value="2026">2026</option>
                                        </select>
                                    </div>
                                    <div class="col-12 mb-4">
                                        <label for="email" class="form-label small fw-semibold">Email Aktif</label>
                                        <input type="email" class="form-control" id="email" name="email" required placeholder="name@example.com">
                                    </div>
                                </div>

                                <button type="submit" name="register" class="btn btn-warning btn-lg w-100 fw-semibold shadow"><i class="fa-solid fa-user-plus me-2"></i>Daftarkan Akun</button>
                            </form>
                        <?php endif; ?>

                        <div class="text-center mt-4 border-top pt-3">
                            <p class="small text-muted mb-1">Sudah memiliki akun terdaftar?</p>
                            <a href="login.php" class="small fw-bold text-decoration-none">Masuk Portal</a>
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
