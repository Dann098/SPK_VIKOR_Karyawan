<?php
session_start();
include 'config/db.php';

// --- LOGIC/PAGINATION  ---

$limit_options = [10, 20, 50, 'all'];
$limit = isset($_GET['limit']) ? $_GET['limit'] : 10;
$page  = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
if (!in_array($limit, $limit_options)) $limit = 10;

$res_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM karyawan");
$row_count = mysqli_fetch_assoc($res_count);
$total_karyawan = $row_count['total'] ?? 0;

if ($limit == 'all') {
    $sql_limit = '';
    $total_page = 1;
    $page = 1;
    $start = 0;
    $limit_val = $total_karyawan;
} else {
    $limit_val = (int)$limit;
    $start = ($page - 1) * $limit_val;
    $sql_limit = "LIMIT $start, $limit_val";
    $total_page = ceil($total_karyawan / $limit_val);
    if ($page > $total_page && $total_page > 0) $page = $total_page;
}

$karyawan = [];
$res = mysqli_query($conn, "SELECT * FROM karyawan ORDER BY id ASC $sql_limit");
while ($row = mysqli_fetch_assoc($res)) {
    $karyawan[] = $row;
}

$kriteria = [];
$res = mysqli_query($conn, "SELECT * FROM kriteria");
while ($row = mysqli_fetch_assoc($res)) {
    $kriteria[] = $row;
}

$nilai = [];
$res = mysqli_query($conn, "SELECT * FROM penilaian");
while ($row = mysqli_fetch_assoc($res)) {
    $nilai[$row['id_karyawan']][$row['id_kriteria']] = $row['nilai'];
}

if (isset($_POST['save'])) {
    $limit_post = isset($_POST['limit']) ? $_POST['limit'] : 10;
    $page_post = isset($_POST['page']) ? $_POST['page'] : 1;
    foreach ($_POST['nilai'] as $id_karyawan => $nilai_krit) {
        foreach ($nilai_krit as $id_kriteria => $nilai_input) {
            $id_karyawan = (int)$id_karyawan;
            $id_kriteria = (int)$id_kriteria;
            $nilai_input = floatval($nilai_input);
            $cek = mysqli_query($conn, "SELECT * FROM penilaian WHERE id_karyawan=$id_karyawan AND id_kriteria=$id_kriteria");
            if (mysqli_num_rows($cek) > 0) {
                mysqli_query($conn, "UPDATE penilaian SET nilai=$nilai_input WHERE id_karyawan=$id_karyawan AND id_kriteria=$id_kriteria");
            } else {
                mysqli_query($conn, "INSERT INTO penilaian (id_karyawan, id_kriteria, nilai) VALUES ($id_karyawan, $id_kriteria, $nilai_input)");
            }
        }
    }
    header("Location: proses_vikor.php?limit=$limit_post&page=$page_post");
    exit;
}

$show_hasil = false;
if (isset($_POST['proses'])) $show_hasil = true;
if (isset($_POST['reset'])) {
    mysqli_query($conn, "DELETE FROM penilaian");
    header("Location: proses_vikor.php?limit=$limit&page=$page");
    exit;
}

