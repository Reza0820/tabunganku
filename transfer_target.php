<?php
// transfer_target.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

$saldo_utama = getSaldoUtama($conn, $user_id);

// Get target aktif
$target_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$query_targets = "SELECT * FROM savings_goals 
                  WHERE id_user = $user_id AND status = 'aktif' 
                  ORDER BY tanggal_target ASC";
$targets = mysqli_query($conn, $query_targets);

// Jika ada id dari GET, select target tersebut
$selected_target = null;
if ($target_id > 0) {
    $query = "SELECT * FROM savings_goals WHERE id_goal = $target_id AND id_user = $user_id AND status = 'aktif'";
    $result = mysqli_query($conn, $query);
    if (mysqli_num_rows($result) > 0) {
        $selected_target = mysqli_fetch_assoc($result);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_goal = (int)$_POST['id_goal'];
    $jumlah = (float)$_POST['jumlah'];
    
    // Get target
    $query = "SELECT * FROM savings_goals WHERE id_goal = $id_goal AND id_user = $user_id AND status = 'aktif'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) === 0) {
        $error = 'Target tidak ditemukan atau sudah tidak aktif!';
    } elseif ($jumlah <= 0) {
        $error = 'Jumlah transfer harus lebih dari 0!';
    } elseif ($jumlah > $saldo_utama) {
        $error = 'Saldo utama tidak mencukupi! Saldo saat ini: ' . rupiah($saldo_utama);
    } else {
        $target = mysqli_fetch_assoc($result);
        
        // Hitung sisa target
        $sisa_target = $target['target_jumlah'] - $target['jumlah_terkumpul'];
        if ($jumlah > $sisa_target) {
            $error = 'Jumlah transfer melebihi sisa target! Sisa: ' . rupiah($sisa_target);
        } else {
            // Update saldo utama
            $saldo_baru = $saldo_utama - $jumlah;
            $update_saldo = "UPDATE users SET saldo_utama = $saldo_baru WHERE id_user = $user_id";
            
            // Update jumlah terkumpul target
            $jumlah_baru = $target['jumlah_terkumpul'] + $jumlah;
            $update_target = "UPDATE savings_goals SET jumlah_terkumpul = $jumlah_baru 
                             WHERE id_goal = $id_goal AND id_user = $user_id";
            
            // Cek apakah target tercapai
            $status_target = 'aktif';
            if ($jumlah_baru >= $target['target_jumlah']) {
                $status_target = 'tercapai';
                $update_target = "UPDATE savings_goals SET jumlah_terkumpul = $jumlah_baru, status = 'tercapai' 
                                 WHERE id_goal = $id_goal AND id_user = $user_id";
            }
            
            if (mysqli_query($conn, $update_saldo) && mysqli_query($conn, $update_target)) {
                // Insert transaksi
                $deskripsi = "Transfer ke target: " . $target['nama_goal'];
                $query_trans = "INSERT INTO transactions 
                               (id_user, id_kategori, tanggal, jenis, jumlah, deskripsi) 
                               VALUES ($user_id, 3, CURDATE(), 'transfer_target', $jumlah, '$deskripsi')";
                mysqli_query($conn, $query_trans);
                
                $_SESSION['success'] = 'Transfer ke target berhasil!';
                if ($status_target == 'tercapai') {
                    $_SESSION['success'] .= ' 🎉 Selamat! Target "' . $target['nama_goal'] . '" tercapai!';
                }
                header('Location: target.php');
                exit();
            } else {
                $error = 'Gagal melakukan transfer: ' . mysqli_error($conn);
            }
        }
    }
}

$title = 'Transfer ke Target';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="max-width: 600px; margin: 0 auto;">
        <h1 style="font-size: 1.8rem; margin-bottom: 0.5rem;">
            <i class="fas fa-arrow-right" style="color: var(--primary);"></i> Transfer ke Target Menabung
        </h1>
        <p style="color: var(--gray); margin-bottom: 1.5rem;">
            Saldo utama saat ini: <strong style="color: var(--primary); font-size: 1.2rem;"><?= rupiah($saldo_utama) ?></strong>
        </p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Pilih Target</label>
                    <select name="id_goal" class="form-control" required>
                        <option value="">Pilih Target</option>
                        <?php 
                        mysqli_data_seek($targets, 0);
                        while ($target = mysqli_fetch_assoc($targets)): 
                            $sisa = $target['target_jumlah'] - $target['jumlah_terkumpul'];
                            $selected = ($selected_target && $selected_target['id_goal'] == $target['id_goal']) ? 'selected' : '';
                        ?>
                            <option value="<?= $target['id_goal'] ?>" <?= $selected ?>>
                                <?= htmlspecialchars($target['nama_goal']) ?> 
                                (Sisa: <?= rupiah($sisa) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Jumlah Transfer (Rp)</label>
                    <input type="number" name="jumlah" class="form-control" placeholder="Masukkan nominal transfer" min="1" required>
                    <small style="color: var(--gray);">Maksimal saldo utama atau sisa target</small>
                </div>
                
                <?php if ($selected_target): ?>
                    <div class="transfer-card" style="margin-bottom: 1.5rem;">
                        <h4 style="margin-bottom: 4px;"><?= htmlspecialchars($selected_target['nama_goal']) ?></h4>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Terkumpul: <?= rupiah($selected_target['jumlah_terkumpul']) ?></span>
                            <span>Target: <?= rupiah($selected_target['target_jumlah']) ?></span>
                        </div>
                        <?php 
                        $progress = $selected_target['target_jumlah'] > 0 ? 
                                   ($selected_target['jumlah_terkumpul'] / $selected_target['target_jumlah'] * 100) : 0;
                        $progress = min($progress, 100);
                        ?>
                        <div class="progress-wrapper">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= $progress ?>%;"></div>
                            </div>
                        </div>
                        <div style="margin-top: 8px; color: var(--gray);">
                            Sisa: <?= rupiah($selected_target['target_jumlah'] - $selected_target['jumlah_terkumpul']) ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-arrow-right"></i> Transfer Sekarang
                </button>
            </form>
        </div>
        
        <div style="margin-top: 1rem;">
            <a href="target.php" class="btn btn-outline" style="width: 100%;">
                <i class="fas fa-arrow-left"></i> Kembali ke Target
            </a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>