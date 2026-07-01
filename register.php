<?php
// register.php
require_once 'config/database.php';
require_once 'includes/functions.php';

redirectIfLoggedIn();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    
    // Validasi
    if (empty($username) || empty($email) || empty($password) || empty($nama_lengkap)) {
        $error = 'Semua field wajib diisi!';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        // Cek username sudah ada
        $check = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' OR email = '$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = 'Username atau email sudah terdaftar!';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (username, email, password, nama_lengkap) 
                      VALUES ('$username', '$email', '$hashed', '$nama_lengkap')";
            
            if (mysqli_query($conn, $query)) {
                $_SESSION['success'] = 'Pendaftaran berhasil! Silakan login.';
                header('Location: login.php');
                exit();
            } else {
                $error = 'Terjadi kesalahan, silakan coba lagi.';
            }
        }
    }
}

$title = 'Daftar';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - TabunganKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f5f3ff 0%, #e8e6ff 100%);
            padding: 1.5rem;
        }
        .auth-card {
            background: white;
            border-radius: 24px;
            padding: 3rem;
            max-width: 440px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(108, 99, 255, 0.15);
        }
        .auth-logo {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .auth-logo i {
            font-size: 2.5rem;
            color: var(--primary);
            background: #f0eeff;
            padding: 0.8rem;
            border-radius: 16px;
        }
        .auth-logo h1 {
            font-size: 1.6rem;
            margin-top: 0.3rem;
        }
        .auth-logo span {
            color: var(--primary);
        }
        .auth-subtitle {
            text-align: center;
            color: var(--gray);
            margin-bottom: 1.5rem;
        }
        .auth-link {
            text-align: center;
            margin-top: 1.2rem;
            color: var(--gray);
        }
        .auth-link a {
            color: var(--primary);
            font-weight: 600;
        }
        .auth-link a:hover {
            text-decoration: underline;
        }
        .btn-auth {
            width: 100%;
            padding: 14px;
            font-size: 1rem;
        }
        @media (max-width: 480px) {
            .auth-card {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">
                <i class="fas fa-user-plus"></i>
                <h1>Tabungan<span>Ku</span></h1>
            </div>
            <p class="auth-subtitle">Buat akun baru gratis</p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" placeholder="Masukkan nama lengkap" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Pilih username" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="Masukkan email" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Konfirmasi Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-auth">
                    <i class="fas fa-user-plus"></i> Daftar
                </button>
            </form>
            
            <div class="auth-link">
                Sudah punya akun? <a href="login.php">Login</a>
            </div>
        </div>
    </div>
</body>
</html>