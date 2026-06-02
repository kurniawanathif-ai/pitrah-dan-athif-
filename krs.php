<?php
// ==========================================
// KRS.PHP - MANAJEMEN KARTU RENCANA STUDI MAHASISWA
// ==========================================
require_once 'config.php';

// Auth Guard: Only students allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$nim = $_SESSION['nim'];
$displayName = $_SESSION['nama'];
$message = '';
$msgClass = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['enroll'])) {
        $kodeMk = $_POST['kode_mk'];
        
        // 1. Check SKS limit
        try {
            // Get SKS of target course
            $stmtMk = $pdo->prepare("SELECT sks FROM mata_kuliah WHERE kode_mk = ?");
            $stmtMk->execute([$kodeMk]);
            $targetSks = $stmtMk->fetchColumn();

            // Get current SKS total enrolled
            $stmtCurrent = $pdo->prepare("
                SELECT SUM(m.sks) FROM krs k 
                JOIN mata_kuliah m ON k.kode_mk = m.kode_mk 
                WHERE k.nim = ?
            ");
            $stmtCurrent->execute([$nim]);
            $currentSks = $stmtCurrent->fetchColumn() ?: 0;

            if ($currentSks + $targetSks > 24) {
                $message = "Gagal mengambil mata kuliah! Batas pengisian SKS maksimal adalah 24 SKS (Saat ini: {$currentSks} SKS, MK target: {$targetSks} SKS).";
                $msgClass = "alert-danger";
            } else {
                // Enroll
                $pdo->beginTransaction();
                
                $stmtInsertKrs = $pdo->prepare("INSERT INTO krs (nim, kode_mk) VALUES (?, ?)");
                $stmtInsertKrs->execute([$nim, $kodeMk]);
                $krsId = $pdo->lastInsertId();

                // Create empty grade row for this KRS
                $stmtInsertNilai = $pdo->prepare("INSERT INTO nilai (krs_id) VALUES (?)");
                $stmtInsertNilai->execute([$krsId]);

                $pdo->commit();

                $message = "Mata kuliah berhasil ditambahkan ke Rencana Studi Anda.";
                $msgClass = "alert-success";
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "Gagal memproses pengisian KRS: " . $e->getMessage();
            $msgClass = "alert-danger";
        }
    }
    
    if (isset($_POST['drop'])) {
        $krsId = $_POST['krs_id'];
        
        try {
            // Drop KRS row (grades and attendance cascade delete automatically via MySQL constraints)
            $stmtDrop = $pdo->prepare("DELETE FROM krs WHERE id = ? AND nim = ?");
            $stmtDrop->execute([$krsId, $nim]);

            $message = "Mata kuliah berhasil dihapus dari Rencana Studi Anda.";
            $msgClass = "alert-success";
        } catch (PDOException $e) {
            $message = "Gagal menghapus mata kuliah: " . $e->getMessage();
            $msgClass = "alert-danger";
        }
    }
}

// Fetch current enrolled courses
try {
    $stmtEnrolled = $pdo->prepare("
        SELECT k.id AS krs_id, m.kode_mk, m.nama_mk, m.sks, m.hari, m.jam, m.ruang, d.nama AS nama_dosen
        FROM krs k
        JOIN mata_kuliah m ON k.kode_mk = m.kode_mk
        LEFT JOIN dosen d ON m.nidn_dosen = d.nidn
        WHERE k.nim = ?
        ORDER BY FIELD(m.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'), m.jam
    ");
    $stmtEnrolled->execute([$nim]);
    $enrolled = $stmtEnrolled->fetchAll();
    
    // Calculate total enrolled SKS
    $totalSks = 0;
    foreach ($enrolled as $e) {
        $totalSks += $e['sks'];
    }

    // Fetch available courses (excluding already enrolled)
    $enrolledCodes = array_map(function($e) { return $e['kode_mk']; }, $enrolled);
    
    if (empty($enrolledCodes)) {
        $stmtAvail = $pdo->query("
            SELECT m.*, d.nama AS nama_dosen 
            FROM mata_kuliah m 
            LEFT JOIN dosen d ON m.nidn_dosen = d.nidn 
            ORDER BY m.hari, m.jam
        ");
    } else {
        // Prepare IN clause safely
        $placeholders = implode(',', array_fill(0, count($enrolledCodes), '?'));
        $stmtAvail = $pdo->prepare("
            SELECT m.*, d.nama AS nama_dosen 
            FROM mata_kuliah m 
            LEFT JOIN dosen d ON m.nidn_dosen = d.nidn 
            WHERE m.kode_mk NOT IN ($placeholders)
            ORDER BY m.hari, m.jam
        ");
        $stmtAvail->execute($enrolledCodes);
    }
    $available = $stmtAvail->fetchAll();

} catch (PDOException $e) {
    die("Koneksi Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KRS Mahasiswa - SIAKAD</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .sidebar { background-color: #1e293b; color: #f8fafc; min-height: 100vh; }
        .sidebar a { color: #cbd5e1; text-decoration: none; transition: all 0.2s; }
        .sidebar a:hover, .sidebar a.active { color: #ffffff; background-color: #334155; border-radius: 6px; }
        .header-bar { background-color: #ffffff; border-bottom: 1px solid #e2e8f0; }
    </style>
</head>
<body>

    <div class="container-fluid">
        <div class="row">
            
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 sidebar d-flex flex-column p-3 sticky-top">
                <a href="dashboard.php" class="d-flex align-items-center mb-4 me-md-auto text-white text-decoration-none">
                    <i class="fa-solid fa-graduation-cap text-warning fs-3 me-2"></i>
                    <span class="fs-4 fw-bold">SIAKAD</span>
                </a>
                <hr>
                <ul class="nav nav-pills flex-column mb-auto gap-1">
                    <li><a href="dashboard.php" class="nav-link text-white"><i class="fa-solid fa-gauge me-2"></i>Dashboard</a></li>
                    <li><a href="krs.php" class="nav-link active"><i class="fa-solid fa-file-signature me-2"></i>Rencana Studi (KRS)</a></li>
                    <li><a href="cetak_krs.php" target="_blank" class="nav-link text-white"><i class="fa-solid fa-print me-2"></i>Cetak KRS</a></li>
                    <li><a href="cetak_khs.php" target="_blank" class="nav-link text-white"><i class="fa-solid fa-file-lines me-2"></i>Cetak KHS</a></li>
                </ul>
                <hr>
                <div class="d-flex flex-column gap-2">
                    <div class="small text-muted"><i class="fa-solid fa-user me-1 text-warning"></i><?php echo htmlspecialchars($displayName); ?></div>
                    <div class="badge bg-secondary text-uppercase mb-2">STUDENT</div>
                    <a href="logout.php" class="btn btn-danger btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i>Keluar</a>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom header-bar p-3 rounded shadow-sm">
                    <h1 class="h3 fw-bold text-dark mb-0">Kartu Rencana Studi (KRS)</h1>
                    <a href="dashboard.php" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Kembali</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert <?php echo $msgClass; ?> alert-dismissible fade show" role="alert">
                        <i class="fa-solid <?php echo ($msgClass === 'alert-success') ? 'fa-circle-check' : 'fa-circle-exclamation'; ?> me-2"></i>
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Progress SKS Bar -->
                <div class="card border-0 shadow-sm p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold text-dark">Beban SKS Diambil</span>
                        <span class="fw-bold text-primary"><?php echo $totalSks; ?> / 24 SKS</span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar <?php echo ($totalSks > 20) ? 'bg-danger' : 'bg-primary'; ?>" role="progressbar" style="width: <?php echo ($totalSks / 24) * 100; ?>%"></div>
                    </div>
                </div>

                <!-- 1. Enrolled Courses -->
                <div class="card border-0 shadow-sm p-4 mb-4">
                    <h3 class="h5 fw-bold text-success mb-3 border-bottom pb-2"><i class="fa-solid fa-square-check me-2"></i>Mata Kuliah Terpilih</h3>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-success">
                                <tr>
                                    <th>Hari</th>
                                    <th>Jam</th>
                                    <th>Kode MK</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th class="text-center">SKS</th>
                                    <th>Ruang</th>
                                    <th>Dosen</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($enrolled)): ?>
                                    <tr><td colspan="8" class="text-center text-muted py-3">Rencana Studi Anda kosong. Harap ambil mata kuliah di bawah.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($enrolled as $eRow): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo htmlspecialchars($eRow['hari']); ?></td>
                                            <td class="font-monospace"><?php echo date('H:i', strtotime($eRow['jam'])); ?></td>
                                            <td><code><?php echo htmlspecialchars($eRow['kode_mk']); ?></code></td>
                                            <td class="fw-semibold"><?php echo htmlspecialchars($eRow['nama_mk']); ?></td>
                                            <td class="text-center"><?php echo $eRow['sks']; ?></td>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($eRow['ruang']); ?></span></td>
                                            <td><?php echo htmlspecialchars($eRow['nama_dosen'] ?? 'Belum ditentukan'); ?></td>
                                            <td class="text-center">
                                                <form action="krs.php" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan mata kuliah ini?');">
                                                    <input type="hidden" name="krs_id" value="<?php echo $eRow['krs_id']; ?>">
                                                    <button type="submit" name="drop" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash-can"></i> Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Available Courses to Enroll -->
                <div class="card border-0 shadow-sm p-4">
                    <h3 class="h5 fw-bold text-primary mb-3 border-bottom pb-2"><i class="fa-solid fa-list-check me-2"></i>Daftar Mata Kuliah Ditawarkan</h3>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-primary">
                                <tr>
                                    <th>Hari</th>
                                    <th>Jam</th>
                                    <th>Kode MK</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th class="text-center">SKS</th>
                                    <th>Ruang</th>
                                    <th>Dosen</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($available)): ?>
                                    <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada mata kuliah baru yang dapat ditawarkan (Semua mata kuliah telah diambil).</td></tr>
                                <?php else: ?>
                                    <?php foreach ($available as $aRow): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo htmlspecialchars($aRow['hari']); ?></td>
                                            <td class="font-monospace"><?php echo date('H:i', strtotime($aRow['jam'])); ?></td>
                                            <td><code><?php echo htmlspecialchars($aRow['kode_mk']); ?></code></td>
                                            <td class="fw-semibold"><?php echo htmlspecialchars($aRow['nama_mk']); ?></td>
                                            <td class="text-center"><?php echo $aRow['sks']; ?></td>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($aRow['ruang']); ?></span></td>
                                            <td><?php echo htmlspecialchars($aRow['nama_dosen'] ?? 'Belum ditentukan'); ?></td>
                                            <td class="text-center">
                                                <form action="krs.php" method="POST">
                                                    <input type="hidden" name="kode_mk" value="<?php echo $aRow['kode_mk']; ?>">
                                                    <button type="submit" name="enroll" class="btn btn-sm btn-primary" <?php echo ($totalSks >= 24) ? 'disabled' : ''; ?>><i class="fa-solid fa-plus me-1"></i> Ambil</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
            
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
