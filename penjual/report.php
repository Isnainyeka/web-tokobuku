<?php
session_start();
include '../koneksi.php';

// Proteksi halaman: Pastikan penjual sudah login
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'penjual') {
    header("Location: ../login.php");
    exit();
}

$id_penjual = $_SESSION['id'];

// Ambil filter dari URL (default tahun & bulan sekarang)
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$sql_bulan = "";
if ($filter_bulan !== 'all') {
    $sql_bulan = "AND MONTH(t.created_at) = '$filter_bulan'";
}

// Query Data Tabel dengan perhitungan Modal dan Keuntungan
$query_sql = "SELECT 
                t.kode_pesanan, 
                GROUP_CONCAT(p.nama_produk SEPARATOR '<br>') as nama_produk, 
                GROUP_CONCAT(td.qty SEPARATOR '<br>') as qty, 
                t.bukti, 
                t.metode_pembayaran, 
                t.total_harga as total_penjualan, 
                SUM(p.harga_awal * td.qty) as total_modal,
                (t.total_harga - SUM(p.harga_awal * td.qty)) as total_keuntungan,
                t.created_at
              FROM transactions t
              JOIN transaction_details td ON t.id_transaksi = td.id_transaksi
              JOIN products p ON td.id_produk = p.id
              WHERE t.id_penjual = '$id_penjual' 
              AND t.status = 'selesai' 
              $sql_bulan 
              AND YEAR(t.created_at) = '$filter_tahun'
              GROUP BY t.id_transaksi
              ORDER BY t.created_at DESC";
$result = $koneksi->query($query_sql);

if ($filter_bulan === 'all') {
    // Grafik Tahunan (Per Bulan)
    $labels = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    $data_harian = array_fill(1, 12, 0);
    
    $chart_sql = "SELECT MONTH(created_at) as bln, 
                  SUM(total_harga - (SELECT SUM(p2.harga_awal * td2.qty) FROM transaction_details td2 JOIN products p2 ON td2.id_produk = p2.id WHERE td2.id_transaksi = t.id_transaksi)) as untung_periodik
                  FROM transactions t
                  WHERE id_penjual = '$id_penjual' AND status = 'selesai' AND YEAR(created_at) = '$filter_tahun'
                  GROUP BY MONTH(created_at)";
} else {
    // Grafik Bulanan (Per Tanggal - Kode lama kamu)
    $jumlah_hari = cal_days_in_month(CAL_GREGORIAN, $filter_bulan, $filter_tahun);
    $data_harian = array_fill(1, $jumlah_hari, 0);
    $labels = [];
    for ($d = 1; $d <= $jumlah_hari; $d++) { $labels[] = "Tgl $d"; }
    
    $chart_sql = "SELECT DAY(created_at) as tgl, 
                  SUM(total_harga - (SELECT SUM(p2.harga_awal * td2.qty) FROM transaction_details td2 JOIN products p2 ON td2.id_produk = p2.id WHERE td2.id_transaksi = t.id_transaksi)) as untung_periodik
                  FROM transactions t
                  WHERE id_penjual = '$id_penjual' AND status = 'selesai' AND MONTH(created_at) = '$filter_bulan' AND YEAR(created_at) = '$filter_tahun'
                  GROUP BY DAY(created_at)";
}

