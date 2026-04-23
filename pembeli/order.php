<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pembeli') {
    header("Location: ../login.php");
    exit();
}

$id_pembeli = $_SESSION['id'];
$username = $_SESSION['username'];

// --- LOGIKA NOTIFIKASI (BARU) ---
$query_notif = $koneksi->query("SELECT t.id_transaksi, t.kode_pesanan, t.approve, t.created_at, p.nama_produk, t.id_penjual
                                FROM transactions t 
                                JOIN transaction_details td ON t.id_transaksi = td.id_transaksi
                                JOIN products p ON td.id_produk = p.id
                                WHERE t.id_pembeli = '$id_pembeli' 
                                AND t.approve IN ('approve', 'tolak')
                                ORDER BY t.created_at DESC LIMIT 5");
$jumlah_notif = $query_notif->num_rows;

// --- LOGIKA PENCARIAN & FILTER ---
$search = isset($_GET['search']) ? $koneksi->real_escape_string($_GET['search']) : '';
$filter = isset($_GET['filter_kategori']) ? $koneksi->real_escape_string($_GET['filter_kategori']) : '';

// Query utama: Mengambil SEMUA produk dari SEMUA penjual
$sql = "SELECT products.*, category.kategori 
        FROM products 
        JOIN category ON products.fid_kategori = category.id";

$conditions = [];
if (!empty($search)) {
    $conditions[] = "products.nama_produk LIKE '%$search%'";
}
if (!empty($filter)) {
    $conditions[] = "products.fid_kategori = '$filter'";
}

if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY products.id DESC";
$result = $koneksi->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalog - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 5px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="h-screen flex bg-[#F0F4F8] text-[#142C52] overflow-hidden">

    <aside class="w-64 bg-[#142C52] text-white flex flex-col shadow-xl sticky top-0 h-screen">
        <div class="px-6 py-6 flex items-center gap-3 border-b border-white/10">
            <div class="w-10 h-10 rounded-xl bg-white text-[#142C52] flex items-center justify-center font-bold">BS</div>
            <p class="font-semibold tracking-wide leading-none">Book Store</p>
        </div>

        <nav class="px-4 mt-6 space-y-1 text-sm flex-1 overflow-y-auto">
            <a href="dashboard_pembeli.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                <i class="fa-solid fa-house-chimney text-xs"></i>Dashboard
            </a>
            <a href="order.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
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

    <main class="flex-1 flex flex-col overflow-hidden">
        <header class="bg-white/40 backdrop-blur-md p-4 flex items-center justify-between px-8 sticky top-0 z-40">
            <form action="" method="GET" class="flex items-center gap-4 flex-1 max-w-2xl">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-black text-xs"></i>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari buku favoritmu..." 
                           class="w-full bg-white pl-10 pr-4 py-2 rounded-xl text-xs text-[#142C52] outline-none focus:ring-2 focus:ring-blue-200 transition shadow-sm">
                </div>
                
                <select name="filter_kategori" onchange="this.form.submit()" class="bg-white px-4 py-2 rounded-xl text-xs text-[#142C52] font-bold outline-none shadow-sm cursor-pointer">
                    <option value="">Semua Kategori</option>
                    <?php 
                    $list_kat = $koneksi->query("SELECT * FROM category");
                    while($kat = $list_kat->fetch_assoc()): 
                    ?>
                        <option value="<?= $kat['id'] ?>" <?= ($filter == $kat['id']) ? 'selected' : '' ?>>
                            <?= $kat['kategori'] ?>
                        </option>
                    <?php endwhile; ?>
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

        <div class="flex-1 p-8 overflow-y-auto custom-scrollbar">
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h2 class="text-xl font-black italic text-[#142C52] uppercase tracking-tight">Katalog Buku</h2>
                    <div class="h-1 bg-[#f7941d] w-10 rounded-full mt-1"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8 pb-10">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <div class="group bg-white rounded-[2.5rem] p-6 shadow-sm hover:shadow-2xl transition-all duration-500 border border-transparent hover:border-blue-100 flex flex-col h-full">
                        
                        <div class="aspect-[4/3] w-full bg-slate-50 rounded-[1.5rem] mb-4 overflow-hidden relative shadow-inner shrink-0 flex items-center justify-center p-2">
                            <img src="../assets/produk/<?= $row['gambar'] ?>" alt="<?= $row['nama_produk'] ?>" class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-700">
                            
                            <div class="absolute top-3 left-3 bg-white/90 backdrop-blur px-3 py-1 rounded-full shadow-sm border border-slate-100">
                                <p class="text-[8px] font-black text-blue-500 uppercase tracking-widest leading-none"><?= $row['kategori'] ?></p>
                            </div>
                        </div>

                        <div class="space-y-1 mb-6 px-1 flex-1">
                            <h3 class="text-sm font-black text-[#142C52] uppercase truncate tracking-tight"><?= $row['nama_produk'] ?></h3>
                            <p class="text-base font-black text-[#f7941d] italic leading-none">Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?></p>
                        </div>

                        <div class="flex flex-col gap-2">
                            <?php if($row['qty'] > 0): ?>
                                <a href="cart.php?add=<?= $row['id'] ?>" class="w-full bg-[#142C52] text-white h-10 rounded-xl flex items-center justify-center hover:bg-[#f7941d] transition-all shadow-lg shadow-blue-900/10">
                                    <i class="fa-solid fa-cart-plus text-xs mr-2"></i> <span class="text-[10px] font-black uppercase tracking-widest">Add to Cart</span>
                                </a>
                            <?php else: ?>
                                <button disabled class="w-full bg-slate-200 text-slate-400 h-10 rounded-xl flex items-center justify-center cursor-not-allowed">
                                    <span class="text-[10px] font-black uppercase tracking-widest">Out of Stock</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-span-full py-20 flex flex-col items-center opacity-30 text-[#142C52]">
                        <i class="fa-solid fa-book-open text-7xl mb-4"></i>
                        <p class="font-black italic text-sm">Maaf Naomi, buku yang kamu cari tidak ditemukan.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <div id="modalDetail" class="fixed inset-0 z-[1000] flex items-center justify-center bg-[#142C52]/60 backdrop-blur-sm hidden">
        <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden m-4">
            <div class="bg-[#142C52] p-6 text-white flex justify-between items-center">
                <h2 class="text-xl font-black italic uppercase tracking-tighter">Detail Buku</h2>
                <button onclick="closeDetail()"><i class="fa-solid fa-xmark text-2xl"></i></button>
            </div>
            
            <div class="p-8">
                <div class="flex flex-col md:flex-row gap-6">
                    <div class="w-full md:w-1/3 aspect-square bg-slate-50 rounded-2xl overflow-hidden p-2">
                        <img id="detail_gambar" src="" class="w-full h-full object-contain">
                    </div>
                    <div class="flex-1 space-y-3">
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Judul Buku</p>
                            <h3 id="detail_nama" class="text-lg font-black text-[#142C52] leading-tight uppercase"></h3>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Kategori</p>
                            <p id="detail_kategori" class="text-sm font-bold text-blue-600 italic"></p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-6 border-t pt-6">
                    <div class="bg-slate-50 p-4 rounded-2xl">
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Harga Satuan</p>
                        <p id="detail_harga_jual" class="text-lg font-black text-[#f7941d]"></p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-2xl">
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Stok Tersedia</p>
                        <p id="detail_qty" class="text-lg font-black text-[#142C52]"></p>
                    </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <button onclick="closeDetail()" class="flex-1 py-3 bg-slate-100 text-slate-400 rounded-xl font-black text-[10px] uppercase tracking-widest hover:bg-slate-200 transition-all">
                        Tutup
                    </button>
                    <div id="btn_cart_modal" class="flex-[2]"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // SCRIPT NOTIFIKASI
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

        // SCRIPT DETAIL MODAL (ASLI)
        function openDetail(data) {
            const modal = document.getElementById('modalDetail');
            document.getElementById('detail_gambar').src = "../assets/produk/" + data.gambar;
            document.getElementById('detail_nama').innerText = data.nama_produk;
            document.getElementById('detail_kategori').innerText = data.kategori ? data.kategori : '-';
            
            const formatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 });
            document.getElementById('detail_harga_jual').innerText = formatter.format(data.harga_jual);
            document.getElementById('detail_qty').innerText = data.qty + " Pcs";

            const btnContainer = document.getElementById('btn_cart_modal');
            if(data.qty > 0) {
                btnContainer.innerHTML = `<a href="cart.php?add=${data.id}" class="w-full h-full py-3 bg-[#142C52] text-white rounded-xl font-black text-[10px] uppercase tracking-widest flex items-center justify-center shadow-lg shadow-blue-900/20 hover:bg-[#f7941d] transition-all">Tambah ke Keranjang</a>`;
            } else {
                btnContainer.innerHTML = `<button disabled class="w-full h-full py-3 bg-slate-200 text-slate-400 rounded-xl font-black text-[10px] uppercase tracking-widest cursor-not-allowed">Stok Habis</button>`;
            }

            modal.classList.remove('hidden');
        }

        function closeDetail() {
            document.getElementById('modalDetail').classList.add('hidden');
        }
    </script>
</body>
</html>