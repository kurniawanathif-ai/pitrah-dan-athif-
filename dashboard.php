<?php
// ==========================================
// DASHBOARD.PHP - PANEL UTAMA PENGGUNA (ROLE DYNAMIC)
// ==========================================
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$displayName = $_SESSION['nama'];

// Initialize data arrays depending on role
$profile = [];
$schedule = [];
$grades = [];
$attendance = [];
$teachingCourses = [];
$adminStats = [];
$messages = [];

try {
    if ($role === 'student') {
        $nim = $_SESSION['nim'];
        
        // 1. Fetch Student Profile
        $stmtMhs = $pdo->prepare("SELECT * FROM mahasiswa WHERE nim = ?");
        $stmtMhs->execute([$nim]);
        $profile = $stmtMhs->fetch();

        // 2. Fetch Class Schedule (enrolled KRS)
        $stmtSched = $pdo->prepare("
            SELECT k.id, m.kode_mk, m.nama_mk, m.sks, m.hari, m.jam, m.ruang, d.nama AS nama_dosen 
            FROM krs k 
            JOIN mata_kuliah m ON k.kode_mk = m.kode_mk 
            LEFT JOIN dosen d ON m.nidn_dosen = d.nidn 
            WHERE k.nim = ?
            ORDER BY FIELD(m.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'), m.jam
        ");
        $stmtSched->execute([$nim]);
        $schedule = $stmtSched->fetchAll();

        // 3. Fetch Grades (KHS)
        $stmtGrades = $pdo->prepare("
            SELECT k.id, m.kode_mk, m.nama_mk, m.sks, n.nilai_tugas, n.nilai_uts, n.nilai_uas, n.nilai_akhir, n.grade 
            FROM krs k 
            JOIN mata_kuliah m ON k.kode_mk = m.kode_mk 
            LEFT JOIN nilai n ON n.krs_id = k.id 
            WHERE k.nim = ?
        ");
        $stmtGrades->execute([$nim]);
        $grades = $stmtGrades->fetchAll();

        // 4. Fetch Attendance Summary
        $stmtAtt = $pdo->prepare("
            SELECT m.kode_mk, m.nama_mk,
                   SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS hadir,
                   SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
                   SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS izin,
                   SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) AS alpa
            FROM krs k
            JOIN mata_kuliah m ON k.kode_mk = m.kode_mk
            LEFT JOIN absensi a ON a.krs_id = k.id
            WHERE k.nim = ?
            GROUP BY m.kode_mk, m.nama_mk
        ");
        $stmtAtt->execute([$nim]);
        $attendance = $stmtAtt->fetchAll();

    } elseif ($role === 'lecturer') {
        $nidn = $_SESSION['nidn'];

        // 1. Fetch teaching courses
        $stmtTeach = $pdo->prepare("SELECT * FROM mata_kuliah WHERE nidn_dosen = ? ORDER BY hari, jam");
        $stmtTeach->execute([$nidn]);
        $teachingCourses = $stmtTeach->fetchAll();

    } elseif ($role === 'admin') {
        // 1. Fetch count stats
        $adminStats['users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $adminStats['students'] = $pdo->query("SELECT COUNT(*) FROM mahasiswa")->fetchColumn();
        $adminStats['lecturers'] = $pdo->query("SELECT COUNT(*) FROM dosen")->fetchColumn();
        $adminStats['courses'] = $pdo->query("SELECT COUNT(*) FROM mata_kuliah")->fetchColumn();
        
        // 2. Fetch latest contact messages
        $stmtMsg = $pdo->query("SELECT * FROM pesan_kritik ORDER BY created_at DESC LIMIT 5");
        $messages = $stmtMsg->fetchAll();
    }
} catch (PDOException $e) {
    die("Gagal mengambil data dashboard: " . $e->getMessage());
}

// IPK helper calculation
function calculateGPA($gradesList) {
    $totalSks = 0;
    $totalPoints = 0;
    foreach ($gradesList as $g) {
        if (!$g['grade']) continue;
        $totalSks += $g['sks'];
        
        switch ($g['grade']) {
            case 'A': $points = 4.0; break;
            case 'B': $points = 3.0; break;
            case 'C': $points = 2.0; break;
            case 'D': $points = 1.0; break;
            default: $points = 0.0;
        }
        $totalPoints += ($points * $g['sks']);
    }
    return ($totalSks > 0) ? round($totalPoints / $totalSks, 2) : 0.00;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SIAKAD</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Font: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6;
        }
        .sidebar {
            background-color: #1e293b;
            color: #f8fafc;
            min-height: 100vh;
        }
        .sidebar a {
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.2s;
        }
        .sidebar a:hover, .sidebar a.active {
            color: #ffffff;
            background-color: #334155;
            border-radius: 6px;
        }
        .header-bar {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>

    <div class="container-fluid">
        <div class="row">
            
            <!-- Sidebar Navigation -->
            <nav class="col-md-3 col-lg-2 sidebar d-flex flex-column p-3 sticky-top">
                <a href="dashboard.php" class="d-flex align-items-center mb-4 me-md-auto text-white text-decoration-none">
                    <i class="fa-solid fa-graduation-cap text-warning fs-3 me-2"></i>
                    <span class="fs-4 fw-bold">SIAKAD</span>
                </a>
                <hr>
                <ul class="nav nav-pills flex-column mb-auto gap-1">
                    <li>
                        <a href="dashboard.php" class="nav-link text-white active">
                            <i class="fa-solid fa-gauge me-2"></i>Dashboard
                        </a>
                    </li>
                    <?php if ($role === 'student'): ?>
                        <li>
                            <a href="krs.php" class="nav-link">
                                <i class="fa-solid fa-file-signature me-2"></i>Rencana Studi (KRS)
                            </a>
                        </li>
                        <li>
                            <a href="cetak_krs.php" target="_blank" class="nav-link">
                                <i class="fa-solid fa-print me-2"></i>Cetak KRS
                            </a>
                        </li>
                        <li>
                            <a href="cetak_khs.php" target="_blank" class="nav-link">
                                <i class="fa-solid fa-file-lines me-2"></i>Cetak KHS
                            </a>
                        </li>
                    <?php elseif ($role === 'lecturer'): ?>
                        <li>
                            <a href="input_nilai.php" class="nav-link">
                                <i class="fa-solid fa-pen-to-square me-2"></i>Input Nilai
                            </a>
                        </li>
                        <li>
                            <a href="input_absensi.php" class="nav-link">
                                <i class="fa-solid fa-clipboard-user me-2"></i>Input Absensi
                            </a>
                        </li>
                    <?php elseif ($role === 'admin'): ?>
                        <li>
                            <a href="admin_manajemen.php" class="nav-link">
                                <i class="fa-solid fa-database me-2"></i>Manajemen Data
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                <hr>
                <div class="d-flex flex-column gap-2">
                    <div class="small text-muted"><i class="fa-solid fa-user me-1 text-warning"></i><?php echo htmlspecialchars($displayName); ?></div>
                    <div class="badge bg-secondary text-uppercase mb-2"><?php echo $role; ?></div>
                    <a href="logout.php" class="btn btn-danger btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i>Keluar</a>
                </div>
            </nav>

            <!-- Main Content Area -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                
                <!-- Top Header Bar -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom header-bar p-3 rounded shadow-sm">
                    <h1 class="h3 fw-bold text-dark mb-0">Selamat Datang, <?php echo htmlspecialchars($displayName); ?>!</h1>
                    <div class="text-muted small">
                        <i class="fa-regular fa-calendar-days me-1"></i>Hari ini: <?php echo date('d F Y'); ?>
                    </div>
                </div>

                <!-- ===================================================
                     STUDENT VIEW
                     =================================================== -->
                <?php if ($role === 'student'): ?>
                    
                    <!-- Stats widgets -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm bg-primary text-white p-3">
                                <h6 class="small text-uppercase opacity-75">NIM Mahasiswa</h6>
                                <h3 class="fw-bold"><?php echo htmlspecialchars($profile['nim']); ?></h3>
                                <p class="small mb-0 mt-2"><i class="fa-solid fa-building-columns me-1"></i>Prodi: <?php echo htmlspecialchars($profile['prodi']); ?></p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm bg-success text-white p-3">
                                <h6 class="small text-uppercase opacity-75">Mata Kuliah Diambil</h6>
                                <h3 class="fw-bold"><?php echo count($schedule); ?> MK</h3>
                                <p class="small mb-0 mt-2"><i class="fa-solid fa-graduation-cap me-1"></i>Total SKS: <?php 
                                    $totSks = 0;
                                    foreach ($schedule as $s) $totSks += $s['sks'];
                                    echo $totSks;
                                ?> SKS</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm bg-warning text-dark p-3">
                                <h6 class="small text-uppercase opacity-75">Indeks Prestasi Kumulatif (IPK)</h6>
                                <h3 class="fw-bold"><?php echo number_format(calculateGPA($grades), 2); ?></h3>
                                <p class="small mb-0 mt-2"><i class="fa-solid fa-award me-1"></i>Status: Aktif</p>
                            </div>
                        </div>
                    </div>

                    <!-- Profile / Detail section -->
                    <div class="row g-4 mb-4">
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm p-4 h-100">
                                <h3 class="h5 fw-bold text-primary mb-3 border-bottom pb-2"><i class="fa-solid fa-address-card me-2"></i>Profil Mahasiswa</h3>
                                <table class="table table-borderless small mb-0">
                                    <tr>
                                        <th class="ps-0 text-muted" style="width: 35%;">Nama Lengkap</th>
                                        <td class="fw-semibold text-dark"><?php echo htmlspecialchars($profile['nama']); ?></td>
                                    </tr>
                                    <tr>
                                        <th class="ps-0 text-muted">NIM</th>
                                        <td class="fw-semibold text-dark"><?php echo htmlspecialchars($profile['nim']); ?></td>
                                    </tr>
                                    <tr>
                                        <th class="ps-0 text-muted">Program Studi</th>
                                        <td class="fw-semibold text-dark"><?php echo htmlspecialchars($profile['prodi']); ?></td>
                                    </tr>
                                    <tr>
                                        <th class="ps-0 text-muted">Angkatan</th>
                                        <td class="fw-semibold text-dark"><?php echo htmlspecialchars($profile['angkatan']); ?></td>
                                    </tr>
                                    <tr>
                                        <th class="ps-0 text-muted">Email Kampus</th>
                                        <td class="fw-semibold text-dark"><?php echo htmlspecialchars($profile['email']); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Attendance Summary -->
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm p-4 h-100">
                                <h3 class="h5 fw-bold text-primary mb-3 border-bottom pb-2"><i class="fa-solid fa-clipboard-user me-2"></i>Ringkasan Absensi</h3>
                                <div class="table-responsive">
                                    <table class="table table-sm table-striped small mb-0">
                                        <thead>
                                            <tr>
                                                <th>Kode</th>
                                                <th>Nama MK</th>
                                                <th class="text-center text-success">H</th>
                                                <th class="text-center text-primary">S</th>
                                                <th class="text-center text-warning">I</th>
                                                <th class="text-center text-danger">A</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($attendance)): ?>
                                                <tr><td colspan="6" class="text-center text-muted py-2">Belum ada data absensi.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($attendance as $att): ?>
                                                    <tr>
                                                        <td><code><?php echo htmlspecialchars($att['kode_mk']); ?></code></td>
                                                        <td><?php echo htmlspecialchars($att['nama_mk']); ?></td>
                                                        <td class="text-center font-monospace fw-bold text-success"><?php echo $att['hadir']; ?></td>
                                                        <td class="text-center font-monospace fw-bold text-primary"><?php echo $att['sakit']; ?></td>
                                                        <td class="text-center font-monospace fw-bold text-warning"><?php echo $att['izin']; ?></td>
                                                        <td class="text-center font-monospace fw-bold text-danger"><?php echo $att['alpa']; ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Course Schedule -->
                    <div class="card border-0 shadow-sm p-4 mb-4">
                        <h3 class="h5 fw-bold text-primary mb-3 border-bottom pb-2"><i class="fa-solid fa-calendar-days me-2"></i>Jadwal Kuliah Semester Ini</h3>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle small mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Hari</th>
                                        <th>Jam</th>
                                        <th>Kode MK</th>
                                        <th>Nama Mata Kuliah</th>
                                        <th class="text-center">SKS</th>
                                        <th>Ruang</th>
                                        <th>Dosen Pengampu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($schedule)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-3">Belum mengambil KRS. Silakan hubungi bagian pengisian KRS.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($schedule as $row): ?>
                                            <tr>
                                                <td class="fw-bold"><?php echo htmlspecialchars($row['hari']); ?></td>
                                                <td class="font-monospace"><?php echo date('H:i', strtotime($row['jam'])); ?></td>
                                                <td><code><?php echo htmlspecialchars($row['kode_mk']); ?></code></td>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($row['nama_mk']); ?></td>
                                                <td class="text-center"><?php echo $row['sks']; ?></td>
                                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['ruang']); ?></span></td>
                                                <td><?php echo htmlspecialchars($row['nama_dosen'] ?? 'Belum Ditentukan'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Grades Card -->
                    <div class="card border-0 shadow-sm p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                            <h3 class="h5 fw-bold text-primary mb-0"><i class="fa-solid fa-file-invoice me-2"></i>Kartu Hasil Studi (KHS)</h3>
                            <a href="cetak_khs.php" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-print me-1"></i>Cetak KHS</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle small mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Kode MK</th>
                                        <th>Nama Mata Kuliah</th>
                                        <th class="text-center">SKS</th>
                                        <th class="text-center">Tugas</th>
                                        <th class="text-center">UTS</th>
                                        <th class="text-center">UAS</th>
                                        <th class="text-center">Nilai Akhir</th>
                                        <th class="text-center">Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($grades)): ?>
                                        <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada data nilai tersedia.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($grades as $row): ?>
                                            <tr>
                                                <td><code><?php echo htmlspecialchars($row['kode_mk']); ?></code></td>
                                                <td><?php echo htmlspecialchars($row['nama_mk']); ?></td>
                                                <td class="text-center"><?php echo $row['sks']; ?></td>
                                                <td class="text-center font-monospace"><?php echo $row['nilai_tugas'] ?? '-'; ?></td>
                                                <td class="text-center font-monospace"><?php echo $row['nilai_uts'] ?? '-'; ?></td>
                                                <td class="text-center font-monospace"><?php echo $row['nilai_uas'] ?? '-'; ?></td>
                                                <td class="text-center font-monospace fw-bold text-primary"><?php echo $row['nilai_akhir'] ?? '-'; ?></td>
                                                <td class="text-center fw-bold text-uppercase">
                                                    <span class="badge <?php 
                                                        if ($row['grade'] == 'A') echo 'bg-success';
                                                        elseif (in_array($row['grade'], ['B', 'C'])) echo 'bg-warning text-dark';
                                                        else echo 'bg-danger';
                                                    ?>"><?php echo $row['grade'] ?? '-'; ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>


                <!-- ===================================================
                     LECTURER VIEW
                     =================================================== -->
                <?php elseif ($role === 'lecturer'): ?>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm bg-primary text-white p-3 h-100">
                                <h6 class="small text-uppercase opacity-75">NIDN Dosen</h6>
                                <h3 class="fw-bold"><?php echo htmlspecialchars($_SESSION['nidn']); ?></h3>
                                <p class="small mb-0 mt-2"><i class="fa-solid fa-envelope me-1"></i>Email: <?php 
                                    // fetch lecturers email
                                    $stmtE = $pdo->prepare("SELECT email, bidang_keahlian FROM dosen WHERE nidn = ?");
                                    $stmtE->execute([$_SESSION['nidn']]);
                                    $dInfo = $stmtE->fetch();
                                    echo htmlspecialchars($dInfo['email'] ?? '');
                                ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm bg-success text-white p-3 h-100">
                                <h6 class="small text-uppercase opacity-75">Bidang Keahlian</h6>
                                <h3 class="fw-bold fs-4"><?php echo htmlspecialchars($dInfo['bidang_keahlian'] ?? ''); ?></h3>
                                <p class="small mb-0 mt-2"><i class="fa-solid fa-book-open me-1"></i>Total Kelas Diampu: <?php echo count($teachingCourses); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Teaching Schedule -->
                    <div class="card border-0 shadow-sm p-4 mb-4">
                        <h3 class="h5 fw-bold text-primary mb-3 border-bottom pb-2"><i class="fa-solid fa-chalkboard-user me-2"></i>Jadwal Mengajar Anda</h3>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle small mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Hari</th>
                                        <th>Jam</th>
                                        <th>Kode MK</th>
                                        <th>Nama Mata Kuliah</th>
                                        <th class="text-center">SKS</th>
                                        <th>Ruang Kelas</th>
                                        <th class="text-center">Jumlah Mahasiswa</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($teachingCourses)): ?>
                                        <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada jadwal mengajar pada semester ini.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($teachingCourses as $row): ?>
                                            <tr>
                                                <td class="fw-bold"><?php echo htmlspecialchars($row['hari']); ?></td>
                                                <td class="font-monospace"><?php echo date('H:i', strtotime($row['jam'])); ?></td>
                                                <td><code><?php echo htmlspecialchars($row['kode_mk']); ?></code></td>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($row['nama_mk']); ?></td>
                                                <td class="text-center"><?php echo $row['sks']; ?></td>
                                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['ruang']); ?></span></td>
                                                <td class="text-center fw-bold"><?php 
                                                    // Count students registered for this MK
                                                    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM krs WHERE kode_mk = ?");
                                                    $stmtCount->execute([$row['kode_mk']]);
                                                    echo $stmtCount->fetchColumn();
                                                ?></td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="input_nilai.php?kode_mk=<?php echo $row['kode_mk']; ?>" class="btn btn-sm btn-primary">
                                                            <i class="fa-solid fa-pen-to-square"></i> Nilai
                                                        </a>
                                                        <a href="input_absensi.php?kode_mk=<?php echo $row['kode_mk']; ?>" class="btn btn-sm btn-success">
                                                            <i class="fa-solid fa-clipboard-user"></i> Absen
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>


                <!-- ===================================================
                     ADMIN VIEW
                     =================================================== -->
                <?php elseif ($role === 'admin'): ?>
                    
                    <!-- Stats row -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-lg-3">
                            <div class="card border-0 shadow-sm p-3 bg-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="small text-muted text-uppercase mb-1">Total Mahasiswa</h6>
                                        <h3 class="fw-bold mb-0 text-primary"><?php echo $adminStats['students']; ?></h3>
                                    </div>
                                    <span class="bg-primary-subtle text-primary rounded p-3"><i class="fa-solid fa-user-graduate fs-4"></i></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card border-0 shadow-sm p-3 bg-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="small text-muted text-uppercase mb-1">Total Dosen</h6>
                                        <h3 class="fw-bold mb-0 text-success"><?php echo $adminStats['lecturers']; ?></h3>
                                    </div>
                                    <span class="bg-success-subtle text-success rounded p-3"><i class="fa-solid fa-chalkboard-user fs-4"></i></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card border-0 shadow-sm p-3 bg-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="small text-muted text-uppercase mb-1">Mata Kuliah</h6>
                                        <h3 class="fw-bold mb-0 text-warning"><?php echo $adminStats['courses']; ?></h3>
                                    </div>
                                    <span class="bg-warning-subtle text-warning rounded p-3"><i class="fa-solid fa-book fs-4"></i></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card border-0 shadow-sm p-3 bg-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="small text-muted text-uppercase mb-1">Total User</h6>
                                        <h3 class="fw-bold mb-0 text-danger"><?php echo $adminStats['users']; ?></h3>
                                    </div>
                                    <span class="bg-danger-subtle text-danger rounded p-3"><i class="fa-solid fa-users-gear fs-4"></i></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Latest feedback messages -->
                    <div class="card border-0 shadow-sm p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                            <h3 class="h5 fw-bold text-primary mb-0"><i class="fa-solid fa-comment-dots me-2"></i>Kritik & Saran Pengunjung</h3>
                            <a href="admin_manajemen.php" class="btn btn-sm btn-primary"><i class="fa-solid fa-gear me-1"></i>Manajemen Data Master</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle small mb-0">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Nama</th>
                                        <th>Email</th>
                                        <th>Subjek</th>
                                        <th>Isi Pesan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($messages)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada kritik dan saran masuk.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($messages as $msg): ?>
                                            <tr>
                                                <td class="font-monospace"><?php echo date('d-m-Y H:i', strtotime($msg['created_at'])); ?></td>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($msg['nama']); ?></td>
                                                <td><?php echo htmlspecialchars($msg['email']); ?></td>
                                                <td class="fw-bold"><?php echo htmlspecialchars($msg['subjek']); ?></td>
                                                <td><?php echo nl2br(htmlspecialchars($msg['pesan'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php endif; ?>

            </main>

        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
