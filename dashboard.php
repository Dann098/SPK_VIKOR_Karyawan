<?php
session_start();
include 'config/db.php';

// Cek apakah sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Ambil data statistik
$jml_karyawan = $conn->query("SELECT COUNT(*) AS total FROM karyawan")->fetch_assoc()['total'];
$jml_kriteria = $conn->query("SELECT COUNT(*) AS total FROM kriteria")->fetch_assoc()['total'];
$jml_penilaian = $conn->query("SELECT COUNT(DISTINCT id_karyawan) AS total FROM penilaian")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SPK Karyawan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #121212 0%, #4b0082 100%);
            color: #e0e0e0;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            position: relative;
            overflow-x: hidden;
        }
        .bg-decor {
            position: fixed;
            top: -5vh;
            left: -15vw;
            width: 130vw;
            height: 120vh;
            pointer-events: none;
            z-index: 0;
        }
        .bg-decor svg {
            width: 100%;
            height: 100%;
            opacity: 0.14;
            filter: blur(0.5px);
        }

        /* Navbar */
        .navbar {
            background: rgba(18, 18, 18, 0.93) !important;
            border-bottom: 1.7px solid #2c2549;
        }
        .navbar .navbar-brand, .navbar .nav-link {
            color: #e0e0e0 !important;
        }
        .navbar .nav-link.active, .navbar .nav-link.fw-bold {
            color: #a855f7 !important;
            background: rgba(155, 89, 182, 0.13);
            border-radius: .7rem;
        }
        .navbar .nav-link:hover, .navbar .nav-link:focus {
            color: #fff !important;
            background: #6a0dad70;
            transition: 0.14s;
        }

        /* Header Selamat Datang */
        .section-header {
            background: rgba(28, 20, 40, 0.36);
            border-radius: 1.8rem;
            box-shadow: 0 4px 28px #8e2de220, 0 1.5px 8px #6a0dad13;
            border: 1.5px solid #a855f72b;
            backdrop-filter: blur(12px) saturate(160%);
            -webkit-backdrop-filter: blur(12px) saturate(160%);
            color: #fff;
        }
        .section-header h2, .section-header .text-primary {
            color: #a855f7 !important;
            letter-spacing: 0.01em;
        }
        .section-header .bi-person-circle {
            color: #a855f7;
            text-shadow: 0 3px 24px #a855f735;
        }

        /* Statistik Card */
        .info-card {
            border-radius: 1.5rem;
            background: rgba(49, 25, 85, 0.88);
            box-shadow: 0 6px 34px 0 #4b008230, 0 2px 16px 0 #a855f71a;
            backdrop-filter: blur(12px) saturate(170%);
            border: 1.5px solid #a855f720;
            color: #fff;
            position: relative;
            overflow: hidden;
            transition: box-shadow 0.18s;
        }
        .info-card .icon-bg {
            position: absolute;
            right: 1.1rem;
            top: 1.1rem;
            font-size: 3.4rem;
            color: #a855f738;
            z-index: 0;
        }
        .info-card .icon-front {
            font-size: 2.1rem;
            color: #fff;
            z-index: 1;
            filter: drop-shadow(0 3px 18px #a855f790);
        }
        .info-card .fs-2 {
            color: #fff;
            font-weight: bold;
            text-shadow: 0 2px 10px #6a0dad52;
        }
        .info-card .small { color: #e0e0e0; opacity: 0.8; }

        /* Quick Nav Card */
        .quick-link-card {
            border-radius: 1.3rem;
            background: rgba(34, 20, 40, 0.87);
            box-shadow: 0 2px 18px #a855f729, 0 1px 6px #a855f70f;
            color: #fff;
            border: 1.3px solid #6a0dad32;
            transition: box-shadow .18s, transform .15s;
        }
        .quick-link-card:hover, .quick-link-card:focus {
            box-shadow: 0 4px 34px #a855f7b8, 0 4px 16px #4b008250;
            transform: translateY(-7px) scale(1.037);
            outline: none;
        }
        .quick-link-icon {
            font-size: 2.3rem;
            margin-bottom: .5rem;
            color: #a855f7;
            filter: drop-shadow(0 2px 8px #a855f750);
        }
        .quick-link-card h6 { color: #e0e0e0; }
        /* Tooltip Custom */
        .tooltip-inner {
            background-color: #4b0082 !important;
            color: #fff !important;
            font-weight: 500;
            border-radius: .7rem;
            box-shadow: 0 2px 8px #6a0dad33;
            font-size: 1rem;
        }
        .tooltip.bs-tooltip-top .tooltip-arrow::before {
            border-top-color: #4b0082 !important;
        }
        /* Footer */
        .dashboard-footer {
            color: #e0e0e0;
            opacity: .88;
            font-size: 0.99rem;
            text-align: center;
            margin-top: 2rem;
            margin-bottom: 1rem;
            letter-spacing: 0.01em;
        }
        @media (max-width: 575px) {
          .section-header { padding: 1.2rem 0.7rem !important; border-radius: 1.1rem; }
          .info-card .icon-bg { font-size: 2.1rem; }
          .info-card { border-radius: 1.1rem; }
          .quick-link-card { border-radius: 1.1rem; }
        }
    </style>
</head>
<body>
<!-- ========== BG DECORATION ========== -->
<div class="bg-decor">
    <svg viewBox="0 0 1440 400" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0 170 Q360 270 720 120 T1440 190" stroke="#a855f7" stroke-width="2.1"/>
        <path d="M0 270 Q360 370 720 220 T1440 290" stroke="#fff" stroke-width="1.2" stroke-dasharray="12,14"/>
        <path d="M0 90 Q360 190 720 40 T1440 110" stroke="#6a0dad" stroke-width="1.3"/>
    </svg>
</div>
<!-- ========== NAVBAR ========== -->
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
          <a class="nav-link active fw-bold" href="dashboard.php">
            <i class="bi bi-house me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="karyawan.php">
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

<!-- ========== HEADER SELAMAT DATANG ========== -->
<div class="container section-header rounded-3 px-4 py-3 mt-4 mb-4">
  <div class="d-flex align-items-center">
    <i class="bi bi-person-circle fs-1 me-3"></i>
    <div>
      <h2 class="fw-bold display-6 mb-0">Selamat datang, <span class="text-primary"><?= htmlspecialchars($_SESSION['admin']) ?></span>!</h2>
      <div class="mt-1" style="font-size:1.08rem;color:#e0e0e0;">Ini adalah dashboard utama Sistem Pendukung Keputusan Karyawan</div>
    </div>
  </div>
</div>

<!-- ========== STATISTIK / INFO BOXES ========== -->
<div class="container mb-4">
  <div class="row g-3">
    <!-- JUMLAH KARYAWAN -->
    <div class="col-lg-4 col-md-6">
      <div class="card info-card position-relative p-4">
        <div class="icon-bg"><i class="bi bi-bar-chart"></i></div>
        <div class="d-flex align-items-center mb-2">
          <div class="icon-front me-2"><i class="bi bi-bar-chart"></i></div>
          <div class="fw-semibold fs-5">Karyawan</div>
        </div>
        <div class="fs-2 fw-bold"><?= $jml_karyawan ?></div>
        <div class="small">Total Karyawan</div>
      </div>
    </div>
    <!-- JUMLAH KRITERIA -->
    <div class="col-lg-4 col-md-6">
      <div class="card info-card position-relative p-4">
        <div class="icon-bg"><i class="bi bi-tags"></i></div>
        <div class="d-flex align-items-center mb-2">
          <div class="icon-front me-2"><i class="bi bi-tags"></i></div>
          <div class="fw-semibold fs-5">Kriteria</div>
        </div>
        <div class="fs-2 fw-bold"><?= $jml_kriteria ?></div>
        <div class="small">Total Kriteria</div>
      </div>
    </div>
    <!-- SUDAH DINILAI -->
    <div class="col-lg-4 col-md-12">
      <div class="card info-card position-relative p-4">
        <div class="icon-bg"><i class="bi bi-check2-circle"></i></div>
        <div class="d-flex align-items-center mb-2">
          <div class="icon-front me-2"><i class="bi bi-check2-circle"></i></div>
          <div class="fw-semibold fs-5">Sudah Dinilai</div>
        </div>
        <div class="fs-2 fw-bold"><?= $jml_penilaian ?></div>
        <div class="small">Karyawan Dinilai</div>
      </div>
    </div>
  </div>
</div>

<!-- ========== NAVIGASI CEPAT ========== -->
<div class="container mb-5">
  <div class="row g-3">
    <div class="col-md-4 col-12">
      <a href="karyawan.php" class="text-decoration-none">
        <div class="card quick-link-card p-3 text-center h-100" data-bs-toggle="tooltip" title="Lihat Data Karyawan">
          <div class="quick-link-icon"><i class="bi bi-person-lines-fill"></i></div>
          <h6 class="fw-bold mb-0">Data Karyawan</h6>
        </div>
      </a>
    </div>
    <div class="col-md-4 col-12">
      <a href="kriteria.php" class="text-decoration-none">
        <div class="card quick-link-card p-3 text-center h-100" data-bs-toggle="tooltip" title="Lihat Data Kriteria">
          <div class="quick-link-icon"><i class="bi bi-sliders"></i></div>
          <h6 class="fw-bold mb-0">Data Kriteria</h6>
        </div>
      </a>
    </div>
    <div class="col-md-4 col-12">
      <a href="proses_saw.php" class="text-decoration-none">
        <div class="card quick-link-card p-3 text-center h-100" data-bs-toggle="tooltip" title="Proses SAW">
          <div class="quick-link-icon"><i class="bi bi-diagram-3"></i></div>
          <h6 class="fw-bold mb-0">Proses SAW</h6>
        </div>
      </a>
    </div>
  </div>
</div>

<footer class="dashboard-footer">
    &copy; 2025 SPK Karyawan. All rights reserved.by Ichi
</footer>
<!-- Bootstrap & Tooltip -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  tooltipTriggerList.forEach(function(el) { new bootstrap.Tooltip(el) });
</script>
</body>
</html>
