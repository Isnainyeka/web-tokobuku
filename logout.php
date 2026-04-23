<?php
session_start();
include 'koneksi.php';

// Cek apakah ada session ID
if (isset($_SESSION['id'])) {
    $id_user = $_SESSION['id'];
    
    // Ubah status user tersebut menjadi 'Tidak Aktif' sebelum session dihancurkan
    $update = $koneksi->prepare("UPDATE user SET status = 'Tidak Aktif' WHERE id = ?");
    $update->bind_param("i", $id_user);
    $update->execute();
}

// Hancurkan semua session
session_unset();
session_destroy();

header("Location: login.php");
exit();
?>