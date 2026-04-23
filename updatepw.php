<?php
session_start();
include 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST['token'] ?? null;
    $password = $_POST['new_password'] ?? null;
    $confirm_password = $_POST['confirm_password'] ?? null;

    if ($password !== $confirm_password) {
        die("Password tidak cocok!");
    }

    // Cek token dalam database
    $stmt = $koneksi->prepare("SELECT email FROM password_reset WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $reset = $result->fetch_assoc();

    if (!$reset) {
        die("Token tidak valid!");
    }

    $email = $reset['email'];

    // Update password di tabel user (TANPA HASH)
    $stmt = $koneksi->prepare("UPDATE user SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $password, $email);
    $stmt->execute();

    // Hapus token dari database
    $stmt = $koneksi->prepare("DELETE FROM password_reset WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $_SESSION['message'] = "Password berhasil diubah!";
    header("Location: login.php");
    exit();
}
?>