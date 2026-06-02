<?php
// ==========================================
// INDEX.PHP - LANDING PAGE & BERANDA UTAMA
// ==========================================
require_once 'config.php';

// Handle Kritik & Saran Form Submission
$message = '';
$msgClass = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $nama = htmlspecialchars(trim($_POST['nama']));
    $email = htmlspecialchars(trim($_POST['email']));
    $subjek = htmlspecialchars(trim($_POST['subjek']));
    $pesan = htmlspecialchars(trim($_POST['pesan']));

    if (!empty($nama) && !empty($email) && !empty($subjek) && !empty($pesan)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO pesan_kritik (nama, email, subjek, pesan) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nama, $email, $subjek, $pesan]);
            $message = "Terima kasih! Kritik dan saran Anda berhasil dikirim.";
            $msgClass = "alert-success";
        } catch (PDOException $e) {
            $message = "Terjadi kesalahan: " . $e->getMessage();
            $msgClass = "alert-danger";
        }
    } else {
        $message = "Semua kolom kritik dan saran wajib diisi.";
        $msgClass = "alert-warning";
    }
}

// Fetch Announcements
try {
    $stmtAnn = $pdo->query("SELECT * FROM pengumuman ORDER BY tanggal DESC LIMIT 5");
    $announcements = $stmtAnn->fetchAll();
} catch (PDOException $e) {
    $announcements = [];
}

