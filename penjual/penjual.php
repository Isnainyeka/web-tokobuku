<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'penjual') {
    header("Location: ../login.php");
    exit();
}

// Definisikan ID penjual dari session agar tidak undefined
$id_penjual = $_SESSION['id'];

$query_notif_seller = $koneksi->query("SELECT t.kode_pesanan, t.id_transaksi, u.username as nama_pembeli
                                       FROM transactions t 
                                       JOIN user u ON t.id_pembeli = u.id
                                       WHERE t.id_penjual = '$id_penjual' 
                                       AND (t.approve IS NULL OR t.approve = '' OR t.approve = 'pending')
                                       ORDER BY t.id_transaksi DESC LIMIT 5");

// Cek apakah query berhasil untuk menghindari error num_rows
$jumlah_notif_seller = ($query_notif_seller) ? $query_notif_seller->num_rows : 0;

// Query Tampil Data
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? '';
$query = "SELECT * FROM user WHERE role = 'penjual'";
if (!empty($search)) $query .= " AND (username LIKE '%$search%' OR email LIKE '%$search%')";
if (!empty($filter)) $query .= " AND status = '$filter'";
$result = $koneksi->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>List Penjual - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .blur-data { filter: blur(4px); transition: 0.3s; cursor: pointer; }
    </style>
</head>
<body class="h-screen flex bg-[#F8FAFC] text-[#142C52] overflow-hidden">

<aside class="w-64 bg-[#142C52] text-white flex flex-col shadow-xl sticky top-0 h-screen">
  <div class="px-6 py-6 flex items-center gap-3 border-b border-white/10">
    <div class="w-10 h-10 rounded-xl bg-white text-[#142C52] flex items-center justify-center font-bold">BS</div>
    <p class="font-semibold tracking-wide leading-none">Book Store</p>
  </div>

  <nav class="px-4 mt-6 space-y-1 text-sm flex-1 overflow-y-auto">
    <a href="dashboard_penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-house-chimney text-xs"></i>Dashboard
    </a>
    <a href="penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
        <i class="fa-solid fa-store text-xs"></i>Seller
    </a>
    <a href="report.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-chart-line text-xs"></i>Report
    </a>
    <a href="approve_products.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-circle-check text-xs"></i>Approve Products
    </a>
    <a href="produk.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-box text-xs"></i>Products
    </a>
    <a href="chat.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-comments text-xs"></i>Chat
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

<main class="flex-1 flex flex-col max-h-screen overflow-hidden">
    <header class="bg-white/40 backdrop-blur-md p-4 flex items-center justify-between px-8 sticky top-0 z-40">
        <form action="" method="GET" class="flex items-center gap-4 flex-1 max-w-2xl">
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-black text-xs"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama atau email..." 
                       class="w-full bg-blue-50/80 pl-10 pr-4 py-2 rounded-xl text-xs text-black outline-none focus:ring-2 focus:ring-blue-200 transition">
            </div>

            <select name="filter" onchange="this.form.submit()" class="bg-blue-50/80 px-4 py-2 rounded-xl text-xs text-[#142C52] font-bold outline-none border-none cursor-pointer">
                <option value="">Semua Status</option>
                <option value="Aktif" <?= $filter == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="Tidak Aktif" <?= $filter == 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
            </select>
        </form>

<div class="relative ml-4" id="notif-wrapper">
    <button onclick="toggleNotif()" class="w-10 h-10 bg-orange-50 rounded-full flex items-center justify-center relative hover:bg-orange-100 transition">
        <i class="fa-solid fa-bell text-orange-600"></i>
        <?php if($jumlah_notif_seller > 0): ?>
            <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
        <?php endif; ?>
    </button>

    <div id="dropdown-notif" class="absolute right-0 mt-3 w-80 bg-white shadow-2xl rounded-2xl overflow-hidden hidden z-50 border border-gray-100">
        <div class="bg-[#142C52] p-4 text-white text-xs font-bold uppercase tracking-wider">Pesanan Masuk</div>
        <div class="max-h-64 overflow-y-auto custom-scrollbar">
            <?php if($jumlah_notif_seller > 0): ?>
                <?php while($n = $query_notif_seller->fetch_assoc()): ?>
                <a href="approve_products.php" class="block p-4 border-b border-gray-50 hover:bg-gray-50 transition">
                    <div class="flex gap-3">
                        <div class="w-8 h-8 rounded-full bg-orange-100 text-orange-600 flex-shrink-0 flex items-center justify-center text-[10px]">
                            <i class="fa-solid fa-cart-arrow-down"></i>
                        </div>
                        <div>
                            <p class="text-[11px] text-gray-800 leading-snug">
                                <span class="font-bold"><?= $n['nama_pembeli'] ?></span> memesan buku! 
                                (Kode: <span class="text-blue-600">#<?= $n['kode_pesanan'] ?></span>)
                            </p>
                            <p class="text-[9px] text-orange-500 mt-1 font-bold italic">Segera proses validasi</p>
                        </div>
                    </div>
                </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="p-8 text-center text-gray-400 text-[10px]">Belum ada pesanan baru</div>
            <?php endif; ?>
        </div>
        <div class="bg-gray-50 p-2 text-center border-t">
            <a href="approve_products.php" class="text-[10px] font-bold text-[#142C52] hover:underline">Lihat Semua Antrean</a>
        </div>
    </div>
</div>
    </header>

    <div class="flex-1 p-8 overflow-y-auto">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h2 class="text-xl font-black italic">Data Seller (Penjual)</h2>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php while($row = $result->fetch_assoc()) : ?>
            <div class="bg-white p-6 rounded-[2.5rem] shadow-sm border border-slate-100 hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-14 h-14 bg-blue-50 rounded-[1.2rem] flex items-center justify-center text-[#142C52] text-2xl shadow-inner">
                            <i class="fa-solid fa-user-tie"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-black text-sm truncate"><?= htmlspecialchars($row['username']) ?></h3>
                            <p class="text-[10px] text-blue-500 font-bold truncate lowercase mb-1"><?= htmlspecialchars($row['email']) ?></p>
                            <span class="px-3 py-1 rounded-full text-[8px] font-black uppercase tracking-wider <?= $row['status'] == 'Aktif' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600' ?>">
                                <?= $row['status'] ?>
                            </span>
                        </div>
                    </div>

<div class="space-y-3 bg-slate-50/50 p-4 rounded-3xl border border-slate-50">
    <div class="flex justify-between items-center">
        <span class="text-[9px] text-slate-400 font-black uppercase">NIK</span>
        <span class="text-[10px] font-bold blur-data"><?= htmlspecialchars($row['nik']) ?></span>
    </div>
    <div class="flex justify-between items-center">
        <span class="text-[9px] text-slate-400 font-black uppercase">Telepon</span>
        <span class="text-[10px] font-bold blur-data"><?= htmlspecialchars($row['telepon']) ?></span>
    </div>
    <div class="flex justify-between items-center">
        <span class="text-[9px] text-slate-400 font-black uppercase">No. Rek</span>
        <span class="text-[10px] font-bold blur-data"><?= htmlspecialchars($row['norek']) ?: '-' ?></span>
    </div>
    <div class="pt-2 border-t border-slate-100">
        <span class="text-[9px] text-slate-400 font-black uppercase block mb-1">Alamat</span>
        <p class="text-[10px] leading-relaxed text-slate-600 italic line-clamp-2">
            <i class="fa-solid fa-location-dot mr-1"></i>
            <?= htmlspecialchars($row['alamat']) ?: 'Belum diisi' ?>
        </p>
    </div>
</div>
                </div>
            </div> <?php endwhile; ?>
        </div>
    </div>
</main>
<script>
    function toggleNotif() {
        const dropdown = document.getElementById('dropdown-notif');
        dropdown.classList.toggle('hidden');
    }

    // Menutup dropdown jika user klik di luar area lonceng
    window.addEventListener('click', function(e) {
        const wrapper = document.getElementById('notif-wrapper');
        const dropdown = document.getElementById('dropdown-notif');
        if (wrapper && !wrapper.contains(e.target)) {
            dropdown.classList.add('hidden');
        }
    });
</script>
</body>
</html>