// --- PROSES VIKOR  ---
$normalisasi = [];
$maxKriteria = $minKriteria = [];
foreach ($kriteria as $k) {
    $idk = $k['id'];
    $tipe = $k['tipe'];
    $vals = [];
    foreach ($karyawan as $kar) {
        $val = isset($nilai[$kar['id']][$idk]) ? $nilai[$kar['id']][$idk] : 0;
        $vals[] = $val;
    }
    if ($tipe == 'benefit') {
        $maxKriteria[$idk] = max($vals);
        $minKriteria[$idk] = min($vals);
    } else {
        $maxKriteria[$idk] = min($vals); // cost: terbaik min
        $minKriteria[$idk] = max($vals); // cost: terburuk max
    }
}
foreach ($karyawan as $kar) {
    foreach ($kriteria as $k) {
        $idk = $k['id'];
        $val = isset($nilai[$kar['id']][$idk]) ? $nilai[$kar['id']][$idk] : 0;
        $denom = $maxKriteria[$idk] - $minKriteria[$idk];
        $rij = ($denom == 0) ? 0 : ($maxKriteria[$idk] - $val) / $denom;
        $normalisasi[$kar['id']][$idk] = $rij;
    }
}
$nbobot = [];
foreach ($karyawan as $kar) {
    foreach ($kriteria as $k) {
        $idk = $k['id'];
        $nbobot[$kar['id']][$idk] = (isset($normalisasi[$kar['id']][$idk]) ? $normalisasi[$kar['id']][$idk] : 0) * $k['bobot'];
    }
}
$S = $R = [];
foreach ($karyawan as $kar) {
    $id = $kar['id'];
    $nilai_arr = isset($nbobot[$id]) && is_array($nbobot[$id]) ? $nbobot[$id] : [];
    $S[$id] = array_sum($nilai_arr);
    $R[$id] = !empty($nilai_arr) ? max($nilai_arr) : 0;
}
$Splus = max($S); $Smin = min($S);
$Rplus = max($R); $Rmin = min($R);
$v = 0.5;
$Q = [];
foreach ($karyawan as $kar) {
    $id = $kar['id'];
    $Si = $S[$id];
    $Ri = $R[$id];
    $Q1 = ($Splus - $Smin == 0 ? 0 : $v * (($Si - $Smin) / ($Splus - $Smin)));
    $Q2 = ($Rplus - $Rmin == 0 ? 0 : (1 - $v) * (($Ri - $Rmin) / ($Rplus - $Rmin)));
    $Q[$id] = $Q1 + $Q2;
}
$ranking = [];
foreach ($karyawan as $kar) {
    $id = $kar['id'];
    $row = [
        'id' => $id,
        'nama' => $kar['nama'],
        'hasil' => $Q[$id]
    ];
    foreach ($kriteria as $k) {
        $idk = $k['id'];
        $row['K'.$idk] = $nbobot[$id][$idk] ?? 0;
    }
    $ranking[] = $row;
}
usort($ranking, function($a, $b) {
    return $a['hasil'] <=> $b['hasil'];
});
foreach ($ranking as $i => &$row) { $row['rank'] = $i + 1; }
unset($row);

