<?php
// hapus_target.php
require_once 'config/database.php';
require_once 'includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$id = (int)$_GET['id'];

$query = "DELETE FROM savings_goals WHERE id_goal = $id AND id_user = $user_id";

if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = 'Target berhasil dihapus!';
} else {
    $_SESSION['error'] = 'Gagal menghapus target!';
}

header('Location: target.php');
exit();
?>