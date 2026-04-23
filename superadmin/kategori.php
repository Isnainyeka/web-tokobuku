<?php
session_start();
include '../koneksi.php';

// PROSES CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $kategori = isset($_POST['kategori']) ? $koneksi->real_escape_string($_POST['kategori']) : '';

    if ($action === 'tambah') {
        $cek = $koneksi->query("SELECT * FROM category WHERE kategori = '$kategori'");
        if ($cek->num_rows > 0) {
            header("Location: kategori.php?error=duplikat");
            exit();
        }
        $koneksi->query("INSERT INTO category (kategori) VALUES ('$kategori')");
        header("Location: kategori.php?success=1");
        exit();
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        $cek = $koneksi->query("SELECT * FROM category WHERE kategori = '$kategori' AND id != $id");
        if ($cek->num_rows > 0) {
            header("Location: kategori.php?error=duplikat");
            exit();
        }
        $koneksi->query("UPDATE category SET kategori = '$kategori' WHERE id = $id");
        header("Location: kategori.php?success=1");
        exit();
    } elseif (isset($_POST['hapus_id'])) {
        $hapus_id = (int)$_POST['hapus_id'];
        $cekProduk = $koneksi->query("SELECT * FROM products WHERE fid_kategori = $hapus_id");
        if ($cekProduk->num_rows > 0) {
            header("Location: kategori.php?error=terpakai");
            exit();
        }
        $koneksi->query("DELETE FROM category WHERE id = $hapus_id");
        header("Location: kategori.php?success=1");
        exit();
    }
}

// Ambil data filter & search
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? '';
$sql = "SELECT category.*, COUNT(products.id) as total_produk FROM category LEFT JOIN products ON category.id = products.fid_kategori WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND category.kategori LIKE '%$search%'";
}
$sql .= " GROUP BY category.id";
if ($filter == 'az') {
    $sql .= " ORDER BY category.kategori ASC";
} elseif ($filter == 'za') {
    $sql .= " ORDER BY category.kategori DESC";
} elseif ($filter == 'terbanyak') {
    $sql .= " ORDER BY total_produk DESC";
} else {
    $sql .= " ORDER BY category.id ASC";
}
$result = $koneksi->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Category - Bookstore</title>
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
      <a href="dashboard_super.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-user-shield text-xs"></i>Dashboard</a>
      <a href="penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-user-shield text-xs"></i>Seller</a>
      <a href="pembeli.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-users text-xs"></i>Customer</a>
      <a href="kategori.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
        <i class="fa-solid fa-layer-group text-xs"></i>Category</a>
      <a href="../help.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
        <i class="fa-solid fa-circle-question text-xs"></i>Help</a>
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
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari kategori..." 
                           class="w-full bg-blue-50/80 pl-10 pr-4 py-2 rounded-xl text-xs text-[#142C52] outline-none focus:ring-2 focus:ring-blue-200 transition">
                </div>
                <select name="filter" onchange="this.form.submit()" class="bg-blue-50/80 px-4 py-2 rounded-xl text-xs text-[#142C52] font-bold outline-none border-none focus:ring-2 focus:ring-blue-200 cursor-pointer">
                    <option value="">Urutkan: Default</option>
                    <option value="az" <?= $filter == 'az' ? 'selected' : '' ?>>Nama (A-Z)</option>
                    <option value="za" <?= $filter == 'za' ? 'selected' : '' ?>>Nama (Z-A)</option>
                    <option value="terbanyak" <?= $filter == 'terbanyak' ? 'selected' : '' ?>>Buku Terbanyak</option>
                </select>
            </form>
        </header>

        <div class="flex-1 p-8 overflow-y-auto">
            <?php if(isset($_GET['error'])): ?>
                <div class="mb-6 p-4 bg-red-50 text-red-700 rounded-2xl text-xs font-bold border border-red-100 uppercase">
                    <i class="fa-solid fa-circle-exclamation mr-2"></i>
                    <?= $_GET['error'] == 'duplikat' ? 'Nama Kategori Sudah Ada!' : 'Kategori Masih Terpakai di Produk!' ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_GET['success'])): ?>
                <div class="mb-6 p-4 bg-green-50 text-green-700 rounded-2xl text-xs font-bold border border-green-100 uppercase">
                    <i class="fa-solid fa-check-circle mr-2"></i> Berhasil memperbarui data!
                </div>
            <?php endif; ?>

            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-black italic">Data Kategori</h2>
            </div>

            <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50 border-b border-slate-100">
                            <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase">ID</th>
                            <th class="px-6 py-5 text-[10px] font-black text-slate-400 uppercase">Category Name</th>
                            <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="hover:bg-blue-50/30 transition-colors">
                            <td class="px-8 py-5 text-xs font-bold text-slate-400"><?= $row['id'] ?></td>
                            <td class="px-6 py-5">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fa-solid fa-tag text-[10px]"></i>
            </div>
            <span class="font-bold text-sm"><?= htmlspecialchars($row['kategori']) ?></span>
        </div>
        
        <div class="flex items-center gap-1.5 bg-slate-100 px-3 py-1 rounded-full">
            <i class="fa-solid fa-book text-[9px] text-slate-400"></i>
            <span class="text-[10px] font-black text-slate-500">
                <?= $row['total_produk'] ?> <span class="text-[8px] font-normal lowercase">Products</span>
            </span>
        </div>
    </div>
