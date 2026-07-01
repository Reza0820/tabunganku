<?php
// edit_target.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$id = (int)$_GET['id'];

// Get goal
$query = "SELECT * FROM savings_goals WHERE id_goal = $id AND id_user = $user_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) === 0) {
    header('Location: target.php');
    exit();
}

$goal = mysqli_fetch_assoc($result);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $tanggal_target = mysqli_real_escape_string($conn, $_POST['tanggal_target']);
    
    $query = "UPDATE savings_goals SET 
              status = '$status',
              tanggal_target = '$tanggal_target'
              WHERE id_goal = $id AND id_user = $user_id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = 'Target berhasil diupdate!';
        header('Location: target.php');
        exit();
    } else {
        $error = 'Gagal mengupdate target: ' . mysqli_error($conn);
    }
}

$title = 'Edit Target';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="max-width: 500px; margin: 0 auto;">
        <h1 style="font-size: 1.8rem; margin-bottom: 1.5rem;">
            <i class="fas fa-edit" style="color: var(--warning);"></i> Edit Target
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
                    <input type="text" class="form-control" value="<?= htmlspecialchars($goal['nama_goal']) ?>" disabled style="background: #f5f5f5;">
                    <small style="color: var(--gray);">Nama target tidak dapat diubah</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Progress</label>
                    <?php 
                    $progress = $goal['target_jumlah'] > 0 ? ($goal['jumlah_terkumpul'] / $goal['target_jumlah'] * 100) : 0;
                    $progress = min($progress, 100);
                    ?>
                    <div style="display: flex; justify-content: space-between;">
                        <span><?= rupiah($goal['jumlah_terkumpul']) ?> terkumpul</span>
                        <span><?= rupiah($goal['target_jumlah']) ?> target</span>
                    </div>
                    <div class="progress-wrapper">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $progress ?>%;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control" required>
                        <option value="aktif" <?= $goal['status'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="tercapai" <?= $goal['status'] == 'tercapai' ? 'selected' : '' ?>>Tercapai</option>
                        <option value="gagal" <?= $goal['status'] == 'gagal' ? 'selected' : '' ?>>Gagal</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Target Tanggal Selesai</label>
                    <input type="date" name="tanggal_target" class="form-control" value="<?= $goal['tanggal_target'] ?>" required>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save"></i> Update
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