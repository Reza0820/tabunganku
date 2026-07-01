<?php
// hapus_akun.php
require_once 'config/database.php';
require_once 'includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Delete user (cascade akan menghapus semua data terkait)
$query = "DELETE FROM users WHERE id_user = $user_id";

if (mysqli_query($conn, $query)) {
    session_destroy();
    header('Location: login.php?deleted=1');
} else {
    $_SESSION['error'] = 'Gagal menghapus akun!';
    header('Location: profile.php');
}
exit();
?>