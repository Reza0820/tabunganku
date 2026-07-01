<?php
// hapus_transaksi.php
require_once 'config/database.php';
require_once 'includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$id = (int)$_GET['id'];

$query = "DELETE FROM transactions WHERE id_transaksi = $id AND id_user = $user_id";

if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = 'Transaksi berhasil dihapus!';
} else {
    $_SESSION['error'] = 'Gagal menghapus transaksi!';
}

header('Location: transaksi.php');
exit();
?>