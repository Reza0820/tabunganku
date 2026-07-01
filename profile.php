<?php
// profile.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Get user data
$query = "SELECT * FROM users WHERE id_user = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

$error = '';
$success = '';

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    $foto = $user['foto_profil'];
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== 4) {
        $upload = uploadFile($_FILES['foto_profil'], 'uploads/profiles', ['jpg', 'jpeg', 'png']);
        if ($upload) {
            $foto = $upload;
        }
    }
    
    $query = "UPDATE users SET 
              nama_lengkap = '$nama_lengkap',
              email = '$email',
              foto_profil = '$foto'
              WHERE id_user = $user_id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['nama'] = $nama_lengkap;
        $success = 'Profil berhasil diupdate!';
        // Refresh data
        $result = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $user_id");
        $user = mysqli_fetch_assoc($result);
    } else {
        $error = 'Gagal mengupdate profil: ' . mysqli_error($conn);
    }
}

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if (password_verify($current, $user['password'])) {
        if (strlen($new) < 6) {
            $error = 'Password baru minimal 6 karakter!';
        } elseif ($new !== $confirm) {
            $error = 'Konfirmasi password tidak cocok!';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $query = "UPDATE users SET password = '$hashed' WHERE id_user = $user_id";
            if (mysqli_query($conn, $query)) {
                $success = 'Password berhasil diubah!';
            } else {
                $error = 'Gagal mengubah password!';
            }
        }
    } else {
        $error = 'Password saat ini salah!';
    }
}

$title = 'Profil';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <h1 style="font-size: 1.8rem; margin-bottom: 1.5rem;">
        <i class="fas fa-user" style="color: var(--primary);"></i> Profil Saya
    </h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $success ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
        </div>
    <?php endif; ?>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <!-- Profile Info -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-id-card"></i> Informasi Profil
                </div>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update_profile" value="1">
                
                <div style="text-align: center; margin-bottom: 1.5rem;">
                    <img src="<?= $user['foto_profil'] ? '../' . $user['foto_profil'] : 'assets/images/download.jpg' ?>" 
                         alt="Profile" class="profile-avatar" style="width: 100px; height: 100px;">
                    <div style="margin-top: 8px;">
                        <input type="file" name="foto_profil" class="form-control" accept="image/*" style="display: inline-block; width: auto; max-width: 100%;">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled style="background: #f5f5f5;">
                    <small style="color: var(--gray);">Username tidak dapat diubah</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Saldo Awal</label>
                    <input type="text" class="form-control" value="<?= rupiah($user['saldo_awal']) ?>" disabled style="background: #f5f5f5; font-weight: 600; color: var(--primary);">
                    <small style="color: var(--gray);">Saldo awal hanya bisa diatur saat pendaftaran</small>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Profil
                </button>
            </form>
        </div>
        
        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-lock"></i> Ubah Password
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                
                <div class="form-group">
                    <label class="form-label">Password Saat Ini</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password Baru</label>
                    <input type="password" name="new_password" class="form-control" placeholder="Minimal 6 karakter" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-key"></i> Ubah Password
                </button>
            </form>
            
            <hr style="margin: 1.5rem 0; border-color: #f1f1f5;">
            
            <!-- Delete Account -->
            <div style="border: 2px solid #FFEEEE; border-radius: var(--radius-sm); padding: 1.5rem; background: #FFF8F8;">
                <h4 style="color: var(--danger); margin-bottom: 8px;">
                    <i class="fas fa-exclamation-triangle"></i> Hapus Akun
                </h4>
                <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 1rem;">
                    Menghapus akun akan menghilangkan semua data transaksi dan target Anda secara permanen.
                </p>
                <a href="hapus_akun.php" class="btn btn-danger" onclick="return confirm('Yakin ingin menghapus akun? Semua data akan hilang!')">
                    <i class="fas fa-trash"></i> Hapus Akun
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>