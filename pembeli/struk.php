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
    <title>Struk Belanja - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inconsolata:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inconsolata', monospace; }
        .receipt {
            filter: drop-shadow(0 10px 20px rgba(0,0,0,0.1));
            position: relative;
            background: white;
            padding: 2.5rem 2rem;
            width: 380px;
            margin: 20px auto;
        }
        /* Efek Gerigi Struk Kasir */
        .receipt::before, .receipt::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            height: 12px;
            background-size: 20px 20px;
            background-repeat: repeat-x;
        }
        .receipt::before {
            top: -12px;
            background-image: radial-gradient(circle at 10px 0, transparent 10px, white 10px);
        }
        .receipt::after {
            bottom: -12px;
            background-image: radial-gradient(circle at 10px 24px, transparent 10px, white 10px);
        }

        /* PENGATURAN CETAK */
        @media print {
            /* Sembunyikan semua elemen kecuali area struk */
            body { 
                background: white !important; 
                padding: 0 !important; 
                margin: 0 !important;
                display: block !important;
            }
            .no-print { 
                display: none !important; 
            }
            .receipt { 
                filter: none !important; 
                margin: 0 auto !important; 
                box-shadow: none !important;
                width: 100% !important;
                max-width: 100% !important;
                padding: 1rem !important;
            }
            /* Hilangkan margin default browser pada saat cetak */
            @page {
                margin: 0;
            }
        }
    </style>
</head>
<body class="bg-slate-200 text-slate-800 p-4 md:p-8 flex flex-col items-center">

    <div class="receipt">
        <div class="text-center border-b-2 border-dashed border-slate-300 pb-4 mb-4">
            <h1 class="text-2xl font-bold tracking-tighter uppercase">BookStore</h1>
            <p class="text-[10px] uppercase mt-1">Struk Pembelian Resmi</p>
            <p class="text-[10px] opacity-70"><?= date('d/m/Y H:i:s') ?></p>
        </div>

        <div class="text-[11px] mb-4 space-y-1">
            <div class="flex justify-between">
                <span>ORDER ID:</span>
                <span class="font-bold">#<?= $kode_pesanan_grup ?></span>
            </div>
            <div class="flex justify-between">
                <span>CUSTOMER:</span>
                <span class="font-bold uppercase"><?= $user['username'] ?></span>
            </div>
            <div class="pt-2 border-t border-slate-100">
                <p class="text-[9px] uppercase font-bold opacity-50">Alamat Pengiriman:</p>
                <p class="leading-tight italic"><?= $user['alamat'] ?></p>
            </div>
        </div>

        <div class="border-t-2 border-dashed border-slate-300 py-4">
            <?php foreach($all_transactions as $t): ?>
                <div class="mb-4 last:mb-0">
                    <div class="flex items-center gap-1 text-[10px] font-bold text-blue-700 mb-2">
                        <i class="fa-solid fa-store text-[8px]"></i> 
                        <span class="uppercase">TOKO: <?= $t['nama_penjual'] ?></span>
                    </div>
                    
                    <?php 
                    $id_t = $t['id_transaksi'];
                    $details = $koneksi->query("SELECT td.*, p.nama_produk FROM transaction_details td 
                                               JOIN products p ON td.id_produk = p.id WHERE td.id_transaksi = '$id_t'");
                    while($d = $details->fetch_assoc()):
                    ?>
                    <div class="text-[12px] mb-2">
                        <div class="flex justify-between uppercase">
                            <span><?= $d['nama_produk'] ?></span>
                        </div>
                        <div class="flex justify-between text-[11px] opacity-70">
                            <span><?= $d['qty'] ?> x Rp <?= number_format($d['harga_saat_ini'], 0, ',', '.') ?></span>
                            <span>Rp <?= number_format($d['qty'] * $d['harga_saat_ini'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="border-t-2 border-dashed border-slate-300 pt-4 mt-2">
            <div class="flex justify-between text-lg font-bold">
                <span>TOTAL</span>
                <span>Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
            </div>
            <div class="mt-8 text-center">
                <p class="text-[10px] uppercase font-bold mb-1">Terima Kasih!</p>
            </div>
        </div>
    </div>

    <div class="mt-8 flex gap-3 no-print w-full max-w-[380px]">
        <button onclick="window.print()" class="flex-1 bg-white border border-slate-300 text-slate-700 font-bold py-3 rounded-xl text-[11px] uppercase hover:bg-slate-50 transition flex items-center justify-center">
            <i class="fa-solid fa-print mr-2"></i> Cetak Struk
        </button>
        <a href="status.php" class="flex-1 bg-[#142C52] text-white text-center font-bold py-3 rounded-xl text-[11px] uppercase hover:opacity-90 transition shadow-lg flex items-center justify-center">
            Selesai <i class="fa-solid fa-check-circle ml-2"></i>
        </a>
    </div>

</body>
</html>