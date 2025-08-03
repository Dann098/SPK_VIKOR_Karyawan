<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// ========== PROSES TAMBAH KARYAWAN ==========
if (isset($_POST['nama']) && isset($_POST['no_reg']) && isset($_POST['jabatan']) && isset($_POST['devisi']) && !isset($_POST['id'])) {
    $nama   = mysqli_real_escape_string($conn, $_POST['nama']);
    $no_reg = mysqli_real_escape_string($conn, $_POST['no_reg']);
    $jabatan= mysqli_real_escape_string($conn, $_POST['jabatan']);
    $devisi = mysqli_real_escape_string($conn, $_POST['devisi']);

    $query = "INSERT INTO karyawan (nama, no_reg, jabatan, devisi) VALUES ('$nama', '$no_reg', '$jabatan', '$devisi')";
    if (mysqli_query($conn, $query)) {
        $_SESSION['alert'] = "Berhasil menambahkan karyawan baru!";
        $_SESSION['alert_type'] = "success";
    } else {
        $_SESSION['alert'] = "Gagal menambah karyawan.";
        $_SESSION['alert_type'] = "danger";
    }
    header("Location: karyawan.php");
    exit;
}

// ========== PROSES UPDATE KARYAWAN ==========
if (isset($_POST['id']) && isset($_POST['nama']) && isset($_POST['no_reg']) && isset($_POST['jabatan']) && isset($_POST['devisi'])) {
    $id     = (int)$_POST['id'];
    $nama   = mysqli_real_escape_string($conn, $_POST['nama']);
    $no_reg = mysqli_real_escape_string($conn, $_POST['no_reg']);
    $jabatan= mysqli_real_escape_string($conn, $_POST['jabatan']);
    $devisi = mysqli_real_escape_string($conn, $_POST['devisi']);

    $query = "UPDATE karyawan SET nama='$nama', no_reg='$no_reg', jabatan='$jabatan', devisi='$devisi' WHERE id=$id";
    if (mysqli_query($conn, $query)) {
        $_SESSION['alert'] = "Data karyawan berhasil diperbarui!";
        $_SESSION['alert_type'] = "success";
    } else {
        $_SESSION['alert'] = "Gagal memperbarui data karyawan.";
        $_SESSION['alert_type'] = "danger";
    }
    header("Location: karyawan.php");
    exit;
}

// ========== PROSES HAPUS KARYAWAN ==========
if (isset($_POST['hapus_id'])) {
    $hapus_id = (int)$_POST['hapus_id'];
    $query = "DELETE FROM karyawan WHERE id=$hapus_id";
    if (mysqli_query($conn, $query)) {
        $_SESSION['alert'] = "Karyawan berhasil dihapus.";
        $_SESSION['alert_type'] = "success";
    } else {
        $_SESSION['alert'] = "Gagal menghapus karyawan.";
        $_SESSION['alert_type'] = "danger";
    }
    header("Location: karyawan.php");
    exit;
}

// ========== PROSES PAGINATION, SEARCH, DAN FILTER JUMLAH DATA ==========
$search    = isset($_GET['search']) ? trim($_GET['search']) : '';
$per_page  = isset($_GET['per_page']) ? $_GET['per_page'] : 10;
$page      = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

$search_db = mysqli_real_escape_string($conn, $search);
$where = "";
if ($search !== '') {
    $where = "WHERE nama LIKE '%$search_db%' OR no_reg LIKE '%$search_db%'";
}

$sql_count = "SELECT COUNT(*) as total FROM karyawan $where";
$res_count = mysqli_query($conn, $sql_count);
$row_count = mysqli_fetch_assoc($res_count);
$total_data = $row_count['total'] ?? 0;

$list_per_page = [10, 20, 50, 'all'];
if (!in_array($per_page, $list_per_page)) $per_page = 10;

if ($per_page == 'all') {
    $limit = "";
    $total_page = 1;
    $page = 1;
} else {
    $per_page = (int)$per_page;
    $start = ($page - 1) * $per_page;
    $limit = "LIMIT $start, $per_page";
    $total_page = ceil($total_data / $per_page);
}

$sql_data = "SELECT * FROM karyawan $where ORDER BY id DESC $limit";
$result = mysqli_query($conn, $sql_data);

