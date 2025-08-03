<?php
session_start();
include 'config/db.php';
$error = "";

// login.php
if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $username = htmlspecialchars($username);
    $password = htmlspecialchars($password);

    $stmt = $conn->prepare("SELECT * FROM admin WHERE username = ? AND password = ?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $_SESSION['admin'] = $user['username'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username atau Password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin | SPK Karyawan</title>
    <!-- Bootstrap 5.3 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #121212 0%, #1e1e1e 60%, #6a0dad 100%);
            color: #e0e0e0;
            position: relative;
            overflow-x: hidden;
        }
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        /* Glassmorphism card */
        .login-card {
            background: rgba(30, 30, 40, 0.77);
            border-radius: 2.2rem;
            box-shadow: 0 8px 40px 0 rgba(106,13,173,0.15), 0 2px 16px 0 rgba(0,0,0,0.12);
            backdrop-filter: blur(13px) saturate(160%);
            -webkit-backdrop-filter: blur(13px) saturate(160%);
            padding: 2.5rem 2rem 2rem 2rem;
            max-width: 410px;
            width: 100%;
            z-index: 2;
            border: 1.2px solid rgba(155,89,182,0.16);
        }
        .login-logo {
            font-size: 2.7rem;
            color: #a855f7;
            margin-bottom: .6rem;
            filter: drop-shadow(0 2px 6px #a855f765);
        }
        .form-control {
            background: #2c2c2c;
            color: #fff;
            border: 1.5px solid #232323;
            border-radius: 1rem;
            font-size: 1.07rem;
            font-weight: 500;
            transition: all .15s;
        }
        .form-control:focus {
            border-color: #a855f7;
            box-shadow: 0 0 0 0.12rem #a855f7b0;
            background: #252525;
            color: #fff;
        }
        .input-group-text {
            background: transparent;
            color: #a855f7;
            border: none;
            font-size: 1.2rem;
        }
        .btn-login {
            background: linear-gradient(90deg, #a855f7 0%, #4a00e0 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            border-radius: 1.3rem;
            box-shadow: 0 2px 16px 0 #a855f71a;
            transition: all .18s;
            letter-spacing: .01em;
        }
        .btn-login:hover, .btn-login:focus {
            background: linear-gradient(-90deg, #6a0dad 0%, #a855f7 100%);
            color: #fff;
            box-shadow: 0 4px 32px 0 #a855f780, 0 2px 12px #4a00e090;
        }
        .alert-danger {
            background: rgba(139,0,0,0.8);
            color: #fff;
            border: none;
            border-radius: 1.1rem;
            font-weight: 500;
            box-shadow: 0 2px 16px #b2222225;
        }
        .login-bg-icon {
            position: absolute;
            bottom: -65px;
            right: -70px;
            font-size: 9.8rem;
            color: #a855f720;
            z-index: 1;
            pointer-events: none;
            user-select: none;
        }
        /* Decorative lines/patterns */
        .bg-decoration {
            position: absolute;
            top: 2%;
            left: -18vw;
            width: 140vw;
            height: 120vh;
            pointer-events: none;
            z-index: 0;
        }
        .bg-decoration svg {
            width: 100%;
            height: 100%;
            opacity: 0.18;
            filter: blur(0.5px);
        }
        /* Responsiveness */
        @media (max-width: 576px) {
            .login-card { padding: 1.3rem 0.5rem 1.2rem 0.5rem; border-radius: 1.2rem; }
            .login-bg-icon { font-size: 6.1rem; bottom: -30px; right: -28px;}
            .bg-decoration { left: -38vw; width: 200vw; }
        }
    </style>
</head>
<body>
<div class="login-wrapper">
    <!-- Decorative SVG lines background -->
    <div class="bg-decoration">
        <svg viewBox="0 0 1440 350" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 170 Q360 270 720 120 T1440 190" stroke="#a855f7" stroke-width="1.6"/>
            <path d="M0 270 Q360 370 720 220 T1440 290" stroke="#fff" stroke-width="1.1" stroke-dasharray="9,9"/>
            <path d="M0 90 Q360 190 720 40 T1440 110" stroke="#4a00e0" stroke-width="1.3"/>
        </svg>
    </div>
    <div class="position-relative w-100 d-flex justify-content-center">
        <div class="login-card shadow-lg">
            <div class="d-flex flex-column align-items-center">
                <!-- Logo / Icon Atas -->
                <div class="login-logo mb-1">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h3 class="fw-bold text-white text-center mb-3 mt-1">Login Admin</h3>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 fade show mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle fs-5"></i>
                    <span><?= $error ?></span>
                </div>
            <?php endif; ?>
            <form method="POST" class="mb-2">
                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold text-light">Username</label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" id="username" class="form-control" placeholder="Masukkan username" required autofocus autocomplete="username">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold text-light">Password</label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" required autocomplete="current-password">
                    </div>
                </div>
                <button type="submit" name="login" class="btn btn-login w-100 mt-2 py-2 rounded-3 d-flex justify-content-center align-items-center gap-2 fs-5">
                    <i class="bi bi-box-arrow-in-right"></i> <span>Login</span>
                </button>
            </form>
            <div class="login-bg-icon d-none d-md-block"><i class="bi bi-moon-stars"></i></div>
        </div>
    </div>
</div>
<footer>
    <div class="container">
        <p class="text-center mt-3" style="color:#cccccc;font-size:0.96rem;">&copy; 2025 SPK Karyawan. All rights reserved. by Ichi</p>
    </div>
</footer>
</body>
</html>
