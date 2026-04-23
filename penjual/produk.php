<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'penjual') {
    header("Location: ../login.php");
    exit();
}

$id_user = $_SESSION['id'];

// --- 1. LOGIKA HAPUS ---
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    // Sesuaikan nama tabel 'products' dan kolom 'qty' serta 'fid_penjual'
    $cek = $koneksi->query("SELECT qty FROM products WHERE id = '$id_hapus' AND fid_penjual = '$id_user'")->fetch_assoc();
    
    if ($cek && $cek['qty'] <= 0) {
        $koneksi->query("DELETE FROM products WHERE id = '$id_hapus'");
        echo "<script>alert('Produk berhasil dihapus!'); window.location='produk.php';</script>";
    } else {
        echo "<script>alert('Gagal! Produk hanya bisa dihapus jika stok (qty) 0.'); window.location='produk.php';</script>";
    }
}

// --- 2. LOGIKA SIMPAN (TAMBAH & EDIT) ---
if (isset($_POST['simpan_produk'])) {
    $id_p         = $_POST['id_produk'];
    $nama         = $koneksi->real_escape_string($_POST['nama_produk']); // Gunakan escape string agar aman
    $qty_input    = (int)$_POST['qty'];
    $harga_awal   = $_POST['harga_awal'];
    $harga_jual   = $_POST['harga_jual'];
    $keuntungan   = $harga_jual - $harga_awal;
    $fid_kategori = $_POST['fid_kategori'];
    $deskripsi    = $koneksi->real_escape_string($_POST['deskripsi']);

    // --- LOGIKA CEK DUPLIKAT ---
    if ($id_p) { 
        // Mode Edit: Cek apakah nama baru sudah dipakai di produk LAIN milik penjual ini
        $cek_duplikat = $koneksi->query("SELECT id FROM products WHERE nama_produk = '$nama' AND fid_penjual = '$id_user' AND id != '$id_p'");
    } else { 
        // Mode Tambah: Cek apakah nama sudah ada di daftar produk milik penjual ini
        $cek_duplikat = $koneksi->query("SELECT id FROM products WHERE nama_produk = '$nama' AND fid_penjual = '$id_user'");
    }

    if ($cek_duplikat->num_rows > 0) {
        // Jika ditemukan nama yang sama milik penjual tersebut
        echo "<script>alert('Gagal! Produk dengan nama tersebut sudah ada di toko Anda.'); window.location='produk.php';</script>";
        exit();
    }

    // Logika upload gambar (tetap seperti kode kamu sebelumnya)
    if (!empty($_FILES['gambar']['name'])) {
        $gambar = $_FILES['gambar']['name'];
        move_uploaded_file($_FILES['gambar']['tmp_name'], "../assets/produk/" . $gambar);
        $sql_img = ", gambar='$gambar'";
    } else {
        $sql_img = "";
    }

    if ($id_p) { // Mode Edit
        $koneksi->query("UPDATE products SET 
            nama_produk='$nama', 
            qty = qty + $qty_input,
            harga_awal='$harga_awal', 
            harga_jual='$harga_jual', 
            keuntungan='$keuntungan', 
            fid_kategori='$fid_kategori', 
            deskripsi='{$_POST['deskripsi']}'
            $sql_img 
            WHERE id='$id_p' AND fid_penjual='$id_user'");
    } else { // Mode Tambah
        $gambar = $_FILES['gambar']['name'];
        move_uploaded_file($_FILES['gambar']['tmp_name'], "../assets/produk/" . $gambar);
        $koneksi->query("INSERT INTO products (nama_produk, qty, harga_awal, harga_jual, keuntungan, fid_kategori, fid_penjual, gambar, deskripsi) 
                         VALUES ('$nama', '$qty_input', '$harga_awal', '$harga_jual', '$keuntungan', '$fid_kategori', '$id_user', '$gambar', '$deskripsi')");
    }
    header("Location: produk.php");
}

$query_notif_seller = $koneksi->query("SELECT t.kode_pesanan, t.id_transaksi, u.username as nama_pembeli
                                       FROM transactions t 
                                       JOIN user u ON t.id_pembeli = u.id
                                       WHERE t.id_penjual = '$id_user' 
                                       AND (t.approve IS NULL OR t.approve = '' OR t.approve = 'pending')
                                       ORDER BY t.id_transaksi DESC LIMIT 5");

// Cek apakah query berhasil untuk menghindari error num_rows
$jumlah_notif_seller = ($query_notif_seller) ? $query_notif_seller->num_rows : 0;

$search = isset($_GET['search']) ? $koneksi->real_escape_string($_GET['search']) : '';
$filter = isset($_GET['filter_kategori']) ? $koneksi->real_escape_string($_GET['filter_kategori']) : '';

// Ambil data kategori untuk dropdown modal
$categories = $koneksi->query("SELECT * FROM category");

// Query utama untuk nampilin produk (Dinamis sesuai search/filter)
$sql = "SELECT products.*, category.kategori 
        FROM products 
        JOIN category ON products.fid_kategori = category.id 
        WHERE products.fid_penjual = '$id_user'";

if (!empty($search)) {
    $sql .= " AND products.nama_produk LIKE '%$search%'";
}

if (!empty($filter)) {
    $sql .= " AND products.fid_kategori = '$filter'";
}

$sql .= " ORDER BY products.id DESC";

$result = $koneksi->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 5px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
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
    <a href="dashboard_penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-house-chimney text-xs"></i>Dashboard
    </a>
    <a href="penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-store text-xs"></i>Seller
    </a>
    <a href="report.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-chart-line text-xs"></i>Report
    </a>
    <a href="approve_products.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-circle-check text-xs"></i>Approve Products
    </a>
    <a href="produk.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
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
        <main class="flex-1 flex flex-col overflow-hidden">
<header class="bg-white/40 backdrop-blur-md p-4 flex items-center justify-between px-8 sticky top-0 z-40">
    <form action="" method="GET" class="flex items-center gap-4 flex-1 max-w-2xl">
        <div class="relative flex-1">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-black text-xs"></i>
            <input type="text" name="search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>" placeholder="Cari nama produk..." 
                   class="w-full bg-blue-50/80 pl-10 pr-4 py-2 rounded-xl text-xs text-[#142C52] outline-none focus:ring-2 focus:ring-blue-200 transition">
        </div>
        
        <select name="filter_kategori" onchange="this.form.submit()" class="bg-blue-50/80 px-4 py-2 rounded-xl text-xs text-[#142C52] font-bold outline-none border-none focus:ring-2 focus:ring-blue-200 cursor-pointer">
            <option value="">Semua Kategori</option>
            <?php 
            $list_kat = $koneksi->query("SELECT * FROM category");
            while($kat = $list_kat->fetch_assoc()): 
            ?>
                <option value="<?= $kat['id'] ?>" <?= (isset($_GET['filter_kategori']) && $_GET['filter_kategori'] == $kat['id']) ? 'selected' : '' ?>>
                    <?= $kat['kategori'] ?>
                </option>
            <?php endwhile; ?>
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

<div class="flex-1 p-8 overflow-y-auto bg-[#F0F4F8]">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h2 class="text-xl font-black italic text-[#142C52]">Data Produk</h2>
            <div class="h-1 bg-[#f7941d] w-10 rounded-full mt-1"></div>
        </div>
        
        <button onclick="openModal()" class="bg-[#142C52] text-white px-6 py-3 rounded-2xl text-[10px] font-black uppercase shadow-lg hover:scale-105 transition">
            <i class="fa-solid fa-plus text-xs"></i> Add New Product
        </button>
    </div>

    <div class="flex-1 pr-2 custom-scrollbar pb-10">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <div class="group bg-white rounded-[3rem] p-7 shadow-sm hover:shadow-2xl transition-all duration-500 border border-transparent hover:border-blue-100">
                    
<div class="aspect-[4/3] w-full bg-slate-100 rounded-[1.5rem] mb-3 overflow-hidden relative shadow-inner shrink-0 flex items-center justify-center p-2">
    <img src="../assets/produk/<?= $row['gambar'] ?>" alt="<?= $row['nama_produk'] ?>" class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-700">
                        
<div class="absolute bottom-4 right-4 bg-white/95 backdrop-blur-md px-4 py-2 rounded-2xl shadow-md border border-slate-100 transition-colors duration-300">
    <p class="text-[8px] font-black text-slate-400 uppercase leading-none mb-1 text-center tracking-widest">
        Stock
    </p>
    
    <?php if ($row['qty'] > 0): ?>
        <p class="text-sm font-black text-[#f7941d] leading-none text-center">
            <?= $row['qty'] ?>
        </p>
    <?php else: ?>
        <p class="text-sm font-black text-red-500 leading-none text-center flex items-center gap-1">
            <span class="w-1.5 h-1.5 bg-red-500 rounded-full animate-pulse"></span> 0
        </p>
    <?php endif; ?>
</div>
                    </div>

                    <div class="space-y-1 mb-4 px-1">
                        <h3 class="text-base font-black text-[#142C52] uppercase truncate tracking-tight"><?= $row['nama_produk'] ?></h3>
                        <p class="text-sm font-black text-blue-500 italic leading-none">Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?></p>
                    </div>

<div class="flex gap-2 pt-4 border-t border-slate-50">
    <button onclick='openDetail(<?= json_encode($row) ?>)' class="flex-1 bg-slate-100 text-[#142C52] h-9 rounded-xl flex items-center justify-center hover:bg-blue-500 hover:text-white transition-all" title="Detail Produk">
        <i class="fa-solid fa-eye text-[12px]"></i>
    </button>

    <button onclick='openModal(<?= json_encode($row) ?>)' class="flex-1 bg-slate-100 text-[#142C52] h-9 rounded-xl flex items-center justify-center hover:bg-green-500 hover:text-white transition-all">
        <i class="fa-solid fa-pen-to-square text-[12px]"></i>
    </button>
    
    <?php if($row['qty'] <= 0): ?>
        <a href="?hapus=<?= $row['id'] ?>" onclick="return confirm('Hapus produk ini?')" class="flex-1 bg-slate-100 text-red-400 h-9 rounded-xl flex items-center justify-center hover:bg-red-500 hover:text-white transition-all">
            <i class="fa-solid fa-trash text-[12px]"></i>
        </a>
    <?php else: ?>
        <button title="Stok masih ada" class="flex-1 bg-slate-50 text-slate-300 h-9 rounded-xl flex items-center justify-center cursor-not-allowed">
            <i class="fa-solid fa-trash text-[12px]"></i>
        </button>
    <?php endif; ?>
</div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-full py-20 flex flex-col items-center opacity-30 text-[#142C52]">
                    <i class="fa-solid fa-box-open text-7xl mb-4"></i>
                    <p class="font-black italic text-sm">Tidak ada produk yang tersedia.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="modalProduk" class="fixed inset-0 z-[999] flex items-center justify-center bg-[#142C52]/60 backdrop-blur-sm hidden">
    <div class="bg-white w-full max-w-md rounded-[2.5rem] shadow-2xl overflow-hidden m-4">
        <div class="bg-[#142C52] p-6 text-white flex justify-between items-center">
            <h2 id="modalTitle" class="text-xl font-black italic">Add Product</h2>
            <button onclick="closeModal()"><i class="fa-solid fa-xmark text-2xl"></i></button>
        </div>
<form action="" method="POST" enctype="multipart/form-data" class="p-8 space-y-4">
    <input type="hidden" name="id_produk" id="form_id">
    
    <div class="grid grid-cols-2 gap-4">
        <div class="col-span-2">
            <label class="text-[9px] font-black uppercase text-gray-400">Product Name</label>
            <input type="text" name="nama_produk" id="form_nama" required class="w-full bg-blue-50 p-3 rounded-xl text-sm font-bold outline-none">
        </div>
        
        <div class="col-span-2">
            <label class="text-[9px] font-black uppercase text-gray-400">Category</label>
            <select name="fid_kategori" id="form_kategori" required class="w-full bg-blue-50 p-3 rounded-xl text-sm font-bold outline-none">
                <option value="">Select Category</option>
                <?php while($cat = $categories->fetch_assoc()): ?>
                    <option value="<?= $cat['id'] ?>"><?= $cat['kategori'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <div>
            <label class="text-[9px] font-black uppercase text-gray-400">Buying Price (Rp)</label>
            <input type="number" name="harga_awal" id="form_harga_awal" required class="w-full bg-blue-50 p-3 rounded-xl text-sm font-bold outline-none">
        </div>
        <div>
            <label class="text-[9px] font-black uppercase text-gray-400">Selling Price (Rp)</label>
            <input type="number" name="harga_jual" id="form_harga_jual" required class="w-full bg-blue-50 p-3 rounded-xl text-sm font-bold outline-none">
        </div>
        
        <div>
    <label class="text-[9px] font-black uppercase text-gray-400">
        Stock (<span id="current_qty_display" class="text-yellow-600 font-bold">0</span>)
    </label>
    <input type="number" name="qty" id="form_qty" required 
           class="w-full bg-blue-50 p-3 rounded-xl text-sm font-bold outline-none">
    <p id="label_qty_type" class="text-[8px] font-bold text-blue-500 mt-1 uppercase">Add Amount</p>
</div>
    <div>
        <label class="text-[9px] font-black uppercase text-gray-400">Product Image</label>
        <div class="mt-1">
            <input type="file" name="gambar" class="w-full text-[9px] font-bold text-slate-400 
                   file:mr-2 file:py-2 file:px-3 file:rounded-full file:border-0 
                   file:bg-[#142C52] file:text-white file:text-[9px] cursor-pointer">
            <p class="text-[8px] text-slate-400 mt-1">*Leave blank if no change</p>
        </div>
    </div>

        <div class="col-span-2">
            <label class="text-[9px] font-black uppercase text-gray-400">Description</label>
            <input type="text" name="deskripsi" id="form_deskripsi" required class="w-full bg-blue-50 p-3 rounded-xl text-sm font-bold outline-none">
        </div>
    </div>

    <div class="flex gap-3 pt-4">
        <button type="button" onclick="closeModal()" class="flex-1 py-3 rounded-xl border text-gray-400 font-black text-[10px] uppercase">Cancel</button>
        <button type="submit" name="simpan_produk" class="flex-1 py-3 rounded-xl bg-[#142C52] text-white font-black text-[10px] uppercase shadow-lg">Save Product</button>
    </div>
</form>
    </div>
</div>

<div id="modalDetail" class="fixed inset-0 z-[1000] flex items-center justify-center bg-[#142C52]/60 backdrop-blur-sm hidden p-4">
    <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        
        <div class="bg-[#142C52] p-6 text-white flex justify-between items-center shrink-0">
            <h2 class="text-xl font-black italic uppercase tracking-tighter">Product Detail</h2>
            <button onclick="closeDetail()"><i class="fa-solid fa-xmark text-2xl"></i></button>
        </div>
        
        <div class="p-8 overflow-y-auto custom-scrollbar">
            <div class="flex flex-col md:flex-row gap-6">
                <div class="w-full md:w-1/3 aspect-square bg-slate-100 rounded-2xl overflow-hidden shrink-0">
                    <img id="detail_gambar" src="" class="w-full h-full object-contain">
                </div>
                
                <div class="flex-1 space-y-3">
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase">Product Name</p>
                        <h3 id="detail_nama" class="text-lg font-black text-[#142C52] leading-tight"></h3>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase">Category</p>
                        <p id="detail_kategori" class="text-sm font-bold text-blue-600"></p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 mt-6 border-t pt-6">
                <div class="bg-slate-50 p-3 rounded-xl">
                    <p class="text-[9px] font-black text-slate-400 uppercase">Buying Price</p>
                    <p id="detail_harga_awal" class="font-bold text-[#142C52]"></p>
                </div>
                <div class="bg-slate-50 p-3 rounded-xl">
                    <p class="text-[9px] font-black text-slate-400 uppercase">Selling Price</p>
                    <p id="detail_harga_jual" class="font-bold text-green-600"></p>
                </div>
                <div class="bg-blue-50 p-3 rounded-xl">
                    <p class="text-[9px] font-black text-blue-400 uppercase">Profit</p>
                    <p id="detail_untung" class="font-black text-blue-600"></p>
                </div>
                <div class="bg-slate-50 p-3 rounded-xl">
                    <p class="text-[9px] font-black text-slate-400 uppercase">Current Stock</p>
                    <p id="detail_qty" class="font-bold text-[#142C52]"></p>
                </div>
            </div>

            <div class="mt-4 bg-slate-50 p-4 rounded-xl border border-slate-100">
                <p class="text-[9px] font-black text-slate-400 uppercase mb-1">Description</p>
                <div id="detail_deskripsi" class="text-xs text-slate-600 leading-relaxed font-medium">
                    </div>
            </div>
        </div>
    </div>
</div>

<script>
function openModal(data = null) {
    const modal = document.getElementById('modalProduk');
    const title = document.getElementById('modalTitle');
    const form = document.querySelector('#modalProduk form');
    const inputQty = document.getElementById('form_qty'); // Ambil element input qty
    
    modal.classList.remove('hidden');
    
    if (data) {
        title.innerText = "Edit Product";
        document.getElementById('form_id').value = data.id;
        document.getElementById('form_nama').value = data.nama_produk;
        document.getElementById('form_kategori').value = data.fid_kategori;
        document.getElementById('form_harga_awal').value = data.harga_awal;
        document.getElementById('form_harga_jual').value = data.harga_jual;
        document.getElementById('form_deskripsi').value = data.deskripsi;
        
        document.getElementById('current_qty_display').innerText = data.qty; 
        inputQty.value = "0"; 
        
        // Saat EDIT: minimal 0 tidak apa-apa (artinya tidak nambah stok)
        inputQty.setAttribute('min', '0');
        document.getElementById('label_qty_type').innerText = "Add Amount";
    } else {
        title.innerText = "Add Product";
        form.reset();
        document.getElementById('form_id').value = "";
        document.getElementById('current_qty_display').innerText = "0";
        
        // Saat TAMBAH: minimal harus 1
        inputQty.value = ""; // Biarkan kosong agar user isi sendiri
        inputQty.setAttribute('min', '1');
        document.getElementById('label_qty_type').innerText = "Initial Stock (Min. 1)";
    }
}

    function closeModal() {
        document.getElementById('modalProduk').classList.add('hidden');
    }

    function openDetail(data) {
    const modal = document.getElementById('modalDetail');
    
    // Isi data ke elemen modal
    document.getElementById('detail_gambar').src = "../assets/produk/" + data.gambar;
    document.getElementById('detail_nama').innerText = data.nama_produk;
    document.getElementById('detail_kategori').innerText = data.kategori ? data.kategori : '-';
    
    // Format Rupiah
    const formatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 });
    
    document.getElementById('detail_harga_awal').innerText = formatter.format(data.harga_awal);
    document.getElementById('detail_harga_jual').innerText = formatter.format(data.harga_jual);
    document.getElementById('detail_untung').innerText = formatter.format(data.keuntungan);
    document.getElementById('detail_qty').innerText = data.qty + " Pcs";
    document.getElementById('detail_deskripsi').innerText = data.deskripsi ? data.deskripsi : 'Tidak ada deskripsi.';

    modal.classList.remove('hidden');
}

function closeDetail() {
    document.getElementById('modalDetail').classList.add('hidden');
}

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