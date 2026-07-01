<?php
// edit_transaksi.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$id = (int)$_GET['id'];

// Get transaction
$query = "SELECT * FROM transactions WHERE id_transaksi = $id AND id_user = $user_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) === 0) {
    header('Location: transaksi.php');
    exit();
}

$transaction = mysqli_fetch_assoc($result);

// Get categories
$query_kategori = "SELECT * FROM categories WHERE id_user = $user_id OR id_user IS NULL ORDER BY jenis, nama_kategori";
$categories = mysqli_query($conn, $query_kategori);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori = (int)$_POST['id_kategori'];
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis']);
    $jumlah = (float)$_POST['jumlah'];
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    $bukti = $transaction['bukti'];
    if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] !== 4) {
        $upload = uploadFile($_FILES['bukti'], 'uploads/bukti', ['jpg', 'jpeg', 'png']);
        if ($upload) {
            $bukti = $upload;
        }
    }
    
    $query = "UPDATE transactions SET 
              id_kategori = $id_kategori,
              tanggal = '$tanggal',
              jenis = '$jenis',
              jumlah = $jumlah,
              deskripsi = '$deskripsi',
              bukti = '$bukti'
              WHERE id_transaksi = $id AND id_user = $user_id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = 'Transaksi berhasil diupdate!';
        header('Location: transaksi.php');
        exit();
    } else {
        $error = 'Gagal mengupdate transaksi: ' . mysqli_error($conn);
    }
}

$title = 'Edit Transaksi';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="max-width: 600px; margin: 0 auto;">
        <h1 style="font-size: 1.8rem; margin-bottom: 1.5rem;">
            <i class="fas fa-edit" style="color: var(--warning);"></i> Edit Transaksi
        </h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Jenis Transaksi</label>
                    <select name="jenis" class="form-control" required onchange="updateKategori(this.value)">
                        <option value="pemasukan" <?= $transaction['jenis'] == 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
                        <option value="pengeluaran" <?= $transaction['jenis'] == 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <select name="id_kategori" class="form-control" required id="kategoriSelect">
                        <?php 
                        mysqli_data_seek($categories, 0);
                        while ($cat = mysqli_fetch_assoc($categories)): 
                        ?>
                            <option value="<?= $cat['id_kategori'] ?>" 
                                    data-jenis="<?= $cat['jenis'] ?>"
                                    <?= $cat['id_kategori'] == $transaction['id_kategori'] ? 'selected' : '' ?>>
                                <?= $cat['is_default'] ? '📌 ' : '' ?> <?= htmlspecialchars($cat['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= $transaction['tanggal'] ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Jumlah (Rp)</label>
                    <input type="number" name="jumlah" class="form-control" value="<?= $transaction['jumlah'] ?>" min="1" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" placeholder="Deskripsi transaksi (opsional)"><?= htmlspecialchars($transaction['deskripsi']) ?></textarea>
                </div>
                
                <?php if ($transaction['bukti']): ?>
                    <div class="form-group">
                        <label class="form-label">Bukti Saat Ini</label>
                        <div>
                            <img src="../<?= $transaction['bukti'] ?>" style="max-width: 200px; border-radius: 8px; border: 2px solid #e8e8f0;">
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label class="form-label">Ganti Bukti (Foto)</label>
                    <input type="file" name="bukti" class="form-control" accept="image/*">
                    <small style="color: var(--gray);">Upload foto bukti transaksi (opsional, max 2MB)</small>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save"></i> Update
                    </button>
                    <a href="transaksi.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateKategori(jenis) {
    const select = document.getElementById('kategoriSelect');
    const options = select.querySelectorAll('option');
    options.forEach(opt => {
        if (opt.value === '') return;
        const dataJenis = opt.getAttribute('data-jenis');
        if (jenis === '') {
            opt.style.display = '';
        } else {
            opt.style.display = dataJenis === jenis ? '' : 'none';
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>