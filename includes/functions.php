<?php
// includes/functions.php

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        header('Location: dashboard.php');
        exit();
    }
}

function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function tanggalIndo($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $t = date_create($tanggal);
    return date_format($t, 'd') . ' ' . $bulan[(int)date_format($t, 'm')] . ' ' . date_format($t, 'Y');
}

function randomString($length = 10) {
    return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length);
}

function uploadFile($file, $folder, $allowed = ['jpg', 'jpeg', 'png', 'pdf']) {
    $namaFile = $file['name'];
    $ukuranFile = $file['size'];
    $error = $file['error'];
    $tmpName = $file['tmp_name'];

    if ($error === 4) {
        return false;
    }

    $ekstensiFile = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
    if (!in_array($ekstensiFile, $allowed)) {
        $_SESSION['error'] = 'Ekstensi file tidak diizinkan!';
        return false;
    }

    if ($ukuranFile > 2000000) {
        $_SESSION['error'] = 'Ukuran file terlalu besar! (Max 2MB)';
        return false;
    }

    $namaBaru = date('Ymd_His') . '_' . randomString() . '.' . $ekstensiFile;
    $path = '../' . $folder . '/' . $namaBaru;

    if (move_uploaded_file($tmpName, $path)) {
        return $folder . '/' . $namaBaru;
    }

    return false;
}

// GET SALDO UTAMA
function getSaldoUtama($conn, $user_id) {
    $query = "SELECT saldo_utama FROM users WHERE id_user = $user_id";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    return $data['saldo_utama'] ?? 0;
}

// TOTAL PEMASUKAN (semua jenis pemasukan)
function getTotalPemasukan($conn, $user_id) {
    $query = "SELECT COALESCE(SUM(jumlah), 0) AS total 
              FROM transactions 
              WHERE id_user = $user_id AND jenis IN ('pemasukan', 'setoran')";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    return $data['total'];
}

// TOTAL PENGELUARAN (semua jenis pengeluaran)
function getTotalPengeluaran($conn, $user_id) {
    $query = "SELECT COALESCE(SUM(jumlah), 0) AS total 
              FROM transactions 
              WHERE id_user = $user_id AND jenis IN ('pengeluaran', 'penarikan', 'transfer_target')";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    return $data['total'];
}

// GET SALDO TARGET (total semua target)
function getTotalTarget($conn, $user_id) {
    $query = "SELECT COALESCE(SUM(jumlah_terkumpul), 0) AS total 
              FROM savings_goals 
              WHERE id_user = $user_id AND status = 'aktif'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    return $data['total'];
}

// UPDATE SALDO UTAMA (fungsi untuk transaksi)
function updateSaldoUtama($conn, $user_id, $jumlah, $jenis) {
    $saldo = getSaldoUtama($conn, $user_id);
    if ($jenis == 'tambah') {
        $saldo_baru = $saldo + $jumlah;
    } else {
        $saldo_baru = $saldo - $jumlah;
    }
    $query = "UPDATE users SET saldo_utama = $saldo_baru WHERE id_user = $user_id";
    return mysqli_query($conn, $query);
}
?>