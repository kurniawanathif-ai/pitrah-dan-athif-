<?php
// ==========================================
// INPUT_NILAI.PHP - INPUT & EDIT NILAI AKADEMIK MAHASISWA (DOSEN)
// ==========================================
require_once 'config.php';

// Auth Guard: Only lecturers allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lecturer') {
    header("Location: login.php");
    exit;
}

$nidn = $_SESSION['nidn'];
$displayName = $_SESSION['nama'];
$selectedMk = isset($_GET['kode_mk']) ? htmlspecialchars($_GET['kode_mk']) : '';
$message = '';
$msgClass = '';

// Fetch all courses taught by this lecturer to populate dropdown/list
try {
    $stmtMk = $pdo->prepare("SELECT * FROM mata_kuliah WHERE nidn_dosen = ? ORDER BY hari, jam");
    $stmtMk->execute([$nidn]);
    $myCourses = $stmtMk->fetchAll();
} catch (PDOException $e) {
    die("Error fetching teaching courses: " . $e->getMessage());
}

// Verify that the lecturer has rights to view this course
$authorized = false;
if ($selectedMk) {
    foreach ($myCourses as $course) {
        if ($course['kode_mk'] === $selectedMk) {
            $authorized = true;
            break;
        }
    }
}

// Handle grade submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_grades']) && $authorized) {
    $tugasArr = $_POST['tugas'] ?? [];
    $utsArr = $_POST['uts'] ?? [];
    $uasArr = $_POST['uas'] ?? [];
    
    try {
        $pdo->beginTransaction();
        
        $stmtUpdate = $pdo->prepare("
            UPDATE nilai 
            SET nilai_tugas = ?, nilai_uts = ?, nilai_uas = ?, nilai_akhir = ?, grade = ? 
            WHERE krs_id = ?
        ");

        foreach ($tugasArr as $krsId => $tugasVal) {
            $tugas = floatval($tugasVal);
            $uts = floatval($utsArr[$krsId]);
            $uas = floatval($uasArr[$krsId]);

            // Calculate final grade
            $akhir = ($tugas * 0.20) + ($uts * 0.30) + ($uas * 0.50);

            // Determine letter grade
            if ($akhir >= 80) $grade = 'A';
            elseif ($akhir >= 68) $grade = 'B';
            elseif ($akhir >= 56) $grade = 'C';
            elseif ($akhir >= 45) $grade = 'D';
            else $grade = 'E';

            $stmtUpdate->execute([$tugas, $uts, $uas, $akhir, $grade, $krsId]);
        }

        $pdo->commit();
        $message = "Nilai mahasiswa berhasil diperbarui.";
        $msgClass = "alert-success";
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = "Gagal memperbarui nilai: " . $e->getMessage();
        $msgClass = "alert-danger";
    }
}