</td>
                            <td class="px-8 py-5">
                                <div class="flex justify-end gap-2">
                                    <button onclick='openEditKategori(<?= json_encode($row) ?>)' 
                                            class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-all">
                                        <i class="fa-solid fa-pen text-[10px]"></i>
                                    </button>
                                    <form method="POST" class="inline" onsubmit="return confirm('Yakin hapus?')">
                                        <input type="hidden" name="hapus_id" value="<?= $row['id'] ?>">
                                        <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-all">
                                            <i class="fa-solid fa-trash text-[10px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <button onclick="openKategoriModal()" class="fixed bottom-8 right-8 w-14 h-14 bg-[#142C52] text-white rounded-full flex items-center justify-center shadow-2xl hover:scale-110 transition-all z-50">
            <i class="fa-solid fa-plus text-lg"></i>
        </button>
    </main>

    <div id="modalKategori" class="fixed inset-0 bg-[#142C52]/60 backdrop-blur-sm hidden items-center justify-center z-[100] p-4">
        <div class="bg-white rounded-[2.5rem] w-full max-w-md overflow-hidden shadow-2xl">
            <div class="bg-[#142C52] p-6 text-white flex justify-between items-center">
                <h3 id="modalTitle" class="font-black italic uppercase text-sm tracking-widest">Category Form</h3>
                <button onclick="closeKategoriModal()"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" class="p-8 space-y-6">
                <input type="hidden" name="id" id="katId">
                <input type="hidden" name="action" id="katAction" value="tambah">
                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-2">Category Name</label>
                    <input type="text" name="kategori" id="katNama" required class="w-full bg-blue-50 p-4 rounded-2xl text-sm font-bold outline-none border border-transparent focus:border-blue-200 transition-all">
                </div>
                <button type="submit" class="w-full py-4 bg-[#142C52] text-white font-black text-[10px] uppercase rounded-2xl shadow-lg hover:bg-[#0a1b33] transition-all">
                    <span id="btnText">Save Category</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        function openKategoriModal() {
            document.getElementById('modalTitle').innerText = 'Add New Category';
            document.getElementById('katAction').value = 'tambah';
            document.getElementById('katId').value = '';
            document.getElementById('katNama').value = '';
            document.getElementById('modalKategori').classList.replace('hidden', 'flex');
        }
        function openEditKategori(data) {
            document.getElementById('modalTitle').innerText = 'Edit Category';
            document.getElementById('katAction').value = 'edit';
            document.getElementById('katId').value = data.id;
            document.getElementById('katNama').value = data.kategori;
            document.getElementById('modalKategori').classList.replace('hidden', 'flex');
        }
        function closeKategoriModal() {
            document.getElementById('modalKategori').classList.replace('flex', 'hidden');
        }
    </script>
</body>
</html>