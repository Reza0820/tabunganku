<?php
// tambah_target.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_goal = mysqli_real_escape_string($conn, $_POST['nama_goal']);
    $target_jumlah = (float)$_POST['target_jumlah'];
    $tanggal_target = mysqli_real_escape_string($conn, $_POST['tanggal_target']);
    
    $query = "INSERT INTO savings_goals (id_user, nama_goal, target_jumlah, tanggal_target) 
              VALUES ($user_id, '$nama_goal', $target_jumlah, '$tanggal_target')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = 'Target berhasil dibuat!';
        header('Location: target.php');
        exit();
    } else {
        $error = 'Gagal membuat target: ' . mysqli_error($conn);
    }
}

$title = 'Buat Target';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="max-width: 500px; margin: 0 auto;">
        <h1 style="font-size: 1.8rem; margin-bottom: 1.5rem;">
            <i class="fas fa-plus-circle" style="color: var(--success);"></i> Buat Target Baru
        </h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Nama Target</label>
                    <input type="text" name="nama_goal" class="form-control" placeholder="Contoh: Beli Laptop" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Target Jumlah (Rp)</label>
                    <input type="number" name="target_jumlah" class="form-control" placeholder="Masukkan nominal target" min="1" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Target Tanggal Selesai</label>
                    <input type="date" name="tanggal_target" class="form-control" required>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Buat Target
                    </button>
                    <a href="target.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>