$chart_res = $koneksi->query($chart_sql);
while ($row = $chart_res->fetch_assoc()) {
    $idx = ($filter_bulan === 'all') ? (int)$row['bln'] : (int)$row['tgl'];
    $data_harian[$idx] = $row['untung_periodik'];
}
$data_final = array_values($data_harian);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Report Penjualan - BookStore</title>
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
    <a href="dashboard_penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-house-chimney text-xs"></i>Dashboard
    </a>
    <a href="penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-store text-xs"></i>Seller
    </a>
    <a href="report.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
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

    <main class="flex-1 overflow-y-auto p-8">
    <div class="flex justify-between items-start mb-6 border-b-2 border-[#142C52] pb-6">
        <div>
            <h1 class="text-2xl font-bold">Laporan Penjualan</h1>
            <p class="text-sm text-slate-500 font-medium">Book Store - Periode: <?= ($filter_bulan === 'all') ? 'Semua Bulan' : date('F', mktime(0,0,0,(int)$filter_bulan,1)) ?> <?= $filter_tahun ?></p>
        </div>
        
        <form class="flex gap-4 items-center bg-white p-3 rounded-2xl shadow-sm border no-print">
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
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-xs hover:bg-blue-700 transition">Filter</button>
            <button type="button" onclick="window.print()" class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-xs hover:bg-emerald-700 transition">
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
                        <th class="px-6 py-4">Merek (Produk)</th>
                        <th class="px-6 py-4 text-center">QTY</th>
                        <th class="px-6 py-4 no-print text-center">Bukti</th>
                        <th class="px-6 py-4">Metode</th>
                        <th class="px-6 py-4 text-right">Total Modal</th>
                        <th class="px-6 py-4 text-right">Total Jual</th>
                        <th class="px-6 py-4 text-right text-green-600">Keuntungan</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php 
                    $grand_total_laba = 0;
                    if($result && $result->num_rows > 0): 
                        while($row = $result->fetch_assoc()): 
                        $grand_total_laba += $row['total_keuntungan'];
                    ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-6 py-4 font-mono font-bold text-blue-600">#<?= $row['kode_pesanan'] ?></td>
                            <td class="px-6 py-4 font-semibold leading-relaxed"><?= $row['nama_produk'] ?></td>
                            <td class="px-6 py-4 text-center font-bold text-orange-600"><?= $row['qty'] ?></td>
                            <td class="px-6 py-4 no-print text-center">
                                <img src="../assets/bukti/<?= $row['bukti'] ?>" class="w-8 h-8 rounded-lg object-cover border mx-auto shadow-sm">
                            </td>
                            <td class="px-6 py-4">
                                <span class="bg-slate-100 text-slate-600 px-2 py-1 rounded text-[9px] font-black uppercase tracking-tighter">
                                    <?= $row['metode_pembayaran'] ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right text-slate-500">Rp <?= number_format($row['total_modal'], 0, ',', '.') ?></td>
                            <td class="px-6 py-4 text-right font-bold">Rp <?= number_format($row['total_penjualan'], 0, ',', '.') ?></td>
                            <td class="px-6 py-4 text-right font-black text-green-600 bg-green-50/30">Rp <?= number_format($row['total_keuntungan'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <tr class="bg-[#142C52] text-white font-bold">
                            <td colspan="5" class="px-6 py-5 text-right uppercase text-[9px] tracking-widest">Grand Total Keuntungan Bersih:</td>
                            <td colspan="3" class="px-6 py-5 text-right text-emerald-400 text-base italic">
                                Rp <?= number_format($grand_total_laba, 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="8" class="p-20 text-center text-slate-400 font-medium">Belum ada data penjualan pada periode ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="hidden print:block mt-20">
        <div class="flex justify-end">
            <div class="text-center w-64 border-t border-slate-300 pt-4">
                <p class="text-[10px] text-slate-500 italic">Dicetak secara otomatis pada:</p>
                <p class="text-xs font-bold"><?= date('d/m/Y') ?></p>
            </div>
        </div>
    </div>
</main>

<script>
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line', 
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Keuntungan Harian',
                data: <?= json_encode($data_final) ?>,
                borderColor: '#10b981', // Hijau emerald
                backgroundColor: 'rgba(16, 185, 129, 0.1)', // Transparan di bawah garis
                borderWidth: 3,
                fill: true,
                tension: 0.3, // Membuat garis agak melengkung halus
                pointRadius: 3,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: (c) => ' Untung: Rp ' + c.raw.toLocaleString('id-ID')
                    }
                }
            },
            scales: { 
                y: { 
                    beginAtZero: true,
                    ticks: { 
                        callback: (v) => 'Rp ' + v.toLocaleString('id-ID'),
                        font: { size: 9 }
                    }
                },
                x: {
                    ticks: { 
                        font: { size: 9 },
                        autoSkip: true,
                        maxRotation: 0
                    }
                }
            }
        }
    });
</script>
</body>
</html>