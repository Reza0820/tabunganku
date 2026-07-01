<?php
// dashboard.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];

// Get stats
$saldo_utama = getSaldoUtama($conn, $user_id);
$total_pemasukan = getTotalPemasukan($conn, $user_id);
$total_pengeluaran = getTotalPengeluaran($conn, $user_id);
$total_target = getTotalTarget($conn, $user_id);

// Get recent transactions
$query_trans = "SELECT t.*, c.nama_kategori, c.icon, c.warna 
                FROM transactions t
                JOIN categories c ON t.id_kategori = c.id_kategori
                WHERE t.id_user = $user_id
                ORDER BY t.tanggal DESC, t.created_at DESC
                LIMIT 5";
$transactions = mysqli_query($conn, $query_trans);

// Get active savings goals
$query_goals = "SELECT * FROM savings_goals 
                 WHERE id_user = $user_id AND status = 'aktif'
                 ORDER BY tanggal_target ASC
                 LIMIT 3";
$goals = mysqli_query($conn, $query_goals);

$title = 'Dashboard';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 1.8rem;">Halo, <?= htmlspecialchars($nama) ?>! 👋</h1>
        <p style="color: var(--gray);">Kelola keuanganmu dengan mudah di TabunganKu.</p>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions" style="margin-bottom: 2rem;">
        <a href="setoran.php" class="btn btn-success">
            <i class="fas fa-hand-holding-usd"></i> Setor Tunai
        </a>
        <a href="penarikan.php" class="btn btn-danger">
            <i class="fas fa-money-bill-wave"></i> Tarik Tunai
        </a>
        <a href="transfer_target.php" class="btn btn-primary">
            <i class="fas fa-arrow-right"></i> Transfer ke Target
        </a>
        <a href="tambah_transaksi.php" class="btn btn-warning">
            <i class="fas fa-plus"></i> Catat Transaksi
        </a>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-wallet"></i></div>
            <div class="stat-label">Saldo Utama</div>
            <div class="stat-value primary"><?= rupiah($saldo_utama) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-arrow-up"></i></div>
            <div class="stat-label">Total Pemasukan</div>
            <div class="stat-value success"><?= rupiah($total_pemasukan) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-arrow-down"></i></div>
            <div class="stat-label">Total Pengeluaran</div>
            <div class="stat-value danger"><?= rupiah($total_pengeluaran) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-bullseye"></i></div>
            <div class="stat-label">Total Target Aktif</div>
            <div class="stat-value warning"><?= rupiah($total_target) ?></div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <!-- Recent Transactions -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-clock"></i> Transaksi Terakhir
                </div>
                <a href="transaksi.php" class="btn btn-primary btn-sm">Lihat Semua</a>
            </div>
            
            <?php if (mysqli_num_rows($transactions) > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($transactions)): 
                                $jenis_label = '';
                                $jenis_color = '';
                                if ($row['jenis'] == 'pemasukan' || $row['jenis'] == 'setoran') {
                                    $jenis_color = 'var(--success)';
                                    $jenis_label = '+';
                                } elseif ($row['jenis'] == 'transfer_target') {
                                    $jenis_color = 'var(--primary)';
                                    $jenis_label = '→';
                                } else {
                                    $jenis_color = 'var(--danger)';
                                    $jenis_label = '-';
                                }
                            ?>
                                <tr>
                                    <td><?= tanggalIndo($row['tanggal']) ?></td>
                                    <td>
                                        <span class="kategori-badge" style="background: <?= $row['warna'] ?>20; color: <?= $row['warna'] ?>;">
                                            <span class="color-dot" style="background: <?= $row['warna'] ?>;"></span>
                                            <?= htmlspecialchars($row['nama_kategori']) ?>
                                        </span>
                                        <?php if ($row['jenis'] == 'transfer_target'): ?>
                                            <span style="font-size: 0.7rem; color: var(--primary);">(ke target)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-weight: 600; color: <?= $jenis_color ?>;">
                                        <?= $jenis_label ?> <?= rupiah($row['jumlah']) ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-receipt"></i>
                    <h3>Belum Ada Transaksi</h3>
                    <p>Mulai catat aktivitas keuanganmu sekarang!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Savings Goals -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-bullseye"></i> Target Menabung
                </div>
                <a href="target.php" class="btn btn-primary btn-sm">Lihat Semua</a>
            </div>
            
            <?php if (mysqli_num_rows($goals) > 0): ?>
                <?php while ($goal = mysqli_fetch_assoc($goals)): 
                    $progress = $goal['target_jumlah'] > 0 ? ($goal['jumlah_terkumpul'] / $goal['target_jumlah'] * 100) : 0;
                    $progress = min($progress, 100);
                ?>
                    <div style="margin-bottom: 1.5rem; padding-bottom: 1.5rem; border-bottom: 1px solid #f1f1f5;">
                        <div style="display: flex; justify-content: space-between; font-weight: 600;">
                            <span><?= htmlspecialchars($goal['nama_goal']) ?></span>
                            <span><?= rupiah($goal['jumlah_terkumpul']) ?> / <?= rupiah($goal['target_jumlah']) ?></span>
                        </div>
                        <div class="progress-wrapper">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= $progress ?>%;"></div>
                            </div>
                            <div class="progress-label">
                                <span><?= round($progress, 1) ?>%</span>
                                <span>Target: <?= tanggalIndo($goal['tanggal_target']) ?></span>
                            </div>
                        </div>
                        <div style="margin-top: 8px;">
                            <a href="transfer_target.php?id=<?= $goal['id_goal'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-arrow-right"></i> Transfer ke Target
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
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
</div>

<?php require_once 'includes/footer.php'; ?>