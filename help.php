<?php
session_start();
include 'koneksi.php';

// Proteksi: Jika belum login, tendang ke login.php
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['id'];
$role_user = $_SESSION['role'];

// --- 1. LOGIKA NOTIFIKASI KHUSUS PENJUAL ---
$jumlah_notif_seller = 0;
$query_notif_seller = null;

if ($role_user === 'penjual') {
    $query_notif_seller = $koneksi->query("SELECT t.kode_pesanan, t.id_transaksi, u.username as nama_pembeli
                                           FROM transactions t 
                                           JOIN user u ON t.id_pembeli = u.id
                                           WHERE t.id_penjual = '$id_user' 
                                           AND (t.approve IS NULL OR t.approve = '' OR t.approve = 'pending')
                                           ORDER BY t.id_transaksi DESC LIMIT 5");
    $jumlah_notif_seller = ($query_notif_seller) ? $query_notif_seller->num_rows : 0;

    // Tambahan: Hitung total customer unik untuk box info
    $res_pembeli = $koneksi->query("SELECT COUNT(DISTINCT id_pembeli) as total FROM transactions WHERE id_penjual = '$id_user'");
    $row_pembeli = $res_pembeli->fetch_assoc();
    $jumlah_pembeli = $row_pembeli['total'] ?? 0;
}

// --- 2. LOGIKA NOTIFIKASI KHUSUS PEMBELI ---
$jumlah_notif = 0;
$query_notif = null;

if ($role_user === 'pembeli') {
    // Ambil notifikasi pesanan yang baru saja di-update statusnya
$query_notif = $koneksi->query("SELECT t.kode_pesanan, t.approve, t.created_at, p.nama_produk, t.id_penjual
                                FROM transactions t 
                                JOIN transaction_details td ON t.id_transaksi = td.id_transaksi
                                JOIN products p ON td.id_produk = p.id
                                WHERE t.id_pembeli = '$id_user' 
                                AND t.approve IN ('approve', 'tolak')
                                ORDER BY t.created_at DESC LIMIT 5");
$jumlah_notif = $query_notif->num_rows;
}

// --- 3. QUERY UTAMA DATA (Contoh: Menampilkan Produk) ---
// Kita buat query yang fleksibel berdasarkan search dan filter
$sql = "SELECT * FROM products WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND (nama_produk LIKE '%$search%' OR deskripsi LIKE '%$search%')";
}

if (!empty($filter)) {
    $sql .= " AND kategori = '$filter'";
}

$sql .= " ORDER BY id DESC";
$result_produk = $koneksi->query($sql);

$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Help - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-[#F8FAFC] text-[#142C52] flex h-screen overflow-hidden">

<aside class="w-64 bg-[#142C52] text-white flex flex-col shadow-xl sticky top-0 h-screen">
        <div class="px-6 py-6 flex items-center gap-3 border-b border-white/10">
            <div class="w-10 h-10 rounded-xl bg-white text-[#142C52] flex items-center justify-center font-bold">BS</div>
            <p class="font-semibold tracking-wide leading-none">Book Store</p>
        </div>

        <nav class="px-4 mt-6 space-y-1 text-sm flex-1 overflow-y-auto">
            <?php if ($role_user == 'superadmin'): ?>
            <a href="./superadmin/dashboard_super.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                <i class="fa-solid fa-user-shield text-xs"></i>Dashboard
            </a>
            <a href="./superadmin/penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                <i class="fa-solid fa-user-shield text-xs"></i>Seller
            </a>
            <a href="./superadmin/pembeli.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                <i class="fa-solid fa-users text-xs"></i>Customer
            </a>
            <a href="./superadmin/kategori.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                <i class="fa-solid fa-layer-group text-xs"></i>Category
            </a>

            <?php elseif ($role_user == 'penjual'): ?>
                <a href="./penjual/dashboard_penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-house-chimney text-xs"></i>Dashboard
                </a>
                <a href="./penjual/penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-store text-xs"></i>Seller
                </a>
                <a href="./penjual/report.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-chart-line text-xs"></i>Report
                </a>
                <a href="./penjual/approve_products.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-circle-check text-xs"></i>Approve Products
                </a>
                <a href="./penjual/produk.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-box text-xs"></i>Products
                </a>
                <a href="./penjual/chat.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-comments text-xs"></i>Chat

            <?php elseif ($role_user == 'pembeli'): ?>
                <a href="./pembeli/dashboard_pembeli.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-house-chimney text-xs"></i>Dashboard
                </a>
                <a href="./pembeli/order.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-bag-shopping text-xs"></i>Order
                </a>
                <a href="./pembeli/cart.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-cart-shopping text-xs"></i>Cart
                </a>
                <a href="./pembeli/status.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-truck-fast text-xs"></i>Status
                </a>
                <a href="./pembeli/chat.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-comments text-xs"></i>Chat
                </a>
                <a href="./pembeli/report.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-flag text-xs"></i>Report
                </a>
            <?php endif; ?>

            <a href="help.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
                <i class="fa-solid fa-circle-question text-xs"></i>Help
            </a>

            <?php if ($role_user != 'superadmin'): ?>
            <a href="profile.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                <i class="fa-solid fa-user-gear text-xs"></i>My Account
            </a>
            <?php endif; ?>
        </nav>

        <div class="p-4 border-t border-white/10">
            <a href="logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm hover:bg-red-500/10 hover:text-red-400 transition">
                <i class="fa-solid fa-right-from-bracket"></i> Sign Out
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col overflow-hidden">
        <header class="bg-white/40 backdrop-blur-md p-4 flex items-center justify-between px-8 sticky top-0 z-40">
            <form action="" method="GET" class="flex items-center gap-4 flex-1 max-w-2xl">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-black text-xs"></i>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari kategori..." 
                           class="w-full bg-blue-50/80 pl-10 pr-4 py-2 rounded-xl text-xs text-[#142C52] outline-none focus:ring-2 focus:ring-blue-200 transition">
                </div>
                <select name="filter" class="bg-blue-50/80 px-4 py-2 rounded-xl text-xs text-[#142C52] font-bold outline-none border-none focus:ring-2 focus:ring-blue-200 cursor-pointer">
                    <option value="">Semua Topik</option>
                    <option value="akun" <?= $filter == 'akun' ? 'selected' : '' ?>>Akun & Keamanan</option>
                    <option value="transaksi" <?= $filter == 'transaksi' ? 'selected' : '' ?>>Transaksi & Produk</option>
                    <option value="teknis" <?= $filter == 'teknis' ? 'selected' : '' ?>>Kendala Teknis</option>
                </select>
            </form>

<?php if ($_SESSION['role'] !== 'superadmin'): ?>
    <div class="relative ml-4" id="notif-wrapper">
<?php 
    // Tentukan skema warna di awal supaya rapi
    if ($_SESSION['role'] === 'penjual') {
        $bg_color    = 'bg-red-50';      // Background bulatan merah muda
        $icon_color  = 'text-red-600';   // Ikon lonceng merah
        $dot_color   = 'bg-red-500';    // Titik notif merah
        $hover_color = 'hover:bg-red-100';
    } else {
        $bg_color    = 'bg-blue-50';     // Background bulatan biru muda
        $icon_color  = 'text-blue-600';  // Ikon lonceng biru
        $dot_color   = 'bg-blue-500';   // Titik notif biru
        $hover_color = 'hover:bg-blue-100';
    }
?>

<button onclick="toggleNotif()" class="w-10 h-10 <?= $bg_color ?> <?= $hover_color ?> rounded-full flex items-center justify-center relative transition">
    <i class="fa-solid fa-bell <?= $icon_color ?>"></i>
    
    <?php 
        $show_dot = false;
        if ($_SESSION['role'] === 'penjual' && ($jumlah_notif_seller ?? 0) > 0) $show_dot = true;
        if ($_SESSION['role'] === 'pembeli' && ($jumlah_notif ?? 0) > 0) $show_dot = true;
        
        if($show_dot): 
    ?>
        <span class="absolute top-2.5 right-2.5 w-2 h-2 <?= $dot_color ?> rounded-full border-2 border-white"></span>
    <?php endif; ?>
</button> 

        <div id="dropdown-notif" class="absolute right-0 mt-3 w-80 bg-white shadow-2xl rounded-2xl overflow-hidden hidden z-50 border border-gray-100">
    <div class="bg-[#142C52] p-4 text-white text-xs font-bold uppercase tracking-wider">
        <?= ($_SESSION['role'] === 'penjual') ? 'Pesanan Masuk' : 'Notifikasi Pesanan' ?>
    </div>
    
    <div class="max-h-64 overflow-y-auto custom-scrollbar">
        <?php 
        // Logika Penjual
        if ($_SESSION['role'] === 'penjual'): 
            if ($jumlah_notif_seller > 0): 
                while ($n = $query_notif_seller->fetch_assoc()): ?>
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
                <?php endwhile; 
            else: ?>
                <div class="p-8 text-center text-gray-400 text-[10px]">Belum ada pesanan baru</div>
            <?php endif; ?>

        <?php 
        // Logika Pembeli
        elseif ($_SESSION['role'] === 'pembeli'): 
            if ($jumlah_notif > 0): 
                while ($n = $query_notif->fetch_assoc()): 
                    $is_approve = ($n['approve'] == 'approve'); ?>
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
                                
                                <?php if (!$is_approve): ?>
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
                                           class="flex items-center gap-2 px-3 py-2 bg-[#142C52] text-white rounded-xl text-[8px] font-black uppercase tracking-widest hover:bg-blue-600 transition shadow-md">
                                            <i class="fa-solid fa-comments"></i> Hubungi Penjual
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <p class="text-[9px] text-gray-400 mt-1 italic"><?= date('d M, H:i', strtotime($n['created_at'])) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endwhile; 
            else: ?>
                <div class="p-8 text-center text-gray-400 text-[10px]">Belum ada notifikasi baru</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($_SESSION['role'] === 'penjual'): ?>
        <div class="bg-gray-50 p-2 text-center border-t">
            <a href="approve_products.php" class="text-[10px] font-bold text-[#142C52] hover:underline">Lihat Semua Antrean</a>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>
        </header>

        <div class="flex-1 p-8 overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-black italic">Pertanyaan yang Sering Diajukan</h2>
            </div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8" id="faq-container">
    
    <?php if ($role_user == 'superadmin'): ?>
        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="akun">
            <button onclick="toggleFaq('sa1')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Bagaimana cara memantau seluruh pengguna di sistem?</span>
                <i id="icon-sa1" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-sa1" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Superadmin memiliki akses ke menu Manajemen Akun (Penjual & Pembeli) untuk melihat data lengkap pengguna, termasuk NIK dan status akun mereka.
            </div>
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="transaksi">
            <button onclick="toggleFaq('sa2')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Apakah Superadmin bisa menonaktifkan akun?</span>
                <i id="icon-sa2" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-sa2" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Ya, Superadmin dapat mengubah status akun menjadi "Tidak Aktif" melalui Manajemen User dihalaman seller ataupun customer.
            </div>
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="akun">
            <button onclick="toggleFaq('sa3')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Bagaimana cara menambah kategori buku baru secara global?</span>
                <i id="icon-sa3" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-sa3" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Anda dapat masuk ke halaman Kategori. Kategori yang Anda tambahkan di sini akan langsung tersedia sebagai pilihan bagi semua penjual saat mereka mengunggah produk.
            </div>
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="teknis">
            <button onclick="toggleFaq('sa4')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Bagaimana cara membantu pengguna yang lupa password?</span>
                <i id="icon-sa4" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-sa4" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Superadmin dapat melihat password pengguna di database user atau membantu memperbarui status akun jika diperlukan tindakan darurat.
            </div>
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="transaksi">
            <button onclick="toggleFaq('sa5')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Apa fungsi NIK dalam pendaftaran pengguna?</span>
                <i id="icon-sa5" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-sa5" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                NIK digunakan sebagai validasi data identitas untuk meningkatkan keamanan dan kepercayaan transaksi antara penjual dan pembeli di dalam platform.
            </div>
        </div>

    <?php elseif ($role_user == 'penjual'): ?>
        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="transaksi">
            <button onclick="toggleFaq('s1')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Bagaimana cara melihat keuntungan bersih toko saya?</span>
                <i id="icon-s1" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-s1" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Anda dapat mengakses menu Laporan. Sistem secara otomatis menghitung selisih antara harga jual dan harga modal (harga awal) untuk menampilkan total keuntungan harian dan bulanan.
            </div>
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="transaksi">
            <button onclick="toggleFaq('s2')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Apa yang harus dilakukan jika stok produk habis?</span>
                <i id="icon-s2" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-s2" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Anda dapat memperbarui jumlah stok melalui halaman Produk. Pastikan data stok selalu sinkron dengan jumlah fisik buku agar tidak terjadi pembatalan pesanan.
            </div>
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="transaksi">
            <button onclick="toggleFaq('s3')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Bagaimana cara menyetujui (approve) pembayaran pembeli?</span>
                <i id="icon-s3" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-s3" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Masuk ke halaman approve, periksa foto bukti transfer yang diunggah pembeli. Jika foto bukti pembayaran sesuai, ubah status menjadi "Approve" agar pembeli dapat melihat pembaruan di halaman status mereka.
            </div>
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="teknis">
            <button onclick="toggleFaq('s4')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Di mana saya memasukkan nomor resi pengiriman?</span>
                <i id="icon-s4" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-s4" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Nomor resi dapat diinput melalui halaman approve dibagian detail transaksi, setelah Anda menyetujui pesanan. Mengisi nomor resi akan memunculkan fitur lacak otomatis bagi pembeli.
            </div>
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="akun">
            <button onclick="toggleFaq('s5')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Apakah saya bisa berkomunikasi langsung dengan pembeli?</span>
                <i id="icon-s5" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-s5" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Ya, gunakan fitur Chat. Anda bisa menjawab pertanyaan pembeli mengenai detail buku atau koordinasi pengiriman melalui menu tersebut.
            </div>
        </div>

    <?php elseif ($role_user == 'pembeli'): ?>
        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="transaksi">
            <button onclick="toggleFaq('b1')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Bagaimana cara melacak status pesanan saya?</span>
                <i id="icon-b1" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-b1" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Anda dapat masuk ke halaman Status, jika penjual sudah memasukkan nomor resi, Anda bisa mengklik ikon lokasi untuk melacaknya secara langsung.
            </div>
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="transaksi">
            <button onclick="toggleFaq('b2')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Di mana saya bisa melihat bukti pembayaran yang sudah saya unggah?</span>
                <i id="icon-b2" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-b2" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Anda dapat melihatnya di halaman Status pada kolom Bukti pembayaran. Klik gambar mini untuk membuka foto bukti transfer dalam ukuran penuh.
            </div>
        </div>

<div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="transaksi">
            <button onclick="toggleFaq('b3')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Apa yang harus saya lakukan jika pesanan ditolak?</span>
                <i id="icon-b3" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-b3" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Jika kolom Approve menunjukkan status "Tolak", berarti pesanan Anda di refund. Jika seperti itu, Anda dapat datang ke kantor untuk refund. Anda dapat melihat alasan penolakan dengan menghubungi penjual untuk informasi detail. 
        </div>

        <div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="akun">
            <button onclick="toggleFaq('b4')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Bagaimana cara mencetak invoice belanja?</span>
                <i id="icon-b4" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-b4" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Setelah melakukan pemesanan, Anda akan diarahkan ke halaman Ringkasan Pesanan (Invoice). Setelah itu, Anda bisa klik lihat struk. Gunakan tombol Print untuk menyimpan atau mencetak bukti transaksi tersebut.
            </div>
        </div>

<div class="faq-item bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden" data-topic="transaksi">
            <button onclick="toggleFaq('b5')" class="w-full flex items-center justify-between p-6 text-left hover:bg-slate-50 transition-all">
                <span class="font-bold text-sm">Apakah saya bisa membeli buku dari penjual yang berbeda dalam satu transaksi?</span>
                <i id="icon-b5" class="fa-solid fa-plus text-[10px] text-slate-300 transition-transform"></i>
            </button>
            <div id="ans-b5" class="hidden p-6 pt-0 text-xs text-slate-500 leading-relaxed border-t border-slate-50">
                Ya, sistem mendukung pembelian dari berbagai penjual. Di halaman Invoice, pesanan Anda akan dikelompokkan berdasarkan nama penjual masing-masing.
            </div>
        </div>
    <?php endif; ?>

</div>
        </div>
    </main>

<script>
    function toggleFaq(id) {
        const ans = document.getElementById('ans-' + id);
        const icon = document.getElementById('icon-' + id);
        ans.classList.toggle('hidden');
        icon.classList.toggle('fa-plus');
        icon.classList.toggle('fa-minus');
    }

    const filterSelect = document.querySelector('select[name="filter"]');
    const searchInput = document.querySelector('input[name="search"]');
    const faqItems = document.querySelectorAll('.faq-item');

    function applyFilter() {
        let fValue = filterSelect.value.toLowerCase();
        let sValue = searchInput.value.toLowerCase();

        faqItems.forEach(item => {
            let topic = item.getAttribute('data-topic') || "";
            let text = item.innerText.toLowerCase();

            let matchFilter = (fValue === "" || topic === fValue);
            let matchSearch = (sValue === "" || text.includes(sValue));

            if (matchFilter && matchSearch) {
                item.style.display = "block";
            } else {
                item.style.display = "none";
            }
        });
    }

    // Filter jalan saat dropdown diganti
    filterSelect.addEventListener('change', applyFilter);

    // Filter jalan saat kamu ngetik di kolom search (Real-time!)
    searchInput.addEventListener('input', (e) => {
        e.preventDefault(); // Mencegah form submit kalau kamu tekan Enter
        applyFilter();
    });

    // Mencegah form reload saat tekan enter di kolom search
    document.querySelector('form').addEventListener('submit', function(e) {
        e.preventDefault();
        applyFilter();
    });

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