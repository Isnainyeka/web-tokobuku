<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pembeli') {
    header("Location: ../login.php");
    exit();
}

$id_user  = $_SESSION['id'];
$username = $_SESSION['username'];
$role     = $_SESSION['role'];

$query_produk = "SELECT * FROM products ORDER BY id DESC LIMIT 4"; 
$result_produk = $koneksi->query($query_produk);

if (!$result_produk) {
    die("Error Query: " . $koneksi->error);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="h-screen flex bg-white overflow-hidden text-[#142C52]">
<aside class="w-64 bg-[#142C52] text-white flex flex-col shadow-xl sticky top-0 h-screen">
  <div class="px-6 py-6 flex items-center gap-3 border-b border-white/10">
    <div class="w-10 h-10 rounded-xl bg-white text-[#142C52] flex items-center justify-center font-bold">BS</div>
    <p class="font-semibold tracking-wide leading-none">Book Store</p>
  </div>

<nav class="px-4 mt-6 space-y-1 text-sm flex-1 overflow-y-auto">
    <a href="dashboard_pembeli.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
        <i class="fa-solid fa-house-chimney text-xs"></i>Dashboard
    </a>
    <a href="order.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-bag-shopping text-xs"></i>Order
    </a>
    <a href="cart.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-cart-shopping text-xs"></i>Cart
    </a>
    <a href="status.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-truck-fast text-xs"></i>Status
    </a>
    <a href="chat.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-comments text-xs"></i>Chat
    </a>
    <a href="report.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-flag text-xs"></i>Report
    </a>
    <a href="../help.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-circle-question text-xs"></i>Help
    </a>
    <a href="../profile.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-user-gear text-xs"></i>My Account
    </a>
</nav>

        <div class="p-4 border-t border-white/10">
            <a href="../logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm hover:bg-red-500/10 hover:text-red-400 transition cursor-pointer">
                <i class="fa-solid fa-right-from-bracket"></i> Sign Out
            </a>
        </div>
    </aside>

<main class="flex-1 p-6 flex flex-col gap-6 max-h-screen overflow-hidden bg-[#F0F4F8]">
    
<div class="bg-[#142C52] p-8 rounded-[2.5rem] shadow-lg relative overflow-hidden group min-h-[220px] flex items-center">
    
    <div class="absolute -right-10 -top-10 w-64 h-64 bg-blue-400/20 rounded-full blur-3xl group-hover:bg-blue-400/30 transition-all duration-700"></div>
    <div class="absolute left-1/4 -bottom-20 w-40 h-40 bg-[#f7941d]/10 rounded-full blur-2xl"></div>
    
    <div class="absolute top-0 right-0 p-4 opacity-10">
        <svg width="100" height="100" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="10" cy="10" r="2" fill="white"/> <circle cx="30" cy="10" r="2" fill="white"/>
            <circle cx="50" cy="10" r="2" fill="white"/> <circle cx="10" cy="30" r="2" fill="white"/>
            <circle cx="30" cy="30" r="2" fill="white"/> <circle cx="50" cy="30" r="2" fill="white"/>
            <circle cx="10" cy="50" r="2" fill="white"/> <circle cx="30" cy="50" r="2" fill="white"/>
            <circle cx="50" cy="50" r="2" fill="white"/>
        </svg>
    </div>

    <i class="fa-solid fa-book-open absolute right-20 bottom-10 text-white/5 text-7xl -rotate-12 group-hover:rotate-0 group-hover:scale-110 transition-all duration-700"></i>
    <i class="fa-solid fa-feather-pointed absolute right-40 top-10 text-white/5 text-4xl rotate-12 group-hover:-translate-y-2 transition-all duration-700"></i>

    <div class="relative z-10 w-full flex justify-between items-center">
        <div class="space-y-3">
            
            <h1 class="text-3xl font-black text-white tracking-tight italic">
                Selamat Datang Kembali, <span class="text-[#f7941d] drop-shadow-md"><?= $username ?>!</span>
            </h1>
            
            <p class="text-xs text-white/70 font-medium max-w-lg leading-relaxed">
                "Buku adalah jendela dunia. Siap untuk checkout koleksi favoritmu atau cek status pengiriman pesanan hari ini? Yuk, lengkapi rak bukumu dan temukan hal menarik lainnya!"
            </p>
        </div>
    </div>
</div>

<div class="flex-1 flex flex-col min-h-0 overflow-hidden">
    
    <div class="flex justify-between items-end mb-4 px-2">
        <div>
            <h2 class="text-[#142C52] font-black text-base tracking-tighter italic uppercase">Explore</h2>
            <div class="h-1 bg-[#f7941d] w-8 rounded-full mt-1"></div>
        </div>
        <a href="order.php" class="px-4 py-1.5 rounded-xl bg-[#142C52] text-white text-[9px] font-black uppercase tracking-widest hover:bg-[#f7941d] transition-all shadow-md flex items-center gap-2">
            See All <i class="fa-solid fa-arrow-right-long text-[#f7941d]"></i>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 flex-1 min-h-0 mb-2">
        <?php if ($result_produk->num_rows > 0): ?>
            <?php 
            $i = 0;
            while($item = $result_produk->fetch_assoc()): 
                if($i >= 4) break; 
            ?>
            <div class="group bg-white rounded-[2rem] p-4 shadow-sm hover:shadow-xl transition-all duration-500 border border-transparent hover:border-blue-100 flex flex-col h-full overflow-hidden">
                
<div class="aspect-[4/3] w-full bg-slate-100 rounded-[1.5rem] mb-3 overflow-hidden relative shadow-inner shrink-0 flex items-center justify-center p-2">
    <img src="../assets/produk/<?= $item['gambar'] ?>" alt="<?= $item['nama_produk'] ?>" class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-700">
</div>
                <div class="flex flex-col justify-between flex-1 min-h-0">
                    <h3 class="text-[12px] font-black text-[#142C52] uppercase truncate tracking-tight mb-2">
                        <?= $item['nama_produk'] ?>
                    </h3>
                    <div class="flex justify-between items-center pt-2 border-t border-slate-95 mt-auto">
                        <span class="text-[12px] text-blue-600 font-black italic">Rp <?= number_format($item['harga_jual'], 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
            <?php 
            endwhile; 
            ?>
        <?php else: ?>
            <div class="col-span-full h-full flex flex-col items-center justify-center bg-white/40 rounded-[2.5rem] border-2 border-dashed border-[#142C52]/10">
                <i class="fa-solid fa-box-open text-4xl mb-2 text-[#142C52]/20"></i>
                <p class="font-black italic text-[10px] text-[#142C52]/40 uppercase">Empty</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>