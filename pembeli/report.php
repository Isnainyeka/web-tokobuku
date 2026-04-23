<?php
session_start();
include '../koneksi.php';

// Proteksi halaman: Pastikan penjual sudah login
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pembeli') {
    header("Location: ../login.php");
    exit();
}

$id_pembeli = $_SESSION['id'];

// Ambil filter dari URL (default tahun & bulan sekarang)
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// --- TAMBAHAN LOGIKA UNTUK FILTER SEMUA BULAN ---
$sql_bulan = "";
if ($filter_bulan !== 'all') {
    $sql_bulan = "AND MONTH(t.created_at) = '$filter_bulan'";
}

// Query Data Tabel (Join transactions, transaction_details, dan products)
$query_sql = "SELECT 
                t.kode_pesanan, 
                GROUP_CONCAT(p.nama_produk SEPARATOR '<br>') as nama_produk, 
                GROUP_CONCAT(td.qty SEPARATOR '<br>') as qty, 
                t.bukti, 
                t.metode_pembayaran, 
                t.total_harga, 
                t.created_at
              FROM transactions t
              JOIN transaction_details td ON t.id_transaksi = td.id_transaksi
              JOIN products p ON td.id_produk = p.id
              WHERE t.id_pembeli = '$id_pembeli' 
              AND t.status = 'selesai' 
              $sql_bulan 
              AND YEAR(t.created_at) = '$filter_tahun'
              GROUP BY t.id_transaksi
              ORDER BY t.created_at DESC";
$result = $koneksi->query($query_sql);

// Inisialisasi variabel agar tidak undefined
$labels = [];
$data_sales = [];