// Fetch enrolled students and their grades if course is selected and authorized
$students = [];
$courseDetail = [];
if ($selectedMk && $authorized) {
    try {
        // Fetch course details
        $stmtDet = $pdo->prepare("SELECT * FROM mata_kuliah WHERE kode_mk = ?");
        $stmtDet->execute([$selectedMk]);
        $courseDetail = $stmtDet->fetch();

        // Fetch student list & grades
        $stmtStud = $pdo->prepare("
            SELECT k.id AS krs_id, m.nim, m.nama, m.prodi, n.nilai_tugas, n.nilai_uts, n.nilai_uas, n.nilai_akhir, n.grade 
            FROM krs k
            JOIN mahasiswa m ON k.nim = m.nim
            LEFT JOIN nilai n ON n.krs_id = k.id
            WHERE k.kode_mk = ?
            ORDER BY m.nim
        ");
        $stmtStud->execute([$selectedMk]);
        $students = $stmtStud->fetchAll();
    } catch (PDOException $e) {
        die("Error fetching student records: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Nilai - SIAKAD</title>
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
                    <li><a href="input_nilai.php" class="nav-link active"><i class="fa-solid fa-pen-to-square me-2"></i>Input Nilai</a></li>
                    <li><a href="input_absensi.php" class="nav-link text-white"><i class="fa-solid fa-clipboard-user me-2"></i>Input Absensi</a></li>
                </ul>
                <hr>
                <div class="d-flex flex-column gap-2">
                    <div class="small text-muted"><i class="fa-solid fa-user me-1 text-warning"></i><?php echo htmlspecialchars($displayName); ?></div>
                    <div class="badge bg-secondary text-uppercase mb-2">LECTURER</div>
                    <a href="logout.php" class="btn btn-danger btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i>Keluar</a>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom header-bar p-3 rounded shadow-sm">
                    <h1 class="h3 fw-bold text-dark mb-0">Input & Koreksi Nilai Mahasiswa</h1>
                    <a href="dashboard.php" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Kembali</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert <?php echo $msgClass; ?> alert-dismissible fade show" role="alert">
                        <i class="fa-solid <?php echo ($msgClass === 'alert-success') ? 'fa-circle-check' : 'fa-circle-exclamation'; ?> me-2"></i>
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    
                    <!-- Left: Select Course -->
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm p-4">
                            <h3 class="h5 fw-bold text-dark mb-3 border-bottom pb-2"><i class="fa-solid fa-book-bookmark me-2"></i>Pilih Mata Kuliah</h3>
                            
                            <?php if (empty($myCourses)): ?>
                                <p class="text-muted small">Anda tidak memiliki jadwal mengajar terdaftar.</p>
                            <?php else: ?>
                                <div class="list-group">
                                    <?php foreach ($myCourses as $course): ?>
                                        <a href="input_nilai.php?kode_mk=<?php echo $course['kode_mk']; ?>" 
                                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?php echo ($selectedMk === $course['kode_mk']) ? 'active' : ''; ?>">
                                            <div>
                                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($course['nama_mk']); ?></h6>
                                                <small class="<?php echo ($selectedMk === $course['kode_mk']) ? 'text-light' : 'text-muted'; ?>"><code><?php echo $course['kode_mk']; ?></code></small>
                                            </div>
                                            <span class="badge bg-secondary rounded-pill"><?php echo $course['sks']; ?> SKS</span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right: Students List & Inputs -->
                    <div class="col-md-8">
                        <?php if (!$selectedMk): ?>
                            <div class="card border-0 shadow-sm p-5 text-center">
                                <i class="fa-solid fa-square-poll-vertical text-muted fa-4x mb-3 opacity-25"></i>
                                <h4 class="fw-semibold text-muted">Silakan pilih mata kuliah di samping</h4>
                                <p class="text-muted small mb-0">Roster kelas mahasiswa dan kolom input nilai tugas/UTS/UAS akan tampil di sini.</p>
                            </div>
                        <?php elseif ($selectedMk && !$authorized): ?>
                            <div class="alert alert-danger">
                                <i class="fa-solid fa-circle-exclamation me-2"></i> Anda tidak memiliki hak akses mengajar pada mata kuliah ini.
                            </div>
                        <?php else: ?>
                            <div class="card border-0 shadow-sm p-4">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                    <div>
                                        <h3 class="h5 fw-bold text-primary mb-0"><?php echo htmlspecialchars($courseDetail['nama_mk']); ?></h3>
                                        <small class="text-muted"><code><?php echo htmlspecialchars($courseDetail['kode_mk']); ?></code> | Ruang: <?php echo htmlspecialchars($courseDetail['ruang']); ?> | SKS: <?php echo $courseDetail['sks']; ?></small>
                                    </div>
                                    <span class="badge bg-primary">Total: <?php echo count($students); ?> Mahasiswa</span>
                                </div>

                                <?php if (empty($students)): ?>
                                    <p class="text-muted text-center py-4">Belum ada mahasiswa yang mengambil mata kuliah ini di semester ini.</p>
                                <?php else: ?>
                                    <form action="input_nilai.php?kode_mk=<?php echo $selectedMk; ?>" method="POST">
                                        <div class="table-responsive mb-4">
                                            <table class="table table-hover align-middle small mb-0">
                                                <thead class="table-dark">
                                                    <tr>
                                                        <th>NIM</th>
                                                        <th>Nama Mahasiswa</th>
                                                        <th style="width: 12%;">Tugas (20%)</th>
                                                        <th style="width: 12%;">UTS (30%)</th>
                                                        <th style="width: 12%;">UAS (50%)</th>
                                                        <th class="text-center">Akhir</th>
                                                        <th class="text-center">Grade</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($students as $stud): ?>
                                                        <tr>
                                                            <td><code><?php echo htmlspecialchars($stud['nim']); ?></code></td>
                                                            <td class="fw-semibold"><?php echo htmlspecialchars($stud['nama']); ?></td>
                                                            <td>
                                                                <input type="number" step="0.01" class="form-control form-control-sm font-monospace text-center" 
                                                                       name="tugas[<?php echo $stud['krs_id']; ?>]" min="0" max="100" 
                                                                       value="<?php echo htmlspecialchars($stud['nilai_tugas'] ?? 0); ?>" required>
                                                            </td>
                                                            <td>
                                                                <input type="number" step="0.01" class="form-control form-control-sm font-monospace text-center" 
                                                                       name="uts[<?php echo $stud['krs_id']; ?>]" min="0" max="100" 
                                                                       value="<?php echo htmlspecialchars($stud['nilai_uts'] ?? 0); ?>" required>
                                                            </td>
                                                            <td>
                                                                <input type="number" step="0.01" class="form-control form-control-sm font-monospace text-center" 
                                                                       name="uas[<?php echo $stud['krs_id']; ?>]" min="0" max="100" 
                                                                       value="<?php echo htmlspecialchars($stud['nilai_uas'] ?? 0); ?>" required>
                                                            </td>
                                                            <td class="text-center font-monospace fw-bold text-primary">
                                                                <?php echo $stud['nilai_akhir'] ?? '-'; ?>
                                                            </td>
                                                            <td class="text-center fw-bold">
                                                                <span class="badge <?php 
                                                                    if ($stud['grade'] == 'A') echo 'bg-success';
                                                                    elseif (in_array($stud['grade'], ['B', 'C'])) echo 'bg-warning text-dark';
                                                                    else echo 'bg-danger';
                                                                ?>"><?php echo $stud['grade'] ?? '-'; ?></span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <button type="submit" name="save_grades" class="btn btn-primary px-4 shadow"><i class="fa-solid fa-floppy-disk me-2"></i>Simpan Seluruh Nilai</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </main>
            
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
