<?php
// transaksi.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Filter
$filter_jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$filter_tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : '';

$where = "t.id_user = $user_id";
if ($filter_jenis && in_array($filter_jenis, ['pemasukan', 'pengeluaran', 'setoran', 'penarikan', 'transfer_target'])) {
    $where .= " AND t.jenis = '$filter_jenis'";
}
if ($filter_tanggal) {
    $where .= " AND t.tanggal = '$filter_tanggal'";
}

$query = "SELECT t.*, c.nama_kategori, c.icon, c.warna 
          FROM transactions t
          JOIN categories c ON t.id_kategori = c.id_kategori
          WHERE $where
          ORDER BY t.tanggal DESC, t.created_at DESC";
$transactions = mysqli_query($conn, $query);

$title = 'Transaksi';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <h1 style="font-size: 1.8rem;">
            <i class="fas fa-exchange-alt" style="color: var(--primary);"></i> Riwayat Transaksi
        </h1>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="setoran.php" class="btn btn-success btn-sm">
                <i class="fas fa-hand-holding-usd"></i> Setor
            </a>
            <a href="penarikan.php" class="btn btn-danger btn-sm">
                <i class="fas fa-money-bill-wave"></i> Tarik
            </a>
            <a href="tambah_transaksi.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah
            </a>
        </div>
    </div>

    <!-- Filter -->
    <div class="card" style="margin-bottom: 1.5rem;">
        <form method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Jenis</label>
                <select name="jenis" class="form-control" style="width: 160px;">
                    <option value="">Semua</option>
                    <option value="pemasukan" <?= $filter_jenis == 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
                    <option value="setoran" <?= $filter_jenis == 'setoran' ? 'selected' : '' ?>>Setoran</option>
                    <option value="pengeluaran" <?= $filter_jenis == 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
                    <option value="penarikan" <?= $filter_jenis == 'penarikan' ? 'selected' : '' ?>>Penarikan</option>
                    <option value="transfer_target" <?= $filter_jenis == 'transfer_target' ? 'selected' : '' ?>>Transfer Target</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Tanggal</label>
                <input type="date" name="tanggal" class="form-control" value="<?= $filter_tanggal ?>" style="width: 180px;">
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Filter
            </button>
            <a href="transaksi.php" class="btn btn-outline">
                <i class="fas fa-times"></i> Reset
            </a>
        </form>
    </div>

    <!-- Table -->
    <div class="card">
        <?php if (mysqli_num_rows($transactions) > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kategori</th>
                            <th>Jenis</th>
                            <th>Jumlah</th>
                            <th>Deskripsi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($transactions)): 
                            $jenis_label = '';
                            $jenis_color = '';
                            $badge_jenis = '';
                            
                            if ($row['jenis'] == 'pemasukan' || $row['jenis'] == 'setoran') {
                                $jenis_color = 'var(--success)';
                                $jenis_label = '+';
                                $badge_jenis = 'badge-pemasukan';
                            } elseif ($row['jenis'] == 'transfer_target') {
                                $jenis_color = 'var(--primary)';
                                $jenis_label = '→';
                                $badge_jenis = 'badge-aktif';
                            } else {
                                $jenis_color = 'var(--danger)';
                                $jenis_label = '-';
                                $badge_jenis = 'badge-pengeluaran';
                            }
                            
                            $jenis_display = ucfirst(str_replace('_', ' ', $row['jenis']));
                        ?>
                            <tr>
                                <td><?= tanggalIndo($row['tanggal']) ?></td>
                                <td>
                                    <span class="kategori-badge" style="background: <?= $row['warna'] ?>20; color: <?= $row['warna'] ?>;">
                                        <span class="color-dot" style="background: <?= $row['warna'] ?>;"></span>
                                        <?= htmlspecialchars($row['nama_kategori']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $badge_jenis ?>">
                                        <?= $jenis_display ?>
                                    </span>
                                </td>
                                <td style="font-weight: 600; color: <?= $jenis_color ?>;">
                                    <?= $jenis_label ?> <?= rupiah($row['jumlah']) ?>
                                </td>
                                <td><?= htmlspecialchars($row['deskripsi'] ?: '-') ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($row['jenis'] != 'transfer_target'): ?>
                                            <a href="edit_transaksi.php?id=<?= $row['id_transaksi'] ?>" class="btn btn-warning btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="hapus_transaksi.php?id=<?= $row['id_transaksi'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus transaksi ini?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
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
                <div style="display: flex; gap: 0.5rem; justify-content: center; margin-top: 1rem; flex-wrap: wrap;">
                    <a href="setoran.php" class="btn btn-success">
                        <i class="fas fa-hand-holding-usd"></i> Setor
                    </a>
                    <a href="penarikan.php" class="btn btn-danger">
                        <i class="fas fa-money-bill-wave"></i> Tarik
                    </a>
                    <a href="tambah_transaksi.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Catat
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>