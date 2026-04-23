<?php
session_start();
include '../koneksi.php';

$message = "";
$messageType = "";

// --- LOGIKA EDIT PEMBELI ---
if (isset($_POST['update_pembeli'])) {
    $id = $_POST['id'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $nik = $_POST['nik'];
    $telepon = $_POST['telepon'];
    $alamat = $_POST['alamat'];

    // Pengecekan duplikat kecuali milik sendiri
    $cek = $koneksi->query("SELECT * FROM user WHERE (email = '$email' OR nik = '$nik' OR telepon = '$telepon') AND id != '$id'");
    
    if ($cek->num_rows > 0) {
        $existing = $cek->fetch_assoc();
        if ($existing['email'] == $email) $message = "Email sudah digunakan!";
        elseif ($existing['nik'] == $nik) $message = "NIK sudah terdaftar!";
        elseif ($existing['telepon'] == $telepon) $message = "Nomor Telepon sudah ada!";
        $messageType = "error";
    } else {
        $sql = "UPDATE user SET username='$username', email='$email', password='$password', nik='$nik', telepon='$telepon', alamat='$alamat' WHERE id='$id'";
        if ($koneksi->query($sql)) {
            $message = "Data pembeli berhasil diperbarui!";
            $messageType = "success";
        }
    }
}

// --- LOGIKA HAPUS ---
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    $koneksi->query("DELETE FROM user WHERE id = $id_hapus AND role = 'pembeli'");
    header("Location: pembeli.php");
    exit();
}

// Query Tampil Data
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? '';
$query = "SELECT * FROM user WHERE role = 'pembeli'";
if (!empty($search)) $query .= " AND (username LIKE '%$search%' OR email LIKE '%$search%')";
if (!empty($filter)) $query .= " AND status = '$filter'";
$result = $koneksi->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Pembeli - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .blur-data { filter: blur(4px); transition: 0.3s; cursor: pointer; }
        .blur-data:hover { filter: blur(0); }
    </style>
</head>
<body class="h-screen flex bg-[#F8FAFC] text-[#142C52] overflow-hidden">

    <?php if ($message): ?>
        <script>alert("<?= $message ?>");</script>
    <?php endif; ?>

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
      <a href="pembeli.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
        <i class="fa-solid fa-users text-xs"></i>Customer</a>
      <a href="kategori.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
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

    <main class="flex-1 flex flex-col max-h-screen overflow-hidden">
        
    <header class="bg-white/40 backdrop-blur-md p-4 flex items-center justify-between px-8 sticky top-0 z-40">
    <form action="" method="GET" class="flex items-center gap-4 flex-1 max-w-2xl">
        <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-black text-xs"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama atau email..." 
                       class="w-full bg-blue-50/80 pl-10 pr-4 py-2 rounded-xl text-xs text-black outline-none focus:ring-2 focus:ring-blue-200 transition">
            </div>

        <select name="filter" onchange="this.form.submit()" class="bg-blue-50/80 px-4 py-2 rounded-xl text-xs text-[#142C52] font-bold outline-none border-none focus:ring-2 focus:ring-blue-200 cursor-pointer">
            <option value="">Semua Status</option>
            <option value="Aktif" <?= $filter == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="Tidak Aktif" <?= $filter == 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
        </select>
    </form>
    </header>

        <div class="flex-1 p-8 overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-black italic">Data Customer (Pembeli)</h2>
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
                            <h3 class="font-black text-sm truncate uppercase"><?= htmlspecialchars($row['username']) ?></h3>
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
    <div class="pt-2 border-t border-slate-100">
        <span class="text-[9px] text-slate-400 font-black uppercase block mb-1">Alamat</span>
        <p class="text-[10px] leading-relaxed text-slate-600 italic line-clamp-2">
            <i class="fa-solid fa-location-dot mr-1"></i>
            <?= htmlspecialchars($row['alamat']) ?: 'Belum diisi' ?>
        </p>
    </div>
</div>
                </div>

                <div class="flex gap-2 mt-6">
                    <?php if ($row['status'] == 'Aktif') : ?>
    <div class="flex-1 py-2.5 bg-slate-100 text-slate-400 text-[9px] font-black rounded-xl text-center cursor-not-allowed uppercase">Edit</div>
<?php else : ?>
    <button onclick='openModalEdit(<?= json_encode($row) ?>)' class="flex-1 py-2.5 bg-green-50 text-green-600 text-[9px] font-black rounded-xl hover:bg-green-100 transition uppercase">Edit</button>