$karyawan = [];
if ($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $karyawan[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Master Data Karyawan | SPK Karyawan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #121212 0%, #4b0082 100%);
            color: #e0e0e0;
        }
        .bg-decor {
            position: fixed;
            top: -8vh;
            left: -15vw;
            width: 130vw;
            height: 120vh;
            pointer-events: none;
            z-index: 0;
        }
        .bg-decor svg {
            width: 100%;
            height: 100%;
            opacity: 0.12;
        }
        .navbar {
            background: rgba(18,18,18,0.98) !important;
            border-bottom: 1.2px solid #6a0dad33;
            box-shadow: 0 2px 18px #6a0dad13;
        }
        .navbar .navbar-brand, .navbar .nav-link {
            color: #e0e0e0 !important;
        }
        .navbar .nav-link.active, .navbar .nav-link.fw-bold {
            color: #a855f7 !important;
            background: rgba(155, 89, 182, 0.17);
            border-radius: .7rem;
        }
        .navbar .nav-link:hover, .navbar .nav-link:focus {
            color: #fff !important;
            background: #6a0dad70;
            transition: 0.15s;
        }
        .content-header {
            background: rgba(30, 20, 60, 0.38);
            border-radius: 1.6rem;
            box-shadow: 0 3px 28px #8e2de220, 0 1.5px 8px #6a0dad19;
            border: 1.5px solid #a855f726;
            backdrop-filter: blur(12px) saturate(155%);
            color: #a855f7;
        }
        .content-header h2 { color: #a855f7; }
        .box {
            background: rgba(26, 14, 40, 0.88);
            border-radius: 1.1rem;
            box-shadow: 0 4px 24px #4b008221, 0 2px 12px #a855f71a;
            border: 1.4px solid #a855f722;
        }
        .table thead th {
            background: #4b0082 !important;
            color: #fff !important;
            border-bottom: 1.5px solid #a855f7;
            letter-spacing: 0.01em;
        }
        .table tbody tr {
            background: #232332;
            color: #fff;
            transition: background .14s;
        }
        .table tbody tr:hover {
            background: rgba(155, 89, 182, 0.16) !important;
        }
        .table td, .table th {
            vertical-align: middle !important;
        }
        .table thead th, .table td, .table th { border-color: #4b008250; }
        .btn-primary {
            background: linear-gradient(90deg, #8e2de2 0%, #4a00e0 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            box-shadow: 0 2px 12px #a855f719;
        }
        .btn-primary:hover, .btn-primary:focus {
            background: linear-gradient(-90deg, #6a0dad 0%, #a855f7 100%);
            color: #fff;
            box-shadow: 0 4px 18px #a855f77a;
        }
        .btn-warning {
            background: rgba(220,175,57,0.14) !important;
            color: #ffd600 !important;
            border: none;
        }
        .btn-warning:hover, .btn-warning:focus {
            background: #ffd60033 !important;
            color: #fff !important;
            box-shadow: 0 2px 14px #a855f74a;
        }
        .btn-danger {
            background: rgba(185,53,53,0.13) !important;
            color: #ff7675 !important;
            border: none;
        }
        .btn-danger:hover, .btn-danger:focus {
            background: #ff767536 !important;
            color: #fff !important;
            box-shadow: 0 2px 14px #a855f74a;
        }
        .btn-close { filter: invert(1); }
        .modal-content {
            background: rgba(34, 22, 55, 0.98);
            border-radius: 1.3rem;
            box-shadow: 0 4px 26px #6a0dad29, 0 1px 10px #a855f712;
            color: #fff;
            border: 1.2px solid #a855f728;
        }
        .modal-header, .modal-footer {
            background: transparent;
            border: none;
            color: #fff;
        }
        .modal-title { color: #a855f7; }
        .input-group-text {
            background: #4b0082;
            color: #fff;
            border: none;
        }
        .form-control {
            background: rgba(44,44,60,0.92);
            color: #fff;
            border: 1.4px solid #26244a;
            border-radius: .8rem;
            font-weight: 500;
            transition: all .16s;
        }
        .form-control:focus {
            border-color: #a855f7;
            box-shadow: 0 0 0 0.14rem #a855f789;
            background: #24243a;
            color: #fff;
        }
        .alert {
            background: rgba(24, 10, 32, 0.88);
            border: 1.2px solid #a855f7;
            color: #fff;
            border-radius: 1.2rem;
            font-weight: 500;
            box-shadow: 0 2px 16px #a855f726;
        }
        .alert .bi { color: #a855f7; }
        .pagination {
            background: transparent;
        }
        .pagination .page-item .page-link {
            background: #222034;
            color: #e0e0e0;
            border: none;
            border-radius: 0.7rem;
            margin: 0 2.5px;
            transition: all 0.14s;
        }
        .pagination .page-item.active .page-link,
        .pagination .page-item .page-link:hover {
            background: linear-gradient(90deg, #a855f7 0%, #6a0dad 100%);
            color: #fff;
            box-shadow: 0 2px 12px #a855f76a;
        }
        @media (max-width: 767px) {
            .content-header { border-radius: 1.1rem; padding: 1.2rem .7rem !important; }
            .box { border-radius: 0.7rem; }
        }
    </style>
</head>
<body>
<!-- Dekorasi Latar SVG -->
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
          <a class="nav-link" href="dashboard.php">
            <i class="bi bi-house me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link  active fw-bold" href="karyawan.php">
            <i class="bi bi-people me-1"></i> Data Karyawan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="kriteria.php">
            <i class="bi bi-sliders me-1"></i> Data Kriteria
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="proses_vikor.php">
            <i class="bi bi-gear me-1"></i> Proses VIKOR
          </a>
        </li>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" href="logout.php">
            <i class="bi bi-box-arrow-right me-1"></i> Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div class="container pt-3">
    <?php if(isset($_SESSION['alert'])): ?>
        <div class="alert alert-<?= $_SESSION['alert_type'] ?? 'success'; ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i>
            <?= $_SESSION['alert']; unset($_SESSION['alert']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>
</div>

<div class="container mb-4">
    <div class="row align-items-center content-header py-3 px-2 rounded-3 mt-3 box">
        <div class="col">
            <h2 class="fw-bold mb-1">
                <i class="bi bi-person-lines-fill me-2"></i> Master Data Karyawan
            </h2>
            <div class="mb-0" style="font-size:1rem;color:#e0e0e0">Manajemen data karyawan perusahaan secara efisien</div>
        </div>
        <div class="col-auto">
            <button class="btn btn-primary btn-sm shadow-sm rounded-2 px-3 fw-semibold d-flex align-items-center"
                    data-bs-toggle="modal" data-bs-target="#modalTambahKaryawan">
                <i class="bi bi-plus-circle me-2"></i> Tambah Karyawan
            </button>
        </div>
    </div>
</div>

<!-- ========== FORM FILTER & JUMLAH TAMPIL ========== -->
<div class="container">
    <form class="row mb-3 g-2 align-items-center" method="get" action="karyawan.php">
        <div class="col-auto">
            <input type="text" name="search" class="form-control" placeholder="Cari nama atau No Reg"
                value="<?= htmlspecialchars($search ?? '') ?>" autocomplete="off">
        </div>
        <div class="col-auto">
            <select name="per_page" class="form-select" onchange="this.form.submit()">
                <option value="10" <?= $per_page==10?'selected':'' ?>>10 data</option>
                <option value="20" <?= $per_page==20?'selected':'' ?>>20 data</option>
                <option value="50" <?= $per_page==50?'selected':'' ?>>50 data</option>
                <option value="all" <?= $per_page=='all'?'selected':'' ?>>Semua</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-search"></i> Cari
            </button>
            <?php if ($search !== '' || ($per_page != 10 && $per_page != '')): ?>
                <a href="karyawan.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Reset
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- ========== TABEL DATA KARYAWAN ========== -->
<div class="container">
    <div class="box p-4">
        <div class="table-responsive">
            <table class="table table-hover table-striped table-bordered align-middle mb-0">
                <thead>
                    <tr class="text-center align-middle">
                        <th width="5%">#</th>
                        <th><i class="bi bi-person-badge me-1"></i> Nama</th>
                        <th><i class="bi bi-123 me-1"></i> No Reg</th>
                        <th><i class="bi bi-briefcase me-1"></i> Jabatan</th>
                        <th><i class="bi bi-building me-1"></i> Divisi</th>
                        <th width="15%"><i class="bi bi-gear me-1"></i> Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = ($per_page=='all') ? 1 : (($page-1)*$per_page)+1; foreach($karyawan as $row): ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td>
                            <i class="bi bi-person me-1 text-primary"></i>
                            <?= htmlspecialchars($row['nama']); ?>
                        </td>
                        <td><?= htmlspecialchars($row['no_reg']); ?></td>
                        <td>
                            <i class="bi bi-briefcase me-1 text-warning"></i>
                            <?= htmlspecialchars($row['jabatan']); ?>
                        </td>
                        <td>
                            <i class="bi bi-building me-1 text-info"></i>
                            <?= htmlspecialchars($row['devisi']); ?>
                        </td>
                        <td class="text-center action-btns">
                            <button class="btn btn-warning btn-sm rounded-2 px-2 py-1 me-1 d-inline-flex align-items-center"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditKaryawan"
                                    data-id="<?= $row['id']; ?>"
                                    data-nama="<?= htmlspecialchars($row['nama']); ?>"
                                    data-no_reg="<?= htmlspecialchars($row['no_reg']); ?>"
                                    data-jabatan="<?= htmlspecialchars($row['jabatan']); ?>"
                                    data-devisi="<?= htmlspecialchars($row['devisi']); ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="post" action="karyawan.php" class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus karyawan ini?')">
                                <input type="hidden" name="hapus_id" value="<?= $row['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm rounded-2 px-2 py-1 d-inline-flex align-items-center">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($karyawan)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <i class="bi bi-emoji-frown fs-3"></i><br>
                            Tidak ada data karyawan<?= $search ? ' untuk filter/pencarian ini.' : '.' ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($per_page != 'all' && $total_page > 1): ?>
            <nav class="mt-3">
                <ul class="pagination justify-content-center">
                    <?php
                    $query_params = $_GET;
                    unset($query_params['page']);
                    $base_url = 'karyawan.php?' . http_build_query($query_params);
                    $prev_disabled = ($page <= 1) ? 'disabled' : '';
                    $prev_page = $page - 1;
                    ?>
                    <li class="page-item <?= $prev_disabled ?>">
                        <a class="page-link" href="<?= $base_url . '&page=' . $prev_page ?>">«</a>
                    </li>
                    <?php
                    for ($i=1; $i <= $total_page; $i++) {
                        $active = ($i == $page) ? 'active' : '';
                        echo '<li class="page-item '.$active.'"><a class="page-link" href="'.$base_url.'&page='.$i.'">'.$i.'</a></li>';
                    }
                    $next_disabled = ($page >= $total_page) ? 'disabled' : '';
                    $next_page = $page + 1;
                    ?>
                    <li class="page-item <?= $next_disabled ?>">
                        <a class="page-link" href="<?= $base_url . '&page=' . $next_page ?>">»</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
        <div class="text-muted small text-center mb-2 mt-2">
            <?php
            if ($total_data > 0) {
                if ($per_page == 'all') {
                    echo "Menampilkan semua <b>$total_data</b> karyawan";
                } else {
                    $start_show = (($page-1)*$per_page)+1;
                    $end_show = min($page*$per_page, $total_data);
                    echo "Menampilkan <b>$start_show-$end_show</b> dari total <b>$total_data</b> karyawan";
                }
                if ($search) {
                    echo " | Filter: <b>".htmlspecialchars($search)."</b>";
                }
            } else {
                echo "Tidak ada data karyawan.";
            }
            ?>
        </div>
    </div>
</div>

<!-- ========== MODAL TAMBAH KARYAWAN ========== -->
<div class="modal fade" id="modalTambahKaryawan" tabindex="-1" aria-labelledby="tambahKaryawanLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="karyawan.php">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="tambahKaryawanLabel">
            <i class="bi bi-person-plus me-2"></i> Tambah Karyawan
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body pb-2">
          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Lengkap</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-person"></i></span>
              <input type="text" name="nama" class="form-control" required placeholder="Masukkan nama karyawan">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">no_reg</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-123"></i></span>
              <input type="text" name="no_reg" class="form-control" required placeholder="Nomor Induk Pegawai">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Jabatan</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-briefcase"></i></span>
              <input type="text" name="jabatan" class="form-control" required placeholder="Jabatan/Posisi">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Unit Kerja</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-building"></i></span>
              <input type="text" name="devisi" class="form-control" required placeholder="Unit Kerja">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm rounded-2" data-bs-dismiss="modal">
            <i class="bi bi-x-circle me-1"></i> Batal
          </button>
          <button type="submit" class="btn btn-primary btn-sm rounded-2">
            <i class="bi bi-save me-1"></i> Simpan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ========== MODAL EDIT KARYAWAN ========== -->
<div class="modal fade" id="modalEditKaryawan" tabindex="-1" aria-labelledby="editKaryawanLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="karyawan.php">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="editKaryawanLabel">
            <i class="bi bi-pencil-square me-2"></i> Edit Karyawan
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body pb-2">
          <input type="hidden" name="id" id="edit-id">
          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Lengkap</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-person"></i></span>
              <input type="text" name="nama" class="form-control" id="edit-nama" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">no_reg</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-123"></i></span>
              <input type="text" name="no_reg" class="form-control" id="edit-no_reg" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Jabatan</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-briefcase"></i></span>
              <input type="text" name="jabatan" class="form-control" id="edit-jabatan" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Unit Kerja</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-building"></i></span>
              <input type="text" name="devisi" class="form-control" id="edit-devisi" required>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm rounded-2" data-bs-dismiss="modal">
            <i class="bi bi-x-circle me-1"></i> Tutup
          </button>
          <button type="submit" class="btn btn-success btn-sm rounded-2">
            <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    var modalEdit = document.getElementById('modalEditKaryawan');
    modalEdit.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        document.getElementById('edit-id').value = button.getAttribute('data-id');
        document.getElementById('edit-nama').value = button.getAttribute('data-nama');
        document.getElementById('edit-no_reg').value = button.getAttribute('data-no_reg');
        document.getElementById('edit-jabatan').value = button.getAttribute('data-jabatan');
        document.getElementById('edit-devisi').value = button.getAttribute('data-devisi');
    });
</script>
</body>
</html>