function paging_info($start, $limit_val, $total_karyawan, $page, $total_page, $limit) {
    if ($total_karyawan == 0) return "Tidak ada data karyawan";
    if ($limit == 'all') return "Menampilkan semua <b>$total_karyawan</b> karyawan";
    $start_show = ($total_karyawan==0) ? 0 : ($start+1);
    $end_show = min($start+$limit_val, $total_karyawan);
    return "Menampilkan <b>$start_show-$end_show</b> dari <b>$total_karyawan</b> karyawan (halaman $page dari $total_page)";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Proses VIKOR | SPK Karyawan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
          min-height: 100vh;
          background: linear-gradient(135deg, #121212 0%, #4b0082 100%);
          color: #e0e0e0;
        }
        .bg-decor {
          position: fixed; top: -5vh; left: -15vw; width: 136vw; height: 116vh; pointer-events: none; z-index: 0;
        }
        .bg-decor svg { width: 100%; height: 100%; opacity: 0.12; }
        .navbar {
          background: rgba(18,18,18,0.97) !important;
          border-bottom: 1.2px solid #6a0dad44;
          box-shadow: 0 2px 14px #6a0dad13;
        }
        .navbar .navbar-brand, .navbar .nav-link { color: #e0e0e0 !important; }
        .navbar .nav-link.active, .navbar .nav-link.fw-bold {
          color: #a855f7 !important; background: rgba(155, 89, 182, 0.14);
          border-radius: .7rem;
        }
        .navbar .nav-link:hover, .navbar .nav-link:focus {
          color: #fff !important;
          background: #6a0dad5c;
          transition: 0.13s;
        }
        /* Card dan glass effect */
        .card {
            background: rgba(34,18,50,0.90) !important;
            border: 1.3px solid #a855f724;
            box-shadow: 0 6px 22px #a855f725, 0 1px 10px #4b008216;
            border-radius: 1.1rem !important;
            color: #e0e0e0;
            backdrop-filter: blur(8px) saturate(130%);
        }
        .card-header {
            background: transparent !important;
            border: none !important;
            color: #a855f7 !important;
            font-weight: 600;
            letter-spacing: .01em;
            font-size: 1.15rem;
        }
        /* Table */
        .table thead th {
          background: #4b0082 !important; color: #fff !important;
          border-bottom: 1.5px solid #a855f7;
        }
        .table tbody tr { background: #181825; color: #fff; transition: background .13s;}
        .table tbody tr:hover { background: rgba(155, 89, 182, 0.11) !important; }
        .table td, .table th { vertical-align: middle !important; border-color: #4b008242; }
        /* Badge */
        .badge.bg-secondary, .badge.bg-info, .badge.bg-success, .badge.bg-warning {
          background: linear-gradient(90deg, #8e2de2 0%, #4a00e0 100%);
          color: #fff !important;
          border-radius: .7rem;
          font-weight: 500;
        }
        .badge.bg-success { background: linear-gradient(90deg, #9b59b6 0%, #6a0dad 100%) !important;}
        .badge.bg-warning { background: linear-gradient(90deg, #ffd600 0%, #a855f7 80%) !important; color: #292929 !important;}
        .badge.bg-orange { background: linear-gradient(90deg,#ff9800 0,#a855f7 80%) !important; color: #fff; }
        /* Tombol Proses, Simpan, Reset */
        .btn-primary, .btn-success {
          background: linear-gradient(90deg, #a855f7 0%, #6a0dad 100%);
          border: none; color: #fff; font-weight: 600; box-shadow: 0 2px 14px #a855f726;
        }
        .btn-primary:hover, .btn-primary:focus, .btn-success:hover, .btn-success:focus {
          background: linear-gradient(-90deg, #6a0dad 0%, #a855f7 100%);
          color: #fff; box-shadow: 0 4px 18px #a855f77c;
        }
        .btn-danger {
          background: rgba(185,53,53,0.15) !important;
          color: #ff6b81 !important;
          border: none;
        }
        .btn-danger:hover, .btn-danger:focus {
          background: #ff767531 !important;
          color: #fff !important;
          box-shadow: 0 2px 14px #a855f74a;
        }
        /* Input */
        .form-control {
            background: #232332;
            color: #fff;
            border: 1.3px solid #26244a;
            border-radius: .85rem;
            font-weight: 500;
            transition: all .13s;
        }
        .form-control:focus {
            border-color: #a855f7;
            box-shadow: 0 0 0 0.14rem #a855f783;
            background: #181825;
            color: #fff;
        }
        /* Pagination */
        .pagination .page-link {
          background: #181825;
          color: #fff;
          border: none;
          margin: 0 2px;
        }
        .pagination .page-item.active .page-link,
        .pagination .page-link:hover, .pagination .page-link:focus {
          background: #a855f7;
          color: #fff;
        }
        /* Alert dan Info */
        .alert {
            background: rgba(24, 10, 32, 0.94);
            border: 1.5px solid #a855f7;
            color: #fff;
            border-radius: 1.05rem;
            font-weight: 500;
            box-shadow: 0 2px 16px #a855f73a;
        }
        .alert .bi { color: #a855f7; }
        .btn-close { filter: invert(1); }
        @media (max-width: 767px) {
          .card, .card-main { border-radius: 1rem; padding: 1.12rem !important; }
          .table-responsive { font-size: 0.96rem; }
        }
    </style>
</head>
<body>
<div class="bg-decor">
  <svg viewBox="0 0 1440 350" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0 170 Q360 270 720 120 T1440 190" stroke="#a855f7" stroke-width="2"/>
    <path d="M0 270 Q360 370 720 220 T1440 290" stroke="#fff" stroke-width="1.2" stroke-dasharray="14,12"/>
    <path d="M0 90 Q360 190 720 40 T1440 110" stroke="#6a0dad" stroke-width="1.3"/>
  </svg>
</div>
<nav class="navbar navbar-expand-lg navbar-dark py-2 shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="#">
      <i class="bi bi-sliders me-2"></i> SPK Karyawan
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse ms-3" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link" href="dashboard.php"><i class="bi bi-house me-1"></i> Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="karyawan.php"><i class="bi bi-people me-1"></i> Data Karyawan</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="kriteria.php"><i class="bi bi-sliders me-1"></i> Data Kriteria</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active fw-bold" href="proses_vikor.php"><i class="bi bi-gear me-1"></i> Proses VIKOR</a>
        </li>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>
<div class="container py-4">

    <!-- PAGINATION CONTROL -->
    <form method="get" class="row g-2 align-items-center mb-3">
        <div class="col-auto">
            <label for="limit" class="form-label fw-semibold mb-0">Tampil per halaman</label>
        </div>
        <div class="col-auto">
            <select name="limit" id="limit" class="form-select" onchange="this.form.submit()">
                <option value="10" <?= $limit==10?'selected':'' ?>>10</option>
                <option value="20" <?= $limit==20?'selected':'' ?>>20</option>
                <option value="50" <?= $limit==50?'selected':'' ?>>50</option>
                <option value="all" <?= $limit=='all'?'selected':'' ?>>Semua</option>
            </select>
        </div>
        <div class="col-auto">
            <span class="text-muted small">
                <?= paging_info($start, $limit_val, $total_karyawan, $page, $total_page, $limit); ?>
            </span>
        </div>
    </form>

    <!-- PAGINATION NAV -->
    <?php if($limit != 'all' && $total_page > 1): ?>
    <nav>
        <ul class="pagination justify-content-center my-2">
            <?php
            $base_url = 'proses_vikor.php?limit=' . urlencode($limit);
            $prev_disabled = ($page <= 1) ? 'disabled' : '';
            $prev_page = $page - 1;
            ?>
            <li class="page-item <?= $prev_disabled ?>">
                <a class="page-link" href="<?= $base_url . '&page=' . $prev_page ?>">Sebelumnya</a>
            </li>
            <?php
            $range = 2;
            $start_page = max(1, $page - $range);
            $end_page = min($total_page, $page + $range);
            if ($start_page > 1) {
                echo '<li class="page-item"><a class="page-link" href="'.$base_url.'&page=1">1</a></li>';
                if ($start_page > 2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            for ($i = $start_page; $i <= $end_page; $i++) {
                $active = ($i == $page) ? 'active' : '';
                echo '<li class="page-item '.$active.'"><a class="page-link" href="'.$base_url.'&page='.$i.'">'.$i.'</a></li>';
            }
            if ($end_page < $total_page) {
                if ($end_page < $total_page - 1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                echo '<li class="page-item"><a class="page-link" href="'.$base_url.'&page='.$total_page.'">'.$total_page.'</a></li>';
            }
            $next_disabled = ($page >= $total_page) ? 'disabled' : '';
            $next_page = $page + 1;
            ?>
            <li class="page-item <?= $next_disabled ?>">
                <a class="page-link" href="<?= $base_url . '&page=' . $next_page ?>">Berikutnya</a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>

    <!-- Tombol PROSES dan RESET -->
    <div class="mb-3">
        <form method="post" class="d-inline">
            <input type="hidden" name="limit" value="<?= htmlspecialchars($limit) ?>">
            <input type="hidden" name="page" value="<?= htmlspecialchars($page) ?>">
            <button type="submit" name="proses" value="1" class="btn btn-primary fw-semibold transition-all mb-2">
                <i class="bi bi-gear-fill me-1"></i> PROSES SPK/VIKOR
            </button>
        </form>
        <form method="post" class="d-inline ms-2" onsubmit="return confirm('Yakin ingin mereset semua penilaian?');">
            <input type="hidden" name="limit" value="<?= htmlspecialchars($limit) ?>">
            <input type="hidden" name="page" value="<?= htmlspecialchars($page) ?>">
            <button type="submit" name="reset" value="1" class="btn btn-danger fw-semibold transition-all mb-2">
                <i class="bi bi-arrow-clockwise me-1"></i> Reset Proses
            </button>
        </form>
    </div>

    <!-- Section: Form Penilaian -->
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex align-items-center">
            <i class="bi bi-pencil-square me-2"></i>
            <span class="fs-5 fw-semibold">Tabel Penilaian Karyawan</span>
        </div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="limit" value="<?= htmlspecialchars($limit) ?>">
                <input type="hidden" name="page" value="<?= htmlspecialchars($page) ?>">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <?php foreach ($kriteria as $k): ?>
                                    <th><?= $k['nama_kriteria'] ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($karyawan)): ?>
                        <tr>
                            <td colspan="<?= 1 + count($kriteria) ?>" class="text-center text-muted py-3">Tidak ada data karyawan</td>
                        </tr>
                        <?php else: foreach ($karyawan as $kar): ?>
                            <tr>
                                <td><?= htmlspecialchars($kar['nama']) ?></td>
                                <?php foreach ($kriteria as $k): ?>
                                    <td>
                                        <input 
                                            type="number" step="any" 
                                            class="form-control text-center" 
                                            name="nilai[<?= $kar['id'] ?>][<?= $k['id'] ?>]"
                                            value="<?= isset($nilai[$kar['id']][$k['id']]) ? htmlspecialchars($nilai[$kar['id']][$k['id']]) : '' ?>"
                                            required 
                                        >
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" name="save" class="btn btn-success mt-3 px-4 py-2 fw-semibold shadow-sm transition-all">
                    <i class="bi bi-check-circle-fill me-1"></i> Simpan Penilaian
                </button>
            </form>
        </div>
    </div>

    <?php if ($show_hasil): ?>

    <!-- Section: Normalisasi -->
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex align-items-center">
            <i class="bi bi-bar-chart-fill me-2"></i>
            <span class="fs-5 fw-semibold">Normalisasi Nilai (VIKOR)</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <?php foreach ($kriteria as $k): ?>
                                <th><?= $k['nama_kriteria'] ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($karyawan)): ?>
                        <tr>
                            <td colspan="<?= 1 + count($kriteria) ?>" class="text-center text-muted py-3">Tidak ada data karyawan</td>
                        </tr>
                    <?php else: foreach ($karyawan as $kar): ?>
                        <tr>
                            <td><?= htmlspecialchars($kar['nama']) ?></td>
                            <?php foreach ($kriteria as $k): ?>
                                <td>
                                    <span class="badge bg-secondary fs-6">
                                        <?= round($normalisasi[$kar['id']][$k['id']], 6) ?>
                                    </span>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Section: Normalisasi Dikali Bobot -->
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex align-items-center">
            <i class="bi bi-bar-chart-fill me-2"></i>
            <span class="fs-5 fw-semibold">Normalisasi Dikali Bobot</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <?php foreach ($kriteria as $k): ?>
                                <th><?= $k['nama_kriteria'] ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($karyawan)): ?>
                        <tr>
                            <td colspan="<?= 1 + count($kriteria) ?>" class="text-center text-muted py-3">Tidak ada data karyawan</td>
                        </tr>
                    <?php else: foreach ($karyawan as $kar): ?>
                        <tr>
                            <td><?= htmlspecialchars($kar['nama']) ?></td>
                            <?php foreach ($kriteria as $k): ?>
                                <td>
                                    <span class="badge bg-secondary fs-6">
                                        <?= round($nbobot[$kar['id']][$k['id']], 6) ?>
                                    </span>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Section: S dan R -->
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex align-items-center">
            <i class="bi bi-trophy-fill me-2"></i>
            <span class="fs-5 fw-semibold">Nilai S (Utility) dan R (Regret)</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Utility S</th>
                            <th>Regret R</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($karyawan)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-3">Tidak ada data karyawan</td>
                        </tr>
                    <?php else: foreach ($karyawan as $kar): ?>
                        <tr>
                            <td><?= htmlspecialchars($kar['nama']) ?></td>
                            <td>
                                <span class="badge bg-info fs-6">
                                    <?= round($S[$kar['id']], 6) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-warning fs-6">
                                    <?= round($R[$kar['id']], 6) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Section: Nilai Indeks VIKOR (Q) -->
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex align-items-center">
            <i class="bi bi-bar-chart-fill me-2"></i>
            <span class="fs-5 fw-semibold">Nilai Indeks VIKOR (Q)</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Q</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($karyawan)): ?>
                        <tr>
                            <td colspan="2" class="text-center text-muted py-3">Tidak ada data karyawan</td>
                        </tr>
                    <?php else: foreach ($karyawan as $kar): ?>
                        <tr>
                            <td><?= htmlspecialchars($kar['nama']) ?></td>
                            <td>
                                <span class="badge bg-success fs-6">
                                    <?= round($Q[$kar['id']], 6) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Section: Perangkingan -->
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex align-items-center">
            <i class="bi bi-list-ol me-2"></i>
            <span class="fs-5 fw-semibold">Perangkingan Karyawan</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <?php foreach ($kriteria as $k): ?>
                                <th><?= $k['nama_kriteria'] ?></th>
                            <?php endforeach; ?>
                            <th>Q</th>
                            <th>Ranking</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($ranking)): ?>
                        <tr>
                            <td colspan="<?= 3 + count($kriteria) ?>" class="text-center text-muted py-3">Tidak ada data karyawan</td>
                        </tr>
                    <?php else: foreach ($ranking as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama']) ?></td>
                            <?php foreach ($kriteria as $k): ?>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?= round($row['K'.$k['id']], 6) ?>
                                    </span>
                                </td>
                            <?php endforeach; ?>
                            <td>
                                <span class="badge bg-info fs-6">
                                    <?= round($row['hasil'], 6) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                    $badge = "bg-secondary";
                                    $icon = "bi-award";
                                    if ($row['rank'] == 1) {
                                        $badge = "bg-warning";
                                        $icon = "bi-trophy-fill";
                                    } elseif ($row['rank'] == 2) {
                                        $badge = "bg-success";
                                        $icon = "bi-gem";
                                    } elseif ($row['rank'] == 3) {
                                        $badge = "bg-orange";
                                        $icon = "bi-star-fill";
                                    }
                                ?>
                                <span class="badge <?= $badge ?> fs-6">
                                    <i class="bi <?= $icon ?>"></i> <?= $row['rank'] ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- PAGINATION NAV (bawah) -->
    <?php if($limit != 'all' && $total_page > 1): ?>
    <nav>
        <ul class="pagination justify-content-center my-2">
            <?php
            $base_url = 'proses_vikor.php?limit=' . urlencode($limit);
            $prev_disabled = ($page <= 1) ? 'disabled' : '';
            $prev_page = $page - 1;
            ?>
            <li class="page-item <?= $prev_disabled ?>">
                <a class="page-link" href="<?= $base_url . '&page=' . $prev_page ?>">Sebelumnya</a>
            </li>
            <?php
            $range = 2;
            $start_page = max(1, $page - $range);
            $end_page = min($total_page, $page + $range);
            if ($start_page > 1) {
                echo '<li class="page-item"><a class="page-link" href="'.$base_url.'&page=1">1</a></li>';
                if ($start_page > 2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            for ($i = $start_page; $i <= $end_page; $i++) {
                $active = ($i == $page) ? 'active' : '';
                echo '<li class="page-item '.$active.'"><a class="page-link" href="'.$base_url.'&page='.$i.'">'.$i.'</a></li>';
            }
            if ($end_page < $total_page) {
                if ($end_page < $total_page - 1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                echo '<li class="page-item"><a class="page-link" href="'.$base_url.'&page='.$total_page.'">'.$total_page.'</a></li>';
            }
            $next_disabled = ($page >= $total_page) ? 'disabled' : '';
            $next_page = $page + 1;
            ?>
            <li class="page-item <?= $next_disabled ?>">
                <a class="page-link" href="<?= $base_url . '&page=' . $next_page ?>">Berikutnya</a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