// Fetch News
try {
    $stmtNews = $pdo->query("SELECT * FROM berita ORDER BY tanggal DESC LIMIT 3");
    $newsList = $stmtNews->fetchAll();
} catch (PDOException $e) {
    $newsList = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIAKAD - Portal Informasi Akademik Mahasiswa</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Font: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }
        .hero-section {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 80px 0;
            border-bottom: 5px solid #ffc107;
        }
        .announcement-card {
            border-left: 4px solid #0d6efd;
            transition: transform 0.2s;
        }
        .announcement-card:hover {
            transform: translateX(5px);
        }
        .news-card img {
            height: 200px;
            object-fit: cover;
        }
        .contact-info {
            background-color: #212529;
            color: #adb5bd;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fa-solid fa-graduation-cap me-2 text-warning"></i>SIAKAD PORTAL
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="#home"><i class="fa-solid fa-house me-1"></i>Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#announcements"><i class="fa-solid fa-bullhorn me-1"></i>Pengumuman</a></li>
                    <li class="nav-item"><a class="nav-link" href="#news"><i class="fa-solid fa-newspaper me-1"></i>Berita</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact"><i class="fa-solid fa-address-book me-1"></i>Hubungi Kami</a></li>
                </ul>
                <div class="d-flex gap-2">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="dashboard.php" class="btn btn-warning fw-semibold"><i class="fa-solid fa-gauge me-1"></i>Dashboard</a>
                        <a href="logout.php" class="btn btn-outline-light"><i class="fa-solid fa-right-from-bracket me-1"></i>Keluar</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-light"><i class="fa-solid fa-right-to-bracket me-1"></i>Masuk</a>
                        <a href="register.php" class="btn btn-warning fw-semibold"><i class="fa-solid fa-user-plus me-1"></i>Registrasi</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section text-center text-md-start" id="home">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-7">
                    <h1 class="display-4 fw-bold mb-3">Selamat Datang di SIAKAD</h1>
                    <p class="lead mb-4">Sistem Informasi Akademik Mahasiswa terpadu untuk kemudahan registrasi mata kuliah, pemantauan nilai akademik, absensi, dan interaksi dengan dosen pembimbing.</p>
                    <div class="d-flex gap-3 justify-content-center justify-content-md-start">
                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <a href="login.php" class="btn btn-warning btn-lg fw-semibold px-4 shadow">Masuk Portal</a>
                            <a href="register.php" class="btn btn-outline-light btn-lg px-4">Daftar Akun Baru</a>
                        <?php else: ?>
                            <a href="dashboard.php" class="btn btn-warning btn-lg fw-semibold px-4 shadow">Masuk Dashboard</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-5 text-center d-none d-md-block">
                    <i class="fa-solid fa-university text-warning" style="font-size: 15rem; filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Container -->
    <main class="container my-5">
        
        <!-- Alerts if contact submitted -->
        <?php if ($message): ?>
            <div class="alert <?php echo $msgClass; ?> alert-dismissible fade show" role="alert">
                <i class="fa-solid <?php echo ($msgClass === 'alert-success') ? 'fa-circle-check' : 'fa-circle-exclamation'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            
            <!-- Left Side: Announcements -->
            <div class="col-lg-7" id="announcements">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h2 class="h3 fw-bold mb-4 text-primary border-bottom pb-2">
                        <i class="fa-solid fa-bullhorn text-warning me-2"></i>Pengumuman Terbaru
                    </h2>
                    <?php if (empty($announcements)): ?>
                        <p class="text-muted">Tidak ada pengumuman terbaru saat ini.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($announcements as $ann): ?>
                                <div class="card announcement-card bg-light border-0 p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge bg-primary text-uppercase"><?php echo htmlspecialchars($ann['kategori']); ?></span>
                                        <small class="text-muted"><i class="fa-regular fa-calendar-days me-1"></i><?php echo date('d-m-Y', strtotime($ann['tanggal'])); ?></small>
                                    </div>
                                    <h4 class="h6 fw-bold text-dark"><?php echo htmlspecialchars($ann['judul']); ?></h4>
                                    <p class="small text-muted mb-0"><?php echo nl2br(htmlspecialchars($ann['konten'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Side: Quick Stats / Campus Profile -->
            <div class="col-lg-5">
                <div class="card border-0 bg-primary text-white p-4 shadow-sm mb-4">
                    <h3 class="h4 fw-bold mb-3"><i class="fa-solid fa-circle-info me-2 text-warning"></i>Informasi Kampus</h3>
                    <p class="small">SIAKAD mempermudah pengelolaan data akademik antara administrasi, dosen, dan mahasiswa secara real-time. Hubungi admin jika terjadi kesalahan registrasi KRS.</p>
                    <div class="row text-center mt-3 g-2">
                        <div class="col-4">
                            <div class="bg-white text-dark rounded py-2 shadow-sm">
                                <span class="fs-4 fw-bold text-primary">3</span>
                                <p class="small text-muted mb-0">Prodi</p>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-white text-dark rounded py-2 shadow-sm">
                                <span class="fs-4 fw-bold text-primary">2</span>
                                <p class="small text-muted mb-0">Dosen</p>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-white text-dark rounded py-2 shadow-sm">
                                <span class="fs-4 fw-bold text-primary">3</span>
                                <p class="small text-muted mb-0">Mahasiswa</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm p-4">
                    <h3 class="h4 fw-bold mb-3 text-dark border-bottom pb-2"><i class="fa-solid fa-shield-halved me-2 text-success"></i>Akses Cepat</h3>
                    <div class="list-group list-group-flush">
                        <a href="login.php?role=student" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-user-graduate text-primary me-2"></i>Portal Mahasiswa</span>
                            <span class="badge bg-secondary rounded-pill">Login</span>
                        </a>
                        <a href="login.php?role=lecturer" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-chalkboard-user text-success me-2"></i>Portal Dosen</span>
                            <span class="badge bg-secondary rounded-pill">Login</span>
                        </a>
                        <a href="login.php?role=admin" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-user-tie text-danger me-2"></i>Portal Admin</span>
                            <span class="badge bg-secondary rounded-pill">Login</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        <!-- Section: News -->
        <section class="my-5" id="news">
            <h2 class="h3 fw-bold mb-4 text-primary text-center">
                <i class="fa-solid fa-newspaper text-warning me-2"></i>Berita Terkini Kampus
            </h2>
            <div class="row g-4">
                <?php if (empty($newsList)): ?>
                    <p class="text-center text-muted">Tidak ada berita terbaru saat ini.</p>
                <?php else: ?>
                    <?php foreach ($newsList as $news): ?>
                        <div class="col-md-4">
                            <div class="card news-card border-0 shadow-sm h-100">
                                <div class="bg-secondary text-white text-center py-5">
                                    <i class="fa-solid fa-image fa-3x opacity-50"></i>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-muted"><i class="fa-regular fa-calendar-days me-1"></i><?php echo date('d-m-Y', strtotime($news['tanggal'])); ?></small>
                                    </div>
                                    <h5 class="card-title fw-bold text-dark"><?php echo htmlspecialchars($news['judul']); ?></h5>
                                    <p class="card-text text-muted small"><?php echo htmlspecialchars($news['ringkasan']); ?></p>
                                </div>
                                <div class="card-footer bg-transparent border-0 pt-0 pb-3">
                                    <button class="btn btn-outline-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#newsModal<?php echo $news['id']; ?>">Baca Selengkapnya</button>
                                </div>
                            </div>
                        </div>

                        <!-- Modal for news content -->
                        <div class="modal fade" id="newsModal<?php echo $news['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold" id="exampleModalLabel"><?php echo htmlspecialchars($news['judul']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="text-muted small mb-3"><i class="fa-regular fa-calendar-days me-1"></i>Diterbitkan pada <?php echo date('d F Y', strtotime($news['tanggal'])); ?></p>
                                        <p class="lead fw-semibold mb-4"><?php echo htmlspecialchars($news['ringkasan']); ?></p>
                                        <p><?php echo nl2br(htmlspecialchars($news['konten'])); ?></p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Section: Contact / Kritik & Saran -->
        <section class="card border-0 shadow-sm p-4 p-md-5 my-5" id="contact">
            <div class="row g-4">
                <div class="col-lg-5">
                    <h2 class="h3 fw-bold mb-4 text-primary"><i class="fa-solid fa-address-book text-warning me-2"></i>Informasi Kontak</h2>
                    <p class="text-muted">Untuk bantuan teknis penggunaan sistem informasi akademik, silakan hubungi bagian kemahasiswaan atau langsung berkunjung ke sekretariat kampus.</p>
                    <hr class="my-4">
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex align-items-center">
                            <span class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px;">
                                <i class="fa-solid fa-map-location-dot"></i>
                            </span>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">Alamat Kampus</h6>
                                <p class="small text-muted mb-0">Jl. Raya Kampus Bukit, Badung, Bali</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px;">
                                <i class="fa-solid fa-phone"></i>
                            </span>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">Telepon / Fax</h6>
                                <p class="small text-muted mb-0">(0361) 701954 / 701955</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px;">
                                <i class="fa-solid fa-envelope"></i>
                            </span>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">E-mail Resmi</h6>
                                <p class="small text-muted mb-0">info@siakad-kampus.ac.id</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7 border-start ps-lg-5">
                    <h2 class="h3 fw-bold mb-4 text-primary"><i class="fa-solid fa-comment-dots text-warning me-2"></i>Kritik & Saran</h2>
                    <form action="index.php#contact" method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nama" class="form-label small fw-semibold">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama" required placeholder="Masukkan nama Anda">
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label small fw-semibold">E-mail Aktif</label>
                                <input type="email" class="form-control" id="email" name="email" required placeholder="name@example.com">
                            </div>
                            <div class="col-12">
                                <label for="subjek" class="form-label small fw-semibold">Subjek Pesan</label>
                                <input type="text" class="form-control" id="subjek" name="subjek" required placeholder="Subjek pengaduan / masukan">
                            </div>
                            <div class="col-12">
                                <label for="pesan" class="form-label small fw-semibold">Pesan Anda</label>
                                <textarea class="form-control" id="pesan" name="pesan" rows="4" required placeholder="Tuliskan saran atau pengaduan secara lengkap..."></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="submit_contact" class="btn btn-primary px-4 py-2"><i class="fa-solid fa-paper-plane me-2"></i>Kirim Masukan</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="contact-info py-4 mt-5 border-top border-warning border-3">
        <div class="container text-center">
            <p class="mb-1 text-white fw-semibold">&copy; 2026 Universitas SIAKAD Terpadu. All Rights Reserved.</p>
            <p class="small text-muted mb-0">Dikembangkan secara mandiri untuk manajemen pendidikan modern Indonesia.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
