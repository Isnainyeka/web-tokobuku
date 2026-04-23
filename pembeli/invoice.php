<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id']) || !isset($_GET['kode'])) {
    header("Location: dashboard_pembeli.php");
    exit();
}

$kode_pesanan_grup = $_GET['kode'];
$id_pembeli = $_SESSION['id'];

$query_trans = $koneksi->query("SELECT t.*, u.username as nama_penjual, u.norek 
                                FROM transactions t 
                                JOIN user u ON t.id_penjual = u.id 
                                WHERE t.id_pembeli = '$id_pembeli' 
                                AND t.kode_pesanan LIKE '$kode_pesanan_grup%'");

$user = $koneksi->query("SELECT * FROM user WHERE id = '$id_pembeli'")->fetch_assoc();

$all_transactions = [];
$grand_total = 0;
while($row = $query_trans->fetch_assoc()){
    $all_transactions[] = $row;
    $grand_total += $row['total_harga'];
}

if(empty($all_transactions)) {
    echo "Pesanan tidak ditemukan.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print { 
            .no-print { display: none; } 
            body { background: white; display: block; } 
            .main-container { min-height: auto; padding: 0; }
        }
    </style>
</head>
<body class="bg-slate-100 text-[#142C52] text-xs flex justify-center items-center min-h-screen p-4">

    <div class="main-container w-full max-w-2xl bg-white shadow-2xl rounded-[2.5rem] overflow-hidden">
        <div class="bg-[#142C52] px-8 py-5 text-white flex justify-between items-center">
            <div>
                <h1 class="text-xl font-black italic uppercase tracking-tighter">Ringkasan Pesanan</h1>
                <p class="text-white/60 text-[12px]">Pembeli: <?= $user['username'] ?> | <?= date('d M Y') ?></p>
            </div>
            <div class="text-right">
                <div class="font-bold text-lg italic text-orange-400 leading-none">BOOKSTORE</div>
                <p class="text-[12px] opacity-60">ID: <?= $kode_pesanan_grup ?></p>
            </div>
        </div>

        <div class="p-6">
            <div class="mb-4 p-3 bg-slate-50 rounded-2xl border border-slate-100">
                <p class="text-[12px] font-black uppercase text-blue-500 mb-1">Tujuan Pengiriman:</p>
                <p class="font-bold text-sm leading-tight"><?= $user['username'] ?></p>
                <p class="opacity-70 text-[12px] truncate"><?= $user['alamat'] ?></p>
            </div>

            <div class="space-y-3">
                <?php foreach($all_transactions as $index => $t): ?>
                    <div class="border border-slate-100 rounded-2xl overflow-hidden">
                        <div class="bg-slate-50 px-4 py-2 flex justify-between items-center border-b border-slate-100">
                            <span class="font-black text-[12px] uppercase truncate">
                                <i class="fa-solid fa-store mr-1 text-orange-500"></i> <?= $t['nama_penjual'] ?>
                            </span>
                            <span class="text-[12px] opacity-50 font-mono"><?= $t['kode_pesanan'] ?></span>
                        </div>
                        
                        <div class="px-4 py-2">
                            <?php 
                            $id_t = $t['id_transaksi'];
                            $details = $koneksi->query("SELECT td.*, p.nama_produk FROM transaction_details td 
                                                       JOIN products p ON td.id_produk = p.id WHERE td.id_transaksi = '$id_t'");
                            while($d = $details->fetch_assoc()):
                            ?>
                            <div class="flex justify-between items-center py-1.5 border-b border-slate-50 last:border-0">
                                <span class="truncate pr-4 text-[12px]"><?= $d['nama_produk'] ?> <span class="opacity-50 text-[10px] ml-1">x<?= $d['qty'] ?></span></span>
                                <span class="font-bold text-[12px]">Rp <?= number_format($d['qty'] * $d['harga_saat_ini'], 0, ',', '.') ?></span>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-6 bg-[#142C52] p-4 rounded-2xl text-white flex justify-between items-center shadow-lg">
                <p class="text-[12px] font-black uppercase tracking-widest opacity-70">Total Bayar</p>
                <h2 class="text-xl font-black text-orange-400">Rp <?= number_format($grand_total, 0, ',', '.') ?></h2>
            </div>

<div class="mt-5 flex gap-2 no-print">
    <a href="struk.php?kode=<?= $kode_pesanan_grup ?>" class="flex-1 bg-slate-100 hover:bg-slate-200 transition-colors text-[#142C52] text-center font-black py-3 rounded-xl text-[10px] uppercase tracking-wider flex items-center justify-center">
        <i class="fa-solid fa-receipt mr-2"></i> Lihat Struk
    </a>
    
    <a href="status.php" class="flex-1 bg-orange-500 hover:bg-orange-600 transition-colors text-white text-center font-black py-3 rounded-xl text-[10px] uppercase tracking-wider shadow-md flex items-center justify-center">
        Cek Status <i class="fa-solid fa-arrow-right ml-2"></i>
    </a>
</div>
        </div>
    </div>

</body>
</html>