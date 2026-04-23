<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pembeli') {
    header("Location: ../login.php");
    exit();
}

$id_pembeli = $_SESSION['id'];

// LOGIKA PROSES (Taruh di paling atas file)
if(isset($_POST['selesaikan_pesanan'])) {
    $id_t_update = $_POST['id_transaksi'];
    if($koneksi->query("UPDATE transactions SET status = 'selesai' WHERE id_transaksi = '$id_t_update'")) {
        echo "<script>alert('Terima kasih! Pesanan telah selesai.'); window.location.href='status.php';</script>";
    }
}

// --- LOGIKA NOTIFIKASI (BARU) ---
$query_notif = $koneksi->query("SELECT t.kode_pesanan, t.approve, t.created_at, p.nama_produk, t.id_penjual
                                FROM transactions t 
                                JOIN transaction_details td ON t.id_transaksi = td.id_transaksi
                                JOIN products p ON td.id_produk = p.id
                                WHERE t.id_pembeli = '$id_pembeli' 
                                AND t.approve IN ('approve', 'tolak')
                                ORDER BY t.created_at DESC LIMIT 5");
$jumlah_notif = $query_notif->num_rows;

// 2. Logika Pencarian dan Filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';

// 3. Query Menampilkan Data Berdasarkan ID Pembeli yang sedang Login
$sql = "SELECT t.*, u.alamat AS alamat_penjual 
        FROM transactions t 
        JOIN user u ON t.id_penjual = u.id 
        WHERE t.id_pembeli = '$id_pembeli'";

if (!empty($search)) {
    $sql .= " AND t.kode_pesanan LIKE '%$search%'";
}

if (!empty($filter_status)) {
    $sql .= " AND t.status = '$filter_status'";
}

$sql .= " ORDER BY t.created_at DESC";
$query = $koneksi->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Status Pesanan - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-[#142C52] flex h-screen overflow-hidden">

    <aside class="w-64 bg-[#142C52] text-white flex flex-col shadow-xl sticky top-0 h-screen">
        <div class="px-6 py-6 flex items-center gap-3 border-b border-white/10">
            <div class="w-10 h-10 rounded-xl bg-white text-[#142C52] flex items-center justify-center font-bold">BS</div>
            <p class="font-semibold tracking-wide leading-none">Book Store</p>
        </div>

<nav class="px-4 mt-6 space-y-1 text-sm flex-1 overflow-y-auto">
    <a href="dashboard_pembeli.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-house-chimney text-xs"></i>Dashboard
    </a>
    <a href="order.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-bag-shopping text-xs"></i>Order
    </a>
    <a href="cart.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-cart-shopping text-xs"></i>Cart
    </a>
    <a href="status.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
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

    <main class="flex-1 flex flex-col overflow-hidden">
<header class="bg-white/40 backdrop-blur-md p-4 flex items-center justify-between px-8 sticky top-0 z-40">
            <form action="" method="GET" class="flex items-center gap-4 flex-1 max-w-2xl">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-black text-xs"></i>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari kode pesanan kamu..." 
                           class="w-full bg-white pl-10 pr-4 py-2 rounded-xl text-xs text-[#142C52] outline-none focus:ring-2 focus:ring-blue-200 transition shadow-sm">
                </div>
                
                <select name="filter_status" onchange="this.form.submit()" class="bg-white px-4 py-2 rounded-xl text-xs text-[#142C52] font-bold outline-none shadow-sm cursor-pointer">
                    <option value="">Semua Status</option>
                    <option value="proses" <?= $filter_status == 'proses' ? 'selected' : '' ?>>Proses</option>
                    <option value="dikirim" <?= $filter_status == 'dikirim' ? 'selected' : '' ?>>Dikirim</option>
                    <option value="selesai" <?= $filter_status == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                    <option value="dibatalkan" <?= $filter_status == 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                </select>
            </form>

            <div class="relative ml-4" id="notif-wrapper">
                <button onclick="toggleNotif()" class="w-10 h-10 bg-blue-50 rounded-full flex items-center justify-center relative hover:bg-blue-100 transition">
                    <i class="fa-solid fa-bell text-blue-600"></i>
                    <?php if($jumlah_notif > 0): ?>
                        <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
                    <?php endif; ?>
                </button>

                <div id="dropdown-notif" class="absolute right-0 mt-3 w-80 bg-white shadow-2xl rounded-2xl overflow-hidden hidden z-50 border border-gray-100">
    <div class="bg-[#142C52] p-4 text-white text-xs font-bold uppercase tracking-wider">Notifikasi Pesanan</div>
    <div class="max-h-64 overflow-y-auto custom-scrollbar">
        <?php if($jumlah_notif > 0): ?>
            <?php while($n = $query_notif->fetch_assoc()): 
                $is_approve = ($n['approve'] == 'approve');
            ?>
            <div class="p-4 border-b border-gray-50 hover:bg-gray-50 transition">
                <div class="flex gap-3">
                    <div class="w-8 h-8 rounded-full flex-shrink-0 flex items-center justify-center text-[10px] <?= $is_approve ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' ?>">
                        <i class="fa-solid <?= $is_approve ? 'fa-check' : 'fa-xmark' ?>"></i>
                    </div>
                    
                    <div class="flex-1">
                        <p class="text-[11px] text-gray-800 leading-snug">
                            Pesanan <span class="font-bold">#<?= $n['kode_pesanan'] ?></span> 
                            <?= $is_approve ? 'telah <b class="text-emerald-600">disetujui</b>.' : 'telah <b class="text-rose-600">ditolak</b>.' ?>
                        </p>
                        
                        <?php if(!$is_approve): ?>
    <div class="mt-2 p-3 bg-red-50 rounded-2xl border border-red-100 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center text-red-600">
                <i class="fa-solid fa-circle-xmark text-sm"></i>
            </div>
            <div>
                <p class="text-[10px] text-red-700 font-black uppercase tracking-wider leading-none">Pesanan Ditolak</p>
                <p class="text-[9px] text-red-400 font-medium mt-0.5">Silahkan hubungi penjual untuk info lebih lanjut.</p>
            </div>
        </div>

        <a href="chat.php?id_tujuan=<?= $n['id_penjual'] ?>" 
           class="flex items-center gap-2 px-4 py-2 bg-[#142C52] text-white rounded-xl text-[9px] font-black uppercase tracking-widest hover:bg-blue-600 transition-all shadow-md active:scale-95">
            <i class="fa-solid fa-comments text-[10px]"></i>
            Hubungi Penjual
        </a>
    </div>
<?php endif; ?>

                        <p class="text-[9px] text-gray-400 mt-1 italic"><?= date('d M, H:i', strtotime($n['created_at'])) ?></p>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="p-8 text-center text-gray-400 text-[10px]">Belum ada notifikasi baru</div>
        <?php endif; ?>
    </div>
</div>
            </div>
        </header>

<div class="flex-1 p-6 overflow-hidden">
    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-200 h-full flex flex-col overflow-hidden">
        
        <div class="grid grid-cols-11 bg-slate-50 px-4 py-4 border-b border-slate-100 text-[8px] font-black uppercase tracking-tighter text-slate-400 text-center items-center">
            <div class="col-span-1 text-left">KODE / TGL</div>
            <div class="col-span-2 text-left">JUDUL BUKU</div>
            <div class="col-span-1">QTY</div> 
            <div class="col-span-1">BUKTI</div>
            <div class="col-span-1">METODE</div>
            <div class="col-span-1">APPROVE</div>
            <div class="col-span-1">STATUS</div>
            <div class="col-span-1">NO RESI</div>
            <div class="col-span-1">LACAK</div>
            <div class="col-span-1 text-right">ALAMAT PJ</div>
        </div>

        <div class="divide-y divide-slate-50 overflow-y-auto flex-1 custom-scrollbar">
            <?php while($t = $query->fetch_assoc()): ?>
            <div class="grid grid-cols-11 px-4 py-4 items-center hover:bg-slate-50 transition-all text-[10px] text-center">
                
                <div class="col-span-1 text-left font-mono font-bold text-blue-600">
                    #<?= $t['kode_pesanan'] ?>
                    <p class="text-[8px] text-slate-400 font-sans italic"><?= date('d/m/y', strtotime($t['created_at'])) ?></p>
                </div>

                <div class="col-span-2 text-left pr-2 font-bold">
                    <?php 
                    $id_t = $t['id_transaksi'];
                    $items = $koneksi->query("SELECT p.nama_produk, td.qty FROM transaction_details td JOIN products p ON td.id_produk = p.id WHERE td.id_transaksi = '$id_t'");
                    while($d = $items->fetch_assoc()):
                    ?>
                    <p class="truncate leading-tight mb-1" title="<?= $d['nama_produk'] ?>"><?= $d['nama_produk'] ?></p>
                    <?php endwhile; ?>
                </div>

                <div class="col-span-1 font-bold text-orange-500">
                    <?php 
                    $items->data_seek(0);
                    while($d = $items->fetch_assoc()):
                    ?>
                    <p class="leading-tight mb-1"><?= $d['qty'] ?></p>
                    <?php endwhile; ?>
                </div>

                <div class="col-span-1 flex justify-center">
                    <a href="../assets/bukti/<?= $t['bukti'] ?>" target="_blank" class="w-8 h-8 rounded-lg overflow-hidden border border-slate-200 block bg-slate-100">
                        <img src="../assets/bukti/<?= $t['bukti'] ?>" class="w-full h-full object-cover">
                    </a>
                </div>

                <div class="col-span-1 font-bold text-slate-500">
                    <?= strtoupper($t['metode_pembayaran']) ?>
                </div>

                <div class="col-span-1 flex flex-col items-center">
    <span class="px-2 py-1 rounded-md text-[8px] font-black uppercase
        <?= $t['approve'] == 'approve' ? 'bg-green-100 text-green-600' : ($t['approve'] == 'tolak' ? 'bg-red-100 text-red-600' : 'bg-yellow-100 text-yellow-600') ?>">
        <?= $t['approve'] ?: 'PENDING' ?>
    </span>
    
    <?php if ($t['approve'] == 'tolak'): ?>
    <a href="chat.php?id_tujuan=<?= $t['id_penjual'] ?>" 
       class="text-[7px] text-red-500 font-black mt-1 leading-none animate-pulse hover:underline flex items-center gap-0.5">
        <i class="fa-solid fa-comments"></i> HUBUNGI PENJUAL
    </a>
<?php endif; ?>
</div>

                <div class="col-span-1 flex flex-col items-center gap-1">
                    <div class="italic font-black text-[#142C52]">
                        <?= strtoupper($t['status']) ?>
                    </div>
                    <?php if (strtolower($t['status']) == 'dikirim'): ?>
                        <form method="POST" onsubmit="return confirm('Konfirmasi pesanan telah diterima?')">
                            <input type="hidden" name="id_transaksi" value="<?= $t['id_transaksi'] ?>">
                            <button type="submit" name="selesaikan_pesanan" class="text-green-500 hover:text-green-700 transition-all hover:scale-110">
                                <i class="fa-solid fa-circle-check text-[14px]"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="col-span-1 font-mono text-xs opacity-60">
                    <?= $t['no_resi'] ?: '-' ?>
                </div>

                <div class="col-span-1 flex justify-center">
                    <?php if(!empty($t['link_lacak'])): ?>
                        <a href="<?= $t['link_lacak'] ?>" target="_blank" 
                           class="flex items-center gap-1 px-2 py-1 bg-blue-500 text-white rounded-md hover:bg-orange-500 transition-all shadow-sm group">
                            <i class="fa-solid fa-location-dot text-[10px]"></i>
                            <span class="text-[9px] font-bold">CEK</span>
                        </a>
                    <?php else: ?>
                        <div class="flex items-center gap-1 px-2 py-1 bg-slate-100 text-slate-400 rounded-md cursor-not-allowed" title="Resi belum diinput penjual">
                            <i class="fa-solid fa-clock text-[10px]"></i>
                            <span class="text-[9px] font-bold">WAIT</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-span-1 text-right">
                    <p class="text-[12px] opacity-60 truncate italic" title="<?= $t['alamat_penjual'] ?>"><?= $t['alamat_penjual'] ?></p>
                </div>

            </div>
            <?php endwhile; ?>
        </div>

    </div>
</div>
    </main>
<script>
        function toggleNotif() {
            const dropdown = document.getElementById('dropdown-notif');
            dropdown.classList.toggle('hidden');
        }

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