<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pembeli') {
    header("Location: ../login.php");
    exit();
}
$id_pembeli = $_SESSION['id'];
// --- LOGIKA NOTIFIKASI (BARU) ---
$query_notif = $koneksi->query("SELECT t.id_transaksi, t.kode_pesanan, t.approve, t.created_at, p.nama_produk, t.id_penjual 
                                FROM transactions t 
                                JOIN transaction_details td ON t.id_transaksi = td.id_transaksi
                                JOIN products p ON td.id_produk = p.id
                                WHERE t.id_pembeli = '$id_pembeli' 
                                AND t.approve IN ('approve', 'tolak')
                                ORDER BY t.created_at DESC LIMIT 5");
$jumlah_notif = $query_notif->num_rows;

if (isset($_GET['add'])) {
    $id_p_baru = $_GET['add'];
    // 1. Cek di Database dulu
    $cek = $koneksi->query("SELECT * FROM keranjang WHERE id_user = '$id_pembeli' AND id_produk = '$id_p_baru'");
    
    if ($cek->num_rows > 0) {
        $koneksi->query("UPDATE keranjang SET qty = qty + 1 WHERE id_user = '$id_pembeli' AND id_produk = '$id_p_baru'");
    } else {
        $koneksi->query("INSERT INTO keranjang (id_user, id_produk, qty) VALUES ('$id_pembeli', '$id_p_baru', 1)");
    }
    
    // 2. Update Session (agar tampilan langsung berubah)
    $_SESSION['cart'][$id_p_baru] = ($_SESSION['cart'][$id_p_baru] ?? 0) + 1;
    
    header("Location: cart.php"); exit();
}

// 1. LOGIKA PROSES CHECKOUT
if (isset($_POST['checkout'])) {
    $tgl = date('Y-m-d H:i:s');
    
    // BUAT KODE GRUP DISINI (Sekali saja untuk semua penjual)
    $kode_grup = "ORD-" . strtoupper(substr(md5(time()), 0, 5)); 

    $items_per_penjual = [];
    foreach ($_SESSION['cart'] as $id_p => $qty) {
        $p = $koneksi->query("SELECT * FROM products WHERE id='$id_p'")->fetch_assoc();
        $items_per_penjual[$p['fid_penjual']][] = [
            'id' => $id_p,
            'qty' => $qty,
            'harga' => $p['harga_jual'],
            'total' => $p['harga_jual'] * $qty
        ];
    }

    foreach ($items_per_penjual as $id_penjual => $items) {
        // Gabungkan kode grup agar unik di DB tapi awalannya sama
        $kode_pesanan = $kode_grup . "-" . $id_penjual;
        
        $bukti = $_FILES['bukti_transfer']['name'][$id_penjual];
        $tmp = $_FILES['bukti_transfer']['tmp_name'][$id_penjual];
        
        if (!empty($bukti)) {
            move_uploaded_file($tmp, "../assets/bukti/" . $bukti);
            $total_bayar_penjual = array_sum(array_column($items, 'total'));

            $metode_pembayaran = $_POST['metode_pembayaran'][$id_penjual];

            // INSERT ke DB
            $koneksi->query("INSERT INTO transactions (kode_pesanan, id_pembeli, id_penjual, total_harga, bukti, metode_pembayaran, approve, status, no_resi, link_lacak, created_at) 
                             VALUES ('$kode_pesanan', '$id_pembeli', '$id_penjual', '$total_bayar_penjual', '$bukti', '$metode_pembayaran', '', '', '', '','$tgl')");
            
            $id_transaksi = $koneksi->insert_id;
            foreach ($items as $item) {
                $koneksi->query("INSERT INTO transaction_details (id_transaksi, id_produk, qty, harga_saat_ini) 
                                 VALUES ('$id_transaksi', '{$item['id']}', '{$item['qty']}', '{$item['harga']}')");
            }
        }
    }
    
    unset($_SESSION['cart']);
    echo "<script>alert('Checkout Berhasil!'); window.location='invoice.php?kode=$kode_grup';</script>";
    exit();

    // Di dalam logika if (isset($_POST['checkout']))
$koneksi->query("DELETE FROM keranjang WHERE id_user = '$id_pembeli'");
unset($_SESSION['cart']);
}

// 2. LOGIKA UPDATE QTY & REMOVE
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    header("Location: cart.php"); exit();
}

if (isset($_GET['update']) && isset($_GET['id'])) {
    $id_update = $_GET['id'];
    
    if ($_GET['update'] == 'plus') {
        // --- CEK STOK SEBELUM TAMBAH ---
        $ambil_stok = $koneksi->query("SELECT qty FROM products WHERE id = '$id_update'")->fetch_assoc();
        $stok_tersedia = $ambil_stok['qty'];
        $qty_sekarang = $_SESSION['cart'][$id_update];

        if ($qty_sekarang < $stok_tersedia) {
            $_SESSION['cart'][$id_update]++;
        } else {
            // Jika stok tidak mencukupi
            echo "<script>alert('Gagal nambah! Stok produk tinggal $stok_tersedia, kamu sudah mengambil semua stok yang ada.'); window.location='cart.php';</script>";
            exit();
        }
    } 
    elseif ($_GET['update'] == 'minus') {
        if ($_SESSION['cart'][$id_update] > 1) $_SESSION['cart'][$id_update]--;
        else unset($_SESSION['cart'][$id_update]);
    }
    header("Location: cart.php"); exit();
}

$total_belanja = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
    <a href="order.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-bag-shopping text-xs"></i>Order
    </a>
    <a href="cart.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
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
                    <input type="text" name="search" value="<?= isset($search) ? htmlspecialchars($search) : '' ?>" placeholder="Cari buku favoritmu..." 
                           class="w-full bg-white pl-10 pr-4 py-2 rounded-xl text-xs text-[#142C52] outline-none focus:ring-2 focus:ring-blue-200 transition shadow-sm">
                </div>
                
                <select name="filter_kategori" onchange="this.form.submit()" class="bg-white px-4 py-2 rounded-xl text-xs text-[#142C52] font-bold outline-none shadow-sm cursor-pointer">
                    <option value="">Semua Kategori</option>
                    <?php 
                    $list_kat = $koneksi->query("SELECT * FROM category");
                    while($kat = $list_kat->fetch_assoc()): 
                    ?>
                        <option value="<?= $kat['id'] ?>" <?= (isset($filter) && $filter == $kat['id']) ? 'selected' : '' ?>>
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
                    <h2 class="text-xl font-black italic text-[#142C52] uppercase tracking-tight">Kelola Keranjangmu</h2>
                    <div class="h-1 bg-[#f7941d] w-10 rounded-full mt-1"></div>
                </div>
            </div>

            <div class="flex flex-col lg:flex-row gap-8 overflow-hidden">
                <div class="flex-1 overflow-y-auto pr-2 space-y-4">
                    <?php 
                    if (!empty($_SESSION['cart'])): 
                        $penjual_list = [];
                        foreach ($_SESSION['cart'] as $id => $qty):
                            $ambil = $koneksi->query("SELECT p.*, u.username as nama_penjual, u.norek 
                                                     FROM products p 
                                                     JOIN user u ON p.fid_penjual = u.id 
                                                     WHERE p.id = '$id'");
                            $data = $ambil->fetch_assoc();
                            $subtotal = $data['harga_jual'] * $qty;
                            $total_belanja += $subtotal;
                            
                            $penjual_list[$data['fid_penjual']] = [
                                'nama' => $data['nama_penjual'],
                                'rek' => $data['norek']
                            ];
                    ?>
                    <div class="bg-white p-6 rounded-[2rem] shadow-sm flex items-center gap-6 border border-transparent hover:border-blue-100 transition-all">
                        <img src="../assets/produk/<?= $data['gambar'] ?>" class="w-20 h-20 object-contain bg-slate-50 rounded-xl">
                        <div class="flex-1">
                            <h3 class="font-black text-[#142C52] uppercase text-sm"><?= $data['nama_produk'] ?></h3>
                            <p class="text-[10px] text-blue-500">Penjual: <?= $data['nama_penjual'] ?></p>
                            <p class="text-blue-500 font-bold text-xs italic">Rp <?= number_format($data['harga_jual'], 0, ',', '.') ?></p>
                        </div>

                        <div class="flex items-center gap-3 bg-slate-100 p-1 rounded-xl">
                            <a href="?update=minus&id=<?= $id ?>" class="w-8 h-8 flex items-center justify-center bg-white rounded-lg shadow-sm"><i class="fa-solid fa-minus text-[10px]"></i></a>
                            <span class="font-black text-sm w-5 text-center"><?= $qty ?></span>
                            <a href="?update=plus&id=<?= $id ?>" class="w-8 h-8 flex items-center justify-center bg-white rounded-lg shadow-sm"><i class="fa-solid fa-plus text-[10px]"></i></a>
                        </div>

                        <div class="text-right min-w-[120px]">
                            <p class="font-black text-[#142C52]">Rp <?= number_format($subtotal, 0, ',', '.') ?></p>
                        </div>

                        <a href="?remove=<?= $id ?>" class="text-slate-300 hover:text-red-500 ml-4"><i class="fa-solid fa-trash-can"></i></a>
                    </div>
                    <?php endforeach; else: ?>
                    <div class="bg-white/50 border-2 border-dashed rounded-[3rem] p-20 flex flex-col items-center justify-center text-slate-400">
                        <i class="fa-solid fa-cart-arrow-down text-5xl mb-4"></i>
                        <p class="font-bold italic">Keranjang belanja kamu masih kosong.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($_SESSION['cart'])): ?>
                <div class="w-full lg:w-96">
                    <form action="" method="POST" enctype="multipart/form-data" class="bg-[#142C52] p-8 rounded-[2.5rem] text-white shadow-xl">
                        <h3 class="font-black italic uppercase text-lg mb-4">Pembayaran Transfer</h3>
                        
                        <div class="bg-white/10 p-4 rounded-2xl mb-6 space-y-6">
                            <p class="text-[10px] font-black uppercase text-orange-400 tracking-widest">Daftar Rekening & Upload:</p>
<?php foreach($penjual_list as $id_penj => $pl): 
    // Ambil file QRIS dari tabel user milik penjual terkait
    $data_penjual = $koneksi->query("SELECT qris FROM user WHERE id = '$id_penj'")->fetch_assoc();
?>
    <div class="border-b border-white/10 pb-4 mb-4">
        <p class="text-[10px] font-black text-orange-400 mb-2 uppercase tracking-widest">Penjual: <?= $pl['nama'] ?></p>
        
        <div class="flex gap-4 mb-3">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="metode_pembayaran[<?= $id_penj ?>]" value="transfer" checked 
                       onclick="document.getElementById('qris_box_<?= $id_penj ?>').classList.add('hidden')"
                       class="accent-orange-500">
                <span class="text-[10px] font-bold">Transfer Bank</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="metode_pembayaran[<?= $id_penj ?>]" value="qris" 
                       onclick="document.getElementById('qris_box_<?= $id_penj ?>').classList.remove('hidden')"
                       class="accent-orange-500">
                <span class="text-[10px] font-bold">QRIS</span>
            </label>
        </div>

        <div class="bg-white/5 p-3 rounded-xl mb-2">
            <p class="text-[11px] font-bold text-white"><?= $pl['rek'] ?></p>
            <p class="text-[9px] opacity-60 italic">A/N: <?= $pl['nama'] ?></p>
        </div>

        <div id="qris_box_<?= $id_penj ?>" class="hidden mb-3 bg-white p-3 rounded-2xl text-center">
            <p class="text-[8px] text-gray-900 font-black mb-2">SCAN UNTUK BAYAR</p>
            <?php if(!empty($data_penjual['qris'])): ?>
                <img src="../assets/qris/<?= $data_penjual['qris'] ?>" class="w-32 h-32 mx-auto rounded-lg object-cover">
            <?php else: ?>
                <p class="text-[9px] text-red-500 italic font-bold">QRIS Belum Diupload Penjual</p>
            <?php endif; ?>
        </div>

        <label class="text-[8px] font-black uppercase opacity-50 block mb-1">Upload Bukti Bayar</label>
        <input type="file" name="bukti_transfer[<?= $id_penj ?>]" required class="w-full text-[9px] bg-white/5 p-2 rounded-lg border border-white/10">
    </div>
<?php endforeach; ?>
                        </div>

                        <div class="flex justify-between items-end mb-6">
                            <span class="text-xs opacity-70 font-bold uppercase">Total Belanja</span>
                            <span class="text-xl font-black text-[#f7941d]">Rp <?= number_format($total_belanja, 0, ',', '.') ?></span>
                        </div>

                        <button type="submit" name="checkout" class="w-full bg-[#f7941d] hover:bg-orange-500 text-white font-black py-4 rounded-2xl transition-all shadow-lg uppercase text-[10px] tracking-widest">
                            Konfirmasi & Checkout
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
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
    </script>
</body>
</html>