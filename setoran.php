<?php
// setoran.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get kategori setoran
$query_kategori = "SELECT * FROM categories 
                   WHERE (id_user = $user_id OR id_user IS NULL) 
                   AND jenis = 'pemasukan' 
                   ORDER BY nama_kategori";
$categories = mysqli_query($conn, $query_kategori);

$saldo_utama = getSaldoUtama($conn, $user_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori = (int)$_POST['id_kategori'];
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $jumlah = (float)$_POST['jumlah'];
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $metode = mysqli_real_escape_string($conn, $_POST['metode']);
    
    if ($jumlah <= 0) {
        $error = 'Jumlah setoran harus lebih dari 0!';
    } elseif ($jumlah > 100000000) {
        $error = 'Jumlah setoran maksimal Rp 100.000.000!';
    } else {
        // Update saldo utama
        $saldo_baru = $saldo_utama + $jumlah;
        $update = "UPDATE users SET saldo_utama = $saldo_baru WHERE id_user = $user_id";
        
        if (mysqli_query($conn, $update)) {
            // Insert transaksi
            $query = "INSERT INTO transactions (id_user, id_kategori, tanggal, jenis, jumlah, deskripsi) 
                      VALUES ($user_id, $id_kategori, '$tanggal', 'setoran', $jumlah, '$deskripsi')";
            
            if (mysqli_query($conn, $query)) {
                $_SESSION['success'] = 'Setoran berhasil! Saldo utama bertambah.';
                header('Location: transaksi.php');
                exit();
            } else {
                $error = 'Gagal mencatat transaksi: ' . mysqli_error($conn);
            }
        } else {
            $error = 'Gagal mengupdate saldo: ' . mysqli_error($conn);
        }
    }
}

$title = 'Setoran Tunai';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="max-width: 600px; margin: 0 auto;">
        <h1 style="font-size: 1.8rem; margin-bottom: 0.5rem;">
            <i class="fas fa-hand-holding-usd" style="color: var(--success);"></i> Setoran Tunai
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
                    <label class="form-label">Metode Setoran</label>
                    <select name="metode" class="form-control" required>
                        <option value="tunai">Tunai</option>
                        <option value="transfer_bank">Transfer Bank</option>
                        <option value="e_wallet">E-Wallet</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <select name="id_kategori" class="form-control" required>
                        <option value="">Pilih Kategori</option>
                        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?= $cat['id_kategori'] ?>">
                                <?= htmlspecialchars($cat['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tanggal Setoran</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Jumlah (Rp)</label>
                    <input type="number" name="jumlah" class="form-control" placeholder="Masukkan nominal setoran" min="1" required>
                    <small style="color: var(--gray);">Maksimal Rp 100.000.000</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" placeholder="Contoh: Setoran gaji bulan Juli"></textarea>
                </div>
                
                <button type="submit" class="btn btn-success" style="width: 100%;">
                    <i class="fas fa-hand-holding-usd"></i> Setor Sekarang
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>