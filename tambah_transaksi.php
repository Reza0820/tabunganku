<?php
// tambah_transaksi.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get categories
$query_kategori = "SELECT * FROM categories WHERE id_user = $user_id OR id_user IS NULL ORDER BY jenis, nama_kategori";
$categories = mysqli_query($conn, $query_kategori);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori = (int)$_POST['id_kategori'];
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis']);
    $jumlah = (float)$_POST['jumlah'];
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    $bukti = '';
    if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] !== 4) {
        $upload = uploadFile($_FILES['bukti'], 'uploads/bukti', ['jpg', 'jpeg', 'png']);
        if ($upload) {
            $bukti = $upload;
        }
    }
    
    $query = "INSERT INTO transactions (id_user, id_kategori, tanggal, jenis, jumlah, deskripsi, bukti) 
              VALUES ($user_id, $id_kategori, '$tanggal', '$jenis', $jumlah, '$deskripsi', '$bukti')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = 'Transaksi berhasil ditambahkan!';
        header('Location: transaksi.php');
        exit();
    } else {
        $error = 'Gagal menambahkan transaksi: ' . mysqli_error($conn);
    }
}

$title = 'Tambah Transaksi';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="max-width: 600px; margin: 0 auto;">
        <h1 style="font-size: 1.8rem; margin-bottom: 1.5rem;">
            <i class="fas fa-plus-circle" style="color: var(--primary);"></i> Tambah Transaksi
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
                        <option value="">Pilih Jenis</option>
                        <option value="pemasukan">Pemasukan</option>
                        <option value="pengeluaran">Pengeluaran</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <select name="id_kategori" class="form-control" required id="kategoriSelect">
                        <option value="">Pilih Kategori</option>
                        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?= $cat['id_kategori'] ?>" data-jenis="<?= $cat['jenis'] ?>">
                                <?= $cat['is_default'] ? '📌 ' : '' ?> <?= htmlspecialchars($cat['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Jumlah (Rp)</label>
                    <input type="number" name="jumlah" class="form-control" placeholder="Masukkan nominal" min="1" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" placeholder="Deskripsi transaksi (opsional)"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Bukti Transaksi (Foto)</label>
                    <input type="file" name="bukti" class="form-control" accept="image/*">
                    <small style="color: var(--gray);">Upload foto bukti transaksi (opsional, max 2MB)</small>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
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
    select.value = '';
}
</script>

<?php require_once 'includes/footer.php'; ?>