<?php endif; ?>
                    <button onclick='openModalDetail(<?= json_encode($row) ?>)' class="flex-1 py-2.5 bg-blue-50 text-blue-600 text-[9px] font-black rounded-xl hover:bg-blue-100 transition uppercase">Detail</button>
                    
                    <?php if ($row['status'] == 'Aktif') : ?>
                        <div class="flex-1 py-2.5 bg-slate-100 text-slate-400 text-[9px] font-black rounded-xl text-center cursor-not-allowed uppercase">Hapus</div>
                    <?php else : ?>
                        <a href="?hapus=<?= $row['id'] ?>" onclick="return confirm('Hapus penjual ini?')" 
                           class="flex-1 py-2.5 bg-red-50 text-red-600 text-[9px] font-black rounded-xl text-center hover:bg-red-100 transition uppercase">Hapus</a>
                    <?php endif; ?>
                </div>
            </div> <?php endwhile; ?>
        </div>
        </div>
    </main>

    <div id="modalEdit" class="fixed inset-0 z-50 flex items-center justify-center bg-[#142C52]/60 backdrop-blur-sm hidden">
        <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden">
            <div class="bg-[#142C52] p-6 text-white flex justify-between items-center">
                <h2 class="text-xl font-black italic">Edit Customer Profile</h2>
                <button onclick="closeAllModals()"><i class="fa-solid fa-xmark text-2xl"></i></button>
            </div>
            <form action="" method="POST" class="p-8 space-y-4">
                <input type="hidden" name="id" id="editId">
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="text-[9px] font-black uppercase text-gray-400">Full Name</label>
                        <input type="text" name="username" id="editUsername" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none">
                    </div>
                    <div>
                        <label class="text-[9px] font-black uppercase text-gray-400">Email</label>
                        <input type="email" name="email" id="editEmail" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none">
                    </div>
                    <div>
    <label class="text-[9px] font-black uppercase text-gray-400">Password</label>
    <input type="text" name="password" id="editPassword" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-blue-100">
</div>
                    <div>
                        <label class="text-[9px] font-black uppercase text-gray-400">NIK</label>
                        <input type="text" name="nik" id="editNik" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none">
                    </div>
                    <div>
                        <label class="text-[9px] font-black uppercase text-gray-400">Phone</label>
                        <input type="text" name="telepon" id="editTelepon" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none">
                    </div>
                    <div class="col-span-2">
                        <label class="text-[9px] font-black uppercase text-gray-400">Address</label>
                        <textarea name="alamat" id="editAlamat" rows="2" class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none"></textarea>
                    </div>
                </div>
                <button type="submit" name="update_pembeli" class="w-full py-3 rounded-xl bg-[#142C52] text-white font-black text-[10px] uppercase shadow-lg">Update Customer</button>
            </form>
        </div>
    </div>

    <div id="modalDetail" class="fixed inset-0 z-50 flex items-center justify-center bg-[#142C52]/60 backdrop-blur-sm hidden">
        <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden">
            <div class="bg-[#142C52] p-6 text-white flex justify-between items-center">
                <h2 class="text-xl font-black italic">Customer Detail</h2>
                <button onclick="closeAllModals()"><i class="fa-solid fa-xmark text-2xl"></i></button>
            </div>
            <div class="p-8 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <p class="text-[9px] font-black uppercase text-gray-400">Username</p>
                        <p id="detUsername" class="text-sm font-bold text-[#142C52] bg-gray-50 p-2 rounded-lg"></p>
                    </div>
                    <div>
                        <p class="text-[9px] font-black uppercase text-gray-400">Email</p>
                        <p id="detEmail" class="text-sm font-bold text-[#142C52]"></p>
                    </div>
                    <div>
                        <p class="text-[9px] font-black uppercase text-gray-400">Password</p>
                        <p id="detPassword" class="text-sm font-bold text-red-600 bg-red-50 px-2 py-1 rounded italic"></p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-[9px] font-black uppercase text-gray-400">NIK</p>
                        <p id="detNik" class="text-sm font-bold text-[#142C52]"></p>
                    </div>
                    <div class="col-span-2 border-t pt-2">
                        <p class="text-[9px] font-black uppercase text-gray-400">Address</p>
                        <p id="detAlamat" class="text-[11px] text-[#142C52] italic"></p>
                    </div>
                </div>
                <button onclick="closeAllModals()" class="w-full py-3 rounded-xl bg-gray-100 text-gray-600 font-black text-[10px] uppercase">Close</button>
            </div>
        </div>
    </div>

    <script>
        const modalEdit = document.getElementById('modalEdit');
        const modalDetail = document.getElementById('modalDetail');

        function openModalEdit(data) {
            document.getElementById('editId').value = data.id;
            document.getElementById('editUsername').value = data.username;
            document.getElementById('editEmail').value = data.email;
            document.getElementById('editPassword').value = data.password;
            document.getElementById('editNik').value = data.nik;
            document.getElementById('editTelepon').value = data.telepon;
            document.getElementById('editAlamat').value = data.alamat;
            modalEdit.classList.remove('hidden');
        }

        function openModalDetail(data) {
            document.getElementById('detUsername').innerText = data.username;
            document.getElementById('detEmail').innerText = data.email;
            document.getElementById('detPassword').innerText = data.password;
            document.getElementById('detNik').innerText = data.nik;
            document.getElementById('detAlamat').innerText = data.alamat || 'Alamat belum diisi.';
            modalDetail.classList.remove('hidden');
        }

        function closeAllModals() {
            modalEdit.classList.add('hidden');
            modalDetail.classList.add('hidden');
        }

        window.onclick = function(event) {
            if (event.target == modalEdit || event.target == modalDetail) {
                closeAllModals();
            }
        }
    </script>
</body>
</html>