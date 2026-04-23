<?php

$host     = "localhost";
$user     = "root";
$pass     = "";
$database = "bookstore_2";

$koneksi = new mysqli($host, $user, $pass, $database);

// cek koneksi
if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

// set charset (biar aman karakter)
$koneksi->set_charset("utf8");
?>