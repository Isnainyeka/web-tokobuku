<?php
session_start();
include '../koneksi.php';

// Proteksi Role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'penjual') {
    header("Location: ../login.php");
    exit();
}

$fid_penjual = $_SESSION['id'];

$query_notif_seller = $koneksi->query("SELECT t.kode_pesanan, t.id_transaksi, u.username as nama_pembeli
                                       FROM transactions t 
                                       JOIN user u ON t.id_pembeli = u.id
                                       WHERE t.id_penjual = '$fid_penjual' 
                                       AND (t.approve IS NULL OR t.approve = '' OR t.approve = 'pending')
                                       ORDER BY t.id_transaksi DESC LIMIT 5");

// Cek apakah query berhasil untuk menghindari error num_rows
$jumlah_notif_seller = ($query_notif_seller) ? $query_notif_seller->num_rows : 0;

$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : ''; // Tambahkan ini

// --- LOGIKA PROSES APPROVAL (SETUJU/TOLAK) ---
if (isset($_POST['proses_approval'])) {
    $id_t = mysqli_real_escape_string($koneksi, $_POST['id_transaksi']);
    $pilihan_tombol = $_POST['aksi']; // Ini isinya 'Setuju' atau 'Tolak' dari tombol modal

    if ($pilihan_tombol == 'Setuju') {
        $status_approve = 'approve'; // Sesuai ENUM di database
        $status_order   = 'dikirim'; // Sesuai ENUM di database
    } else {
        $status_approve = 'tolak';   // Sesuai ENUM di database
        $status_order   = 'refund';  // Sesuai ENUM di database
    }
    
    // Update sekaligus kedua kolom: approve dan status
    $query = "UPDATE transactions SET 
              approve = '$status_approve', 
              status = '$status_order' 
              WHERE id_transaksi = '$id_t'";
              
    if ($koneksi->query($query)) {
        echo "<script>alert('Pesanan #$id_t BERHASIL di-$pilihan_tombol'); window.location='approve_products.php';</script>";
    } else {
        echo "<script>alert('Gagal update: " . $koneksi->error . "');</script>";
    }
}

// --- LOGIKA PROSES SIMPAN RESI ---
if (isset($_POST['simpan_resi'])) {
    $id_t  = mysqli_real_escape_string($koneksi, $_POST['id_transaksi']);
    $resi  = mysqli_real_escape_string($koneksi, $_POST['no_resi']);
    $lacak = "https://www.cekresi.com/?noresi=" . $resi;

    $cek_resi = $koneksi->query("SELECT id_transaksi FROM transactions WHERE no_resi = '$resi' AND id_transaksi != '$id_t'");

    if ($cek_resi->num_rows > 0) {
        echo "<script>alert('Gagal! Nomor Resi ini sudah terdaftar untuk pesanan lain.'); window.history.back();</script>";
    } else {
        $koneksi->query("UPDATE transactions SET no_resi = '$resi', link_lacak = '$lacak', status = 'Dikirim' WHERE id_transaksi = '$id_t'");
        echo "<script>alert('Resi berhasil diperbarui!'); window.location='approve_products.php';</script>";
    }
}

// --- LOGIKA HAPUS REFUND ---
if (isset($_POST['delete_transaction'])) {
    $id_trans = mysqli_real_escape_string($koneksi, $_POST['id_transaksi']);
    $sql_del = "DELETE FROM transactions WHERE id_transaksi = '$id_trans' AND status = 'Refund'";
    if (mysqli_query($koneksi, $sql_del)) {
        echo "<script>alert('Data Refund berhasil dihapus!'); window.location='approve_products.php';</script>";
    } else {
        echo "<script>alert('Gagal hapus data!');</script>";
    }
}

// --- QUERY UTAMA ---
$sql = "SELECT 
            t.*, 
            u_pembeli.username AS nama_pembeli, 
            u_pembeli.alamat AS alamat_pembeli,
            GROUP_CONCAT(p.nama_produk SEPARATOR '<br>') as judul_buku, 
            GROUP_CONCAT(td.qty SEPARATOR '<br>') as total_qty
        FROM transactions t 
        JOIN transaction_details td ON t.id_transaksi = td.id_transaksi 
        JOIN products p ON td.id_produk = p.id 
        JOIN user u_pembeli ON t.id_pembeli = u_pembeli.id
        WHERE t.id_penjual = '$fid_penjual' ";

// Logika Search
if(!empty($search)) {
    $sql .= " AND (u_pembeli.username LIKE '%$search%' OR t.kode_pesanan LIKE '%$search%') ";
}

// LOGIKA FILTER STATUS
if(!empty($filter_status)) {
    if($filter_status == 'pending') {
        $sql .= " AND (t.approve IS NULL OR t.approve = '' OR t.approve = 'pending') ";
    } elseif($filter_status == 'selesai') {
        $sql .= " AND t.status = 'selesai' "; // Filter khusus pesanan selesai
    } else {
        $sql .= " AND t.approve = '$filter_status' ";
    }
}

$sql .= " GROUP BY t.id_transaksi ORDER BY t.created_at DESC";
$result = mysqli_query($koneksi, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Approve Products - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-[#F4F7FB] min-h-screen flex">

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
    <a href="approve_products.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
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
    <option value="pending" <?= $filter_status == 'pending' ? 'selected' : '' ?>>Pending</option>
    <option value="approve" <?= $filter_status == 'approve' ? 'selected' : '' ?>>Approve</option>
    <option value="dikirim" <?= $filter_status == 'dikirim' ? 'selected' : '' ?>>Dikirim</option>
    <option value="selesai" <?= $filter_status == 'selesai' ? 'selected' : '' ?>>Selesai</option> <option value="tolak" <?= $filter_status == 'tolak' ? 'selected' : '' ?>>Tolak</option>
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

    <div class="flex-1 overflow-auto p-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-300 overflow-hidden">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-gray-100 text-center text-[10px] font-bold uppercase tracking-wider border-b border-gray-300 text-gray-600">
                        <th class="p-3 border-r border-gray-200">Kode</th>
                        <th class="p-3 border-r border-gray-200 text-left">Judul Buku</th>
                        <th class="p-3 border-r border-gray-200">QTY</th>
                        <th class="p-3 border-r border-gray-200">Bukti</th>
                        <th class="p-3 border-r border-gray-200">Metode</th>
                        <th class="p-3 border-r border-gray-200">Approve</th>
                        <th class="p-3 border-r border-gray-200">Status</th>
                        <th class="p-3 border-r border-gray-200">Resi</th>
                        <th class="p-3 border-r border-gray-200 text-left">Alamat</th>
                        <th class="p-3 border-r border-gray-200">Pembeli</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-center text-[11px]">
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr class="border-b border-gray-100 hover:bg-blue-50/30 transition">
                        <td class="p-3 border-r border-gray-100 font-bold text-blue-700">#<?= $row['kode_pesanan'] ?></td>
                        <td class="p-3 border-r border-gray-100 text-left leading-relaxed font-medium"><?= $row['judul_buku'] ?></td>
                        <td class="p-3 border-r border-gray-100 font-bold text-orange-600"><?= $row['total_qty'] ?></td>
                        <td class="p-3 border-r border-gray-100">
                            <img src="../assets/bukti/<?= $row['bukti'] ?>" class="h-10 w-10 object-cover mx-auto rounded border shadow-sm">
                        </td>
                        <td class="p-3 border-r border-gray-100 uppercase font-semibold text-gray-500"><?= $row['metode_pembayaran'] ?></td>
<td class="p-3 border-r border-gray-100">
    <?php 
        // Cek isi kolom 'approve' dari database
        if ($row['approve'] == 'approve') {
            $label = 'Setuju'; $warna = 'emerald';
        } elseif ($row['approve'] == 'tolak') {
            $label = 'Tolak'; $warna = 'rose';
        } else {
            $label = 'Pending'; $warna = 'amber';
        }
    ?>
    <span class="px-2 py-1 rounded bg-<?= $warna ?>-100 text-<?= $warna ?>-700 font-bold text-[9px]">
        <?= $label ?>
    </span>
</td>
                        <td class="p-3 border-r border-gray-100">
    <div class="flex flex-col items-center">
        <span class="italic font-bold text-blue-600"><?= strtoupper($row['status']) ?></span>
        <?php if ($row['status'] === 'refund' || $row['approve'] == 'tolak'): ?>
            <span class="text-[8px] text-red-500 font-medium leading-none mt-1">
                *Konfirmasi Alasan ke Pembeli
            </span>
        <?php endif; ?>
    </div>
</td>
                        <td class="p-3 border-r border-gray-100 font-mono text-gray-400"><?= $row['no_resi'] ?: '-' ?></td>
                        <td class="p-3 border-r border-gray-100 text-left max-w-[150px] truncate" title="<?= $row['alamat_pembeli'] ?>"><?= $row['alamat_pembeli'] ?></td>
                        <td class="p-3 border-r border-gray-100 font-semibold"><?= $row['nama_pembeli'] ?></td>
<td class="p-3">
    <div class="flex items-center justify-center gap-1">
        <?php if ($row['status'] === 'refund'): ?>
            <?php 
                $waktu_transaksi = strtotime($row['created_at']); 
                $sekarang = time();
                $selisih = $sekarang - $waktu_transaksi;
                $sisa_waktu = 5 - $selisih;
            ?>
            <form method="POST" onsubmit="return confirm('Yakin mau hapus data refund ini?')">
                <input type="hidden" name="id_transaksi" value="<?= $row['id_transaksi'] ?>">
                <button type="submit" name="delete_transaction" 
                    id="btn-del-<?= $row['id_transaksi'] ?>" 
                    data-start="<?= $waktu_transaksi ?>"
                    <?= ($sisa_waktu > 0) ? 'disabled' : '' ?> 
                    class="h-7 px-2 <?= ($sisa_waktu > 0) ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-red-500 text-white hover:bg-red-700' ?> rounded text-[9px] font-bold transition flex items-center gap-1">
                    
                    <i class="fa-solid fa-trash-can"></i>
                    <span class="timer-display" id="timer-<?= $row['id_transaksi'] ?>">
                        <?= ($sisa_waktu > 0) ? $sisa_waktu . "s" : "Hapus" ?>
                    </span>
                </button>
            </form>
            <?php elseif ($row['status'] === 'selesai'): ?>
            <span class="px-2 py-1 bg-green-100 text-green-700 rounded-md font-black text-[9px] flex items-center gap-1">
                <i class="fa-solid fa-check-double"></i> SELESAI
            </span>
        <?php else: ?>
            <button onclick="openResiModal('<?= $row['id_transaksi'] ?>', '<?= $row['no_resi'] ?>')" class="w-7 h-7 bg-blue-100 text-blue-600 rounded hover:bg-blue-600 hover:text-white transition"><i class="fa-solid fa-truck-fast text-[10px]"></i></button>
            <button onclick="openDetailModal('<?= $row['id_transaksi'] ?>', '<?= htmlspecialchars(addslashes($row['judul_buku'])) ?>', '<?= htmlspecialchars(addslashes($row['nama_pembeli'])) ?>', '<?= htmlspecialchars(addslashes($row['alamat_pembeli'])) ?>', '<?= $row['bukti'] ?>')" class="w-7 h-7 bg-slate-100 text-slate-600 rounded hover:bg-slate-600 hover:text-white transition">
                <i class="fa-solid fa-eye text-[10px]"></i>
            </button>
            <button onclick="lacakPaket('<?= $row['link_lacak'] ?>')" class="w-7 h-7 bg-green-100 text-green-600 rounded hover:bg-green-600 hover:text-white transition"><i class="fa-solid fa-location-dot text-[10px]"></i></button>
        <?php endif; ?>
    </div>
</td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div id="modalDetail" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-2xl">
        <div class="bg-[#142C52] p-4 text-white flex justify-between items-center">
            <h3 class="font-bold">Detail Validasi</h3>
            <button onclick="closeDetailModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-6">
            <img id="detBukti" src="" class="w-full h-48 object-contain rounded-lg border bg-gray-50 mb-4">
            <div class="text-[11px] space-y-2 border-b pb-4">
                <p><strong>Produk:</strong> <span id="detProduk"></span></p>
                <p><strong>Pembeli:</strong> <span id="detPembeli"></span></p>
                <p><strong>Alamat:</strong> <span id="detAlamat"></span></p>
            </div>
            <form action="" method="POST" class="grid grid-cols-2 gap-3 mt-4">
                <input type="hidden" name="id_transaksi" id="detId">
                <input type="hidden" name="proses_approval" value="1">
                <button type="submit" name="aksi" value="Tolak" class="py-2 bg-red-100 text-red-600 font-bold rounded-lg hover:bg-red-600 hover:text-white transition">Tolak</button>
                <button type="submit" name="aksi" value="Setuju" class="py-2 bg-green-500 text-white font-bold rounded-lg hover:bg-green-600 transition">Setuju</button>
            </form>
        </div>
    </div>
</div>

<div id="modalResi" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl w-full max-w-sm overflow-hidden shadow-2xl">
        <div class="bg-[#142C52] p-4 text-white flex justify-between items-center">
            <h3 class="font-bold">Input No Resi</h3>
            <button onclick="closeResiModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="" method="POST" class="p-6">
            <input type="hidden" name="id_transaksi" id="resiId">
            <input type="hidden" name="simpan_resi" value="1">
            <input type="text" name="no_resi" id="resiInput" placeholder="Contoh: JNE123456" class="w-full p-2 border rounded-lg mb-4 outline-none text-sm">
            <button type="submit" class="w-full py-2 bg-[#142C52] text-white font-bold rounded-lg">Simpan Resi</button>
        </form>
    </div>
</div>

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
function openResiModal(id, currentResi) {
    document.getElementById('resiId').value = id;
    document.getElementById('resiInput').value = (currentResi && currentResi !== '-') ? currentResi : '';
    document.getElementById('modalResi').classList.replace('hidden', 'flex');
}
function closeResiModal() { document.getElementById('modalResi').classList.replace('flex', 'hidden'); }

function openDetailModal(id, produk, pembeli, alamat, bukti) {
    document.getElementById('detId').value = id;
    document.getElementById('detProduk').innerHTML = produk;
    document.getElementById('detPembeli').innerText = pembeli;
    document.getElementById('detAlamat').innerText = alamat;
    document.getElementById('detBukti').src = '../assets/bukti/' + bukti;
    document.getElementById('modalDetail').classList.replace('hidden', 'flex');
}
function closeDetailModal() { document.getElementById('modalDetail').classList.replace('flex', 'hidden'); }

function lacakPaket(url) {
    if(url && url !== '') { window.open(url, '_blank'); } 
    else { alert('Resi belum tersedia!'); }
}

function startRefundTimers() {
    const timers = document.querySelectorAll('.timer-display');
    
    setInterval(() => {
        const skrg = Math.floor(Date.now() / 1000);
        
        timers.forEach(display => {
            const btn = display.closest('button');
            const startTime = parseInt(btn.getAttribute('data-start'));
            const id = btn.id;
            
            const elapsed = skrg - startTime;
            const remaining = 5 - elapsed;

            if (remaining > 0) {
                display.innerText = remaining + "s";
            } else {
                // Aktifkan tombol jika waktu habis
                if (btn.disabled) {
                    btn.disabled = false;
                    btn.classList.remove('bg-gray-200', 'text-gray-400', 'cursor-not-allowed');
                    btn.classList.add('bg-red-500', 'text-white', 'hover:bg-red-700');
                    display.innerText = "Hapus";
                }
            }
        });
    }, 1000);
}

// Jalankan fungsi saat halaman selesai loading
document.addEventListener('DOMContentLoaded', startRefundTimers);
</script>
</body>
</html>