<?php
// target.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM savings_goals WHERE id_goal = $id AND id_user = $user_id");
    $_SESSION['success'] = 'Target berhasil dihapus!';
    header('Location: target.php');
    exit();
}

// Get goals
$query = "SELECT * FROM savings_goals WHERE id_user = $user_id ORDER BY status ASC, tanggal_target ASC";
$goals = mysqli_query($conn, $query);

$title = 'Target Menabung';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <h1 style="font-size: 1.8rem;">
            <i class="fas fa-bullseye" style="color: var(--primary);"></i> Target Menabung
        </h1>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="transfer_target.php" class="btn btn-primary">
                <i class="fas fa-arrow-right"></i> Transfer ke Target
            </a>
            <a href="tambah_target.php" class="btn btn-success">
                <i class="fas fa-plus"></i> Buat Target
            </a>
        </div>
    </div>

    <div class="card">
        <?php if (mysqli_num_rows($goals) > 0): ?>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <?php while ($goal = mysqli_fetch_assoc($goals)): 
                    $progress = $goal['target_jumlah'] > 0 ? ($goal['jumlah_terkumpul'] / $goal['target_jumlah'] * 100) : 0;
                    $progress = min($progress, 100);
                    
                    $status_badge = '';
                    if ($goal['status'] == 'aktif') $status_badge = 'badge-aktif';
                    elseif ($goal['status'] == 'tercapai') $status_badge = 'badge-tercapai';
                    else $status_badge = 'badge-gagal';
                    
                    $sisa = $goal['target_jumlah'] - $goal['jumlah_terkumpul'];
                ?>
                    <div class="card" style="box-shadow: var(--shadow);">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                            <div>
                                <h3 style="font-size: 1.1rem;"><?= htmlspecialchars($goal['nama_goal']) ?></h3>
                                <span class="badge <?= $status_badge ?>" style="margin-top: 4px;">
                                    <?= ucfirst($goal['status']) ?>
                                </span>
                            </div>
                            <div style="display: flex; gap: 6px;">
                                <?php if ($goal['status'] == 'aktif'): ?>
                                    <a href="transfer_target.php?id=<?= $goal['id_goal'] ?>" class="btn btn-primary btn-sm" title="Transfer ke target">
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                    <a href="edit_target.php?id=<?= $goal['id_goal'] ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="target.php?delete=<?= $goal['id_goal'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus target ini?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div style="margin: 12px 0;">
                            <div style="display: flex; justify-content: space-between; font-weight: 600;">
                                <span><?= rupiah($goal['jumlah_terkumpul']) ?></span>
                                <span><?= rupiah($goal['target_jumlah']) ?></span>
                            </div>
                            <div class="progress-wrapper">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= $progress ?>%;"></div>
                                </div>
                                <div class="progress-label">
                                    <span><?= round($progress, 1) ?>% terkumpul</span>
                                    <span>Target: <?= tanggalIndo($goal['tanggal_target']) ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($goal['status'] == 'aktif'): ?>
                            <div style="display: flex; justify-content: space-between; font-size: 0.85rem; color: var(--gray);">
                                <span>Sisa: <?= rupiah($sisa) ?></span>
                                <span>
                                    <?php 
                                    $hari = date_diff(date_create($goal['tanggal_target']), date_create('now'))->days;
                                    echo $hari . ' hari tersisa';
                                    ?>
                                </span>
                            </div>
                            <?php if ($sisa > 0): ?>
                                <div style="margin-top: 10px;">
                                    <a href="transfer_target.php?id=<?= $goal['id_goal'] ?>" class="btn btn-primary btn-sm" style="width: 100%; justify-content: center;">
                                        <i class="fas fa-arrow-right"></i> Transfer ke Target
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php elseif ($goal['status'] == 'tercapai'): ?>
                            <div style="color: var(--success); font-weight: 600; margin-top: 8px;">
                                <i class="fas fa-check-circle"></i> 🎉 Selamat! Target tercapai!
                            </div>
                        <?php else: ?>
                            <div style="color: var(--danger); font-weight: 600; margin-top: 8px;">
                                <i class="fas fa-times-circle"></i> Target belum tercapai tepat waktu
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-bullseye"></i>
                <h3>Belum Ada Target</h3>
                <p>Buat target menabung untuk memotivasi dirimu!</p>
                <a href="tambah_target.php" class="btn btn-success" style="margin-top: 1rem;">
                    <i class="fas fa-plus"></i> Buat Target
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>