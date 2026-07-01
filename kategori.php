<?php
// kategori.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Cek apakah kategori custom (bukan default)
    $check = mysqli_query($conn, "SELECT is_default FROM categories WHERE id_kategori = $id AND id_user = $user_id");
    if (mysqli_num_rows($check) > 0) {
        $cat = mysqli_fetch_assoc($check);
        if ($cat['is_default'] == 0) {
            mysqli_query($conn, "DELETE FROM categories WHERE id_kategori = $id AND id_user = $user_id");
            $_SESSION['success'] = 'Kategori berhasil dihapus!';
        } else {
            $_SESSION['error'] = 'Kategori default tidak bisa dihapus!';
        }
    }
    header('Location: kategori.php');
    exit();
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $nama_kategori = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis']);
    $warna = mysqli_real_escape_string($conn, $_POST['warna']);
    $icon = mysqli_real_escape_string($conn, $_POST['icon']);
    
    if ($_POST['action'] === 'add') {
        $query = "INSERT INTO categories (id_user, nama_kategori, jenis, warna, icon, is_default) 
                  VALUES ($user_id, '$nama_kategori', '$jenis', '$warna', '$icon', 0)";
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = 'Kategori berhasil ditambahkan!';
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = (int)$_POST['id_kategori'];
        $query = "UPDATE categories SET 
                  nama_kategori = '$nama_kategori',
                  jenis = '$jenis',
                  warna = '$warna',
                  icon = '$icon'
                  WHERE id_kategori = $id AND id_user = $user_id AND is_default = 0";
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = 'Kategori berhasil diupdate!';
        }
    }
    header('Location: kategori.php');
    exit();
}

// Get categories
$query = "SELECT * FROM categories WHERE id_user = $user_id OR id_user IS NULL ORDER BY jenis, nama_kategori";
$categories = mysqli_query($conn, $query);

$title = 'Kategori';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <h1 style="font-size: 1.8rem;">
            <i class="fas fa-tags" style="color: var(--primary);"></i> Kategori
        </h1>
        <button class="btn btn-primary" onclick="document.getElementById('addForm').style.display='block'; this.style.display='none'">
            <i class="fas fa-plus"></i> Tambah Kategori
        </button>
    </div>

    <!-- Add Form -->
    <div id="addForm" style="display: none; margin-bottom: 1.5rem;">
        <div class="card">
            <h3 style="margin-bottom: 1rem;">Tambah Kategori Baru</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" name="nama_kategori" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" class="form-control" required>
                            <option value="pemasukan">Pemasukan</option>
                            <option value="pengeluaran">Pengeluaran</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Warna</label>
                        <input type="color" name="warna" class="form-control" value="#6C63FF" style="padding: 4px; height: 50px;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Icon (Font Awesome)</label>
                        <input type="text" name="icon" class="form-control" placeholder="fa-tag" value="fa-tag">
                    </div>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 0.5rem;">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('addForm').style.display='none'; document.querySelector('.btn-primary').style.display='inline-flex'">
                        <i class="fas fa-times"></i> Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Category List -->
    <div class="card">
        <?php if (mysqli_num_rows($categories) > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Jenis</th>
                            <th>Warna</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                            <tr>
                                <td>
                                    <i class="fas <?= htmlspecialchars($cat['icon']) ?>" style="color: <?= $cat['warna'] ?>; width: 20px;"></i>
                                    <?= htmlspecialchars($cat['nama_kategori']) ?>
                                    <?php if ($cat['is_default']): ?>
                                        <span style="font-size: 0.7rem; color: var(--gray);">(Default)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $cat['jenis'] == 'pemasukan' ? 'badge-pemasukan' : 'badge-pengeluaran' ?>">
                                        <?= ucfirst($cat['jenis']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="color-dot" style="display: inline-block; width: 20px; height: 20px; border-radius: 50%; background: <?= $cat['warna'] ?>; vertical-align: middle;"></span>
                                    <?= $cat['warna'] ?>
                                </td>
                                <td>
                                    <?php if (!$cat['is_default']): ?>
                                        <div class="action-buttons">
                                            <button class="btn btn-warning btn-sm" onclick="editKategori(<?= $cat['id_kategori'] ?>, '<?= htmlspecialchars($cat['nama_kategori']) ?>', '<?= $cat['jenis'] ?>', '<?= $cat['warna'] ?>', '<?= htmlspecialchars($cat['icon']) ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="kategori.php?delete=<?= $cat['id_kategori'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus kategori ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--gray); font-size: 0.8rem;">Default</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-tags"></i>
                <h3>Belum Ada Kategori</h3>
                <p>Tambahkan kategori untuk mengelompokkan transaksimu.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Edit Form (hidden, shown by JS) -->
    <div id="editForm" style="display: none; margin-top: 1.5rem;">
        <div class="card">
            <h3 style="margin-bottom: 1rem;">Edit Kategori</h3>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id_kategori" id="edit_id">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" name="nama_kategori" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" id="edit_jenis" class="form-control" required>
                            <option value="pemasukan">Pemasukan</option>
                            <option value="pengeluaran">Pengeluaran</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Warna</label>
                        <input type="color" name="warna" id="edit_warna" class="form-control" style="padding: 4px; height: 50px;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Icon (Font Awesome)</label>
                        <input type="text" name="icon" id="edit_icon" class="form-control" placeholder="fa-tag">
                    </div>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 0.5rem;">
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save"></i> Update
                    </button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('editForm').style.display='none'">
                        <i class="fas fa-times"></i> Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editKategori(id, nama, jenis, warna, icon) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_jenis').value = jenis;
    document.getElementById('edit_warna').value = warna;
    document.getElementById('edit_icon').value = icon;
    document.getElementById('editForm').style.display = 'block';
    document.getElementById('editForm').scrollIntoView({ behavior: 'smooth' });
}
</script>

<?php require_once 'includes/footer.php'; ?>