if ($filter_bulan === 'all') {
    // Grafik Tahunan: Menampilkan per Bulan (Jan-Des)
    $labels = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
    $data_temp = array_fill(1, 12, 0);

    $chart_sql = "SELECT MONTH(created_at) as bln, SUM(total_harga) as total 
                  FROM transactions 
                  WHERE id_pembeli = '$id_pembeli' 
                  AND status = 'selesai' 
                  AND YEAR(created_at) = '$filter_tahun'
                  GROUP BY MONTH(created_at)";
    
    $chart_res = $koneksi->query($chart_sql);
    while ($row = $chart_res->fetch_assoc()) {
        $data_temp[(int)$row['bln']] = (int)$row['total'];
    }
    $data_sales = array_values($data_temp);

} else {
    // Grafik Bulanan (Per Tanggal - Kode lama kamu)
    $jumlah_hari = cal_days_in_month(CAL_GREGORIAN, $filter_bulan, $filter_tahun);
    $data_temp = array_fill(1, $jumlah_hari, 0);
    
    for ($d = 1; $d <= $jumlah_hari; $d++) { 
        $labels[] = "Tgl $d"; 
    }

    $chart_sql = "SELECT DAY(created_at) as tgl, SUM(total_harga) as total 
                  FROM transactions 
                  WHERE id_pembeli = '$id_pembeli' 
                  AND status = 'selesai' 
                  AND MONTH(created_at) = '$filter_bulan' 
                  AND YEAR(created_at) = '$filter_tahun'
                  GROUP BY DAY(created_at)";
    
    $chart_res = $koneksi->query($chart_sql);
    while ($row = $chart_res->fetch_assoc()) {
        $data_temp[(int)$row['tgl']] = (int)$row['total'];
    }
    $data_sales = array_values($data_temp);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pembelian - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
       <style>
        /* CSS KHUSUS PRINT */
        @media print {
            aside, form, button, .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                height: auto !important;
                overflow: visible !important;
            }
            main {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .bg-white {
                box-shadow: none !important;
                border: none !important;
            }
            table {
                border: 1px solid #ddd !important;
                font-size: 10pt !important;
            }
            th, td {
                border: 1px solid #ddd !important;
                padding: 8px !important;
            }
        }
    </style>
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
    <a href="status.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-truck-fast text-xs"></i>Status
    </a>
    <a href="chat.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-comments text-xs"></i>Chat
    </a>
    <a href="report.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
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

    <main class="flex-1 overflow-y-auto p-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-2xl font-bold">Laporan Penjualan</h1>
            
            <form class="flex gap-4 items-center bg-white p-3 rounded-2xl shadow-sm border">
                <select name="bulan" class="outline-none text-sm font-semibold">
        <option value="all" <?= ($filter_bulan == 'all') ? 'selected' : '' ?>>Semua Bulan (Tahunan)</option>
        <?php 
        for($m=1; $m<=12; $m++) {
            $monthName = date('F', mktime(0,0,0,$m,1));
            $selected = ($filter_bulan == $m) ? 'selected' : '';
            echo "<option value='$m' $selected>$monthName</option>";
        }
        ?>
    </select>
                <select name="tahun" class="outline-none text-sm font-semibold">
                    <?php 
                    for($y=2024; $y<=2026; $y++) {
                        $selected = ($filter_tahun == $y) ? 'selected' : '';
                        echo "<option value='$y' $selected>$y</option>";
                    }
                    ?>
                </select>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-xs hover:bg-blue-700">Filter</button>
                <button type="button" onclick="window.print()" class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-xs hover:bg-emerald-700">
                    <i class="fa-solid fa-print mr-2"></i>Cetak PDF
                </button>
            </form>
        </div>
        
        <div class="bg-white p-6 rounded-[2.5rem] shadow-sm border mb-8">
        <div class="flex items-center justify-between mb-6">
            <h3 class="font-bold text-slate-500 uppercase text-[10px] tracking-widest flex items-center gap-2">
                <i class="fa-solid fa-chart-line text-emerald-500"></i> Statistik Keuntungan Bersih <?= ($filter_bulan === 'all') ? 'Bulanan' : 'Harian' ?>
            </h3>
        </div>
        <div class="relative w-full h-64"> 
        <canvas id="salesChart"></canvas>
    </div>
    </div>

    <div class="bg-white rounded-[2.5rem] shadow-sm border overflow-hidden mb-8">
        <div class="p-5 border-b bg-slate-50/50">
            <h3 class="font-bold text-slate-500 uppercase text-[10px] tracking-widest">Detail Transaksi Terverifikasi</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-[11px]">
                <thead class="bg-slate-50 border-b text-[10px] uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-6 py-4">Kode Pesanan</th>
                        <th class="px-6 py-4">Produk</th>
                        <th class="px-6 py-4">QTY</th>
                        <th class="px-6 py-4">Bukti</th>
                        <th class="px-6 py-4">Metode</th>
                        <th class="px-6 py-4 text-right">Total Harga</th>
                    </tr>
                </thead>
<tbody class="divide-y">
    <?php if($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
        <tr class="hover:bg-slate-50 transition">
            <td class="px-6 py-4 font-mono font-bold text-blue-600">#<?= $row['kode_pesanan'] ?></td>
            
            <td class="px-6 py-4 font-semibold leading-relaxed">
                <?= $row['nama_produk'] ?>
            </td>
            
            <td class="px-6 py-4 text-orange-600 font-bold leading-relaxed">
                <?= $row['qty'] ?>
            </td>

            <td class="px-6 py-4">
                <img src="../assets/bukti/<?= $row['bukti'] ?>" class="w-8 h-8 rounded object-cover border">
            </td>
            <td class="px-6 py-4"><span class="bg-slate-100 px-2 py-1 rounded text-[10px] font-bold"><?= strtoupper($row['metode_pembayaran']) ?></span></td>
            <td class="px-6 py-4 text-right font-bold">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
        </tr>
        <?php endwhile; ?>
    <?php endif; ?>
</tbody>
            </table>
        </div>

                <div class="hidden print:block mt-20">
            <div class="flex justify-end">
                <div class="text-center w-64">
                    <p class="text-xs mb-20">Dicetak pada: <?= date('d/m/Y') ?></p>
                </div>
            </div>
        </div>
    </main>

<script>
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    // Membuat gradien warna untuk area di bawah garis
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(16, 185, 129, 0.4)'); // Hijau emerald transparan
    gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');   // Bening di bawah

    new Chart(ctx, {
        type: 'line', 
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Total Belanja',
                data: <?= json_encode($data_sales) ?>,
                borderColor: '#10b981', // Emerald 500
                backgroundColor: gradient,
                borderWidth: 3,
                fill: true,
                tension: 0.4, // Membuat garis melengkung smooth
                pointRadius: 4,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#10b981',
                pointHoverRadius: 7,
                pointHoverBackgroundColor: '#10b981',
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: { 
                legend: { display: false }, // Sembunyikan label atas agar bersih
                tooltip: {
                    backgroundColor: '#142C52',
                    titleFont: { size: 13, weight: 'bold' },
                    bodyFont: { size: 12 },
                    padding: 12,
                    cornerRadius: 10,
                    displayColors: false,
                    callbacks: {
                        label: (context) => ' Rp ' + context.raw.toLocaleString('id-ID')
                    }
                }
            },
            scales: { 
                y: { 
                    beginAtZero: true,
                    grid: {
                        drawBorder: false,
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: { 
                        callback: (value) => 'Rp ' + value.toLocaleString('id-ID'),
                        font: { size: 10, weight: '500' },
                        color: '#64748b'
                    }
                },
                x: {
                    grid: { display: false }, // Sembunyikan garis grid vertikal
                    ticks: { 
                        font: { size: 10, weight: '500' },
                        color: '#64748b'
                    }
                }
            }
        }
    });
</script>
</body>
</html>