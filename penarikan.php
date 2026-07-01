<?php
// penarikan.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

$saldo_utama = getSaldoUtama($conn, $user_id);

// Get kategori penarikan
$query_kategori = "SELECT * FROM categories 
                   WHERE (id_user = $user_id OR id_user IS NULL) 
                   AND jenis = 'pengeluaran' 
                   ORDER BY nama_kategori";
$categories = mysqli_query($conn, $query_kategori);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori = (int)$_POST['id_kategori'];
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $jumlah = (float)$_POST['jumlah'];
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $metode = mysqli_real_escape_string($conn, $_POST['metode']);
    
    // Data metode
    if ($metode == 'bank') {
        $nama_rekening = mysqli_real_escape_string($conn, $_POST['nama_rekening']);
        $nomor_rekening = mysqli_real_escape_string($conn, $_POST['nomor_rekening']);
        $nama_e_wallet = null;
        $nomor_e_wallet = null;
    } else {
        $nama_e_wallet = mysqli_real_escape_string($conn, $_POST['nama_e_wallet']);
        $nomor_e_wallet = mysqli_real_escape_string($conn, $_POST['nomor_e_wallet']);
        $nama_rekening = null;
        $nomor_rekening = null;
    }
    
    if ($jumlah <= 0) {
        $error = 'Jumlah penarikan harus lebih dari 0!';
    } elseif ($jumlah > $saldo_utama) {
        $error = 'Saldo tidak mencukupi! Saldo saat ini: ' . rupiah($saldo_utama);
    } else {
        // Update saldo utama
        $saldo_baru = $saldo_utama - $jumlah;
        $update = "UPDATE users SET saldo_utama = $saldo_baru WHERE id_user = $user_id";
        
        if (mysqli_query($conn, $update)) {
            // Insert transaksi
            $query = "INSERT INTO transactions (id_user, id_kategori, tanggal, jenis, jumlah, deskripsi) 
                      VALUES ($user_id, $id_kategori, '$tanggal', 'penarikan', $jumlah, '$deskripsi')";
            
            if (mysqli_query($conn, $query)) {
                $id_transaksi = mysqli_insert_id($conn);
                
                // Insert ke tabel penarikan
                $query_penarikan = "INSERT INTO withdrawals 
                                   (id_user, id_transaksi, metode, nama_rekening, nomor_rekening, nama_e_wallet, nomor_e_wallet, status) 
                                   VALUES ($user_id, $id_transaksi, '$metode', 
                                   '$nama_rekening', '$nomor_rekening', '$nama_e_wallet', '$nomor_e_wallet', 'selesai')";
                mysqli_query($conn, $query_penarikan);
                
                $_SESSION['success'] = 'Penarikan berhasil! Saldo utama berkurang.';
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

$title = 'Penarikan';
?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-container">
    <div style="max-width: 600px; margin: 0 auto;">
        <h1 style="font-size: 1.8rem; margin-bottom: 0.5rem;">
            <i class="fas fa-money-bill-wave" style="color: var(--danger);"></i> Penarikan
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
            <form method="POST" id="penarikanForm">
                <div class="form-group">
                    <label class="form-label">Metode Penarikan</label>
                    <div class="method-selector">
                        <div class="method-option active" data-method="bank" onclick="selectMethod('bank')">
                            <i class="fas fa-university"></i>
                            <div class="label">Rekening Bank</div>
                        </div>
                        <div class="method-option" data-method="ewallet" onclick="selectMethod('ewallet')">
                            <i class="fas fa-mobile-alt"></i>
                            <div class="label">E-Wallet</div>
                        </div>
                    </div>
                    <input type="hidden" name="metode" id="metode" value="bank">
                </div>
                
                <!-- Bank Fields -->
                <div id="bankFields">
                    <div class="form-group">
                        <label class="form-label">Nama Bank</label>
                        <input type="text" name="nama_rekening" class="form-control" placeholder="Contoh: BCA, Mandiri, BRI">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nomor Rekening</label>
                        <input type="text" name="nomor_rekening" class="form-control" placeholder="Masukkan nomor rekening">
                    </div>
                </div>
                
                <!-- E-Wallet Fields -->
                <div id="ewalletFields" style="display: none;">
                    <div class="form-group">
                        <label class="form-label">Nama E-Wallet</label>
                        <select name="nama_e_wallet" class="form-control">
                            <option value="GoPay">GoPay</option>
                            <option value="OVO">OVO</option>
                            <option value="DANA">DANA</option>
                            <option value="LinkAja">LinkAja</option>
                            <option value="ShopeePay">ShopeePay</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nomor E-Wallet</label>
                        <input type="text" name="nomor_e_wallet" class="form-control" placeholder="Masukkan nomor E-Wallet">
                    </div>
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
                    <label class="form-label">Tanggal Penarikan</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Jumlah (Rp)</label>
                    <input type="number" name="jumlah" class="form-control" placeholder="Masukkan nominal penarikan" min="1" required>
                    <small style="color: var(--gray);">Maksimal saldo yang tersedia</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" placeholder="Contoh: Penarikan untuk kebutuhan"></textarea>
                </div>
                
                <button type="submit" class="btn btn-danger" style="width: 100%;">
                    <i class="fas fa-money-bill-wave"></i> Tarik Sekarang
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function selectMethod(method) {
    document.getElementById('metode').value = method;
    
    // Update active state
    document.querySelectorAll('.method-option').forEach(el => {
        el.classList.remove('active');
    });
    document.querySelector(`.method-option[data-method="${method}"]`).classList.add('active');
    
    // Toggle fields
    if (method === 'bank') {
        document.getElementById('bankFields').style.display = 'block';
        document.getElementById('ewalletFields').style.display = 'none';
        // Set required
        document.querySelector('[name="nama_rekening"]').required = true;
        document.querySelector('[name="nomor_rekening"]').required = true;
        document.querySelector('[name="nama_e_wallet"]').required = false;
        document.querySelector('[name="nomor_e_wallet"]').required = false;
    } else {
        document.getElementById('bankFields').style.display = 'none';
        document.getElementById('ewalletFields').style.display = 'block';
        document.querySelector('[name="nama_rekening"]').required = false;
        document.querySelector('[name="nomor_rekening"]').required = false;
        document.querySelector('[name="nama_e_wallet"]').required = true;
        document.querySelector('[name="nomor_e_wallet"]').required = true;
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>