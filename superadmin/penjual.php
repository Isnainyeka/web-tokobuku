<?php
session_start();
include '../koneksi.php';

$message = "";
$messageType = "";

// --- LOGIKA TAMBAH PENJUAL ---
if (isset($_POST['tambah_penjual'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $nik = $_POST['nik'];
    $telepon = $_POST['telepon'];
    $alamat = $_POST['alamat'];
    $norek = $_POST['norek'];
    $status = 'Tidak Aktif';
    $role = 'penjual';

    // Perbaikan: Cek dulu apakah ada file yang diupload agar tidak error
    $qris = ""; 
    if (isset($_FILES['qris']) && !empty($_FILES['qris']['name'])) {
        $qris = $_FILES['qris']['name'];
        $tmp = $_FILES['qris']['tmp_name'];
        move_uploaded_file($tmp, "../assets/qris/" . $qris);
    }

    // Pengecekan Duplikat
    $cek = $koneksi->query("SELECT * FROM user WHERE email = '$email' OR nik = '$nik' OR telepon = '$telepon'");
    
    if ($cek->num_rows > 0) {
        $message = "Email, NIK, atau Nomor Telepon sudah digunakan!";
        $messageType = "error";
    } else {
        // Tambahkan kolom qris ke dalam query INSERT
        $sql = "INSERT INTO user (email, username, password, nik, status, telepon, role, alamat, norek, qris) 
                VALUES ('$email', '$username', '$password', '$nik', '$status', '$telepon', '$role', '$alamat', '$norek', '$qris')";
        if ($koneksi->query($sql)) {
            $message = "Penjual berhasil ditambahkan!";
            $messageType = "success";
        }
    }
}

// --- LOGIKA EDIT PENJUAL ---
if (isset($_POST['edit_penjual'])) {
    $id = $_POST['id'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $nik = $_POST['nik'];
    $telepon = $_POST['telepon'];
    $alamat = $_POST['alamat'];
    $norek = $_POST['norek'];

    // Perbaikan: Ambil file hanya jika tombol ditekan dan file ada
    if (isset($_FILES['qris']) && !empty($_FILES['qris']['name'])) {
        $qris_baru = $_FILES['qris']['name'];
        $tmp = $_FILES['qris']['tmp_name'];
        move_uploaded_file($tmp, "../assets/qris/" . $qris_baru);
        $koneksi->query("UPDATE user SET qris='$qris_baru' WHERE id='$id'");
    }

    // Pengecekan duplikat kecuali milik sendiri
    $cek = $koneksi->query("SELECT * FROM user WHERE (email = '$email' OR nik = '$nik' OR telepon = '$telepon') AND id != '$id'");
    
    if ($cek->num_rows > 0) {
        $existing = $cek->fetch_assoc();
        if ($existing['email'] == $email) $message = "Email sudah digunakan!";
        elseif ($existing['nik'] == $nik) $message = "NIK sudah terdaftar!";
        elseif ($existing['telepon'] == $telepon) $message = "Nomor Telepon sudah ada!";
        $messageType = "error";
    } else {
        $sql = "UPDATE user SET username='$username', email='$email', nik='$nik', telepon='$telepon', alamat='$alamat', norek='$norek' WHERE id='$id'";
        if ($koneksi->query($sql)) {
            $message = "Data berhasil diperbarui!";
            $messageType = "success";
        }
    }
}

// Logika Hapus Tetap Sama
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    $koneksi->query("DELETE FROM user WHERE id = $id_hapus AND role = 'penjual'");
    header("Location: penjual.php");
    exit();
}

// Query Tampil Data
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? '';
$query = "SELECT * FROM user WHERE role = 'penjual'";
if (!empty($search)) $query .= " AND (username LIKE '%$search%' OR email LIKE '%$search%')";
if (!empty($filter)) $query .= " AND status = '$filter'";
$result = $koneksi->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Penjual - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .blur-data { filter: blur(4px); transition: 0.3s; cursor: pointer; }
        .blur-data:hover { filter: blur(0); }
    </style>
</head>
<body class="h-screen flex bg-[#F8FAFC] text-[#142C52] overflow-hidden" x-data="{ openAdd: false, openEdit: false, editData: {} }">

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
      <a href="penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
        <i class="fa-solid fa-user-shield text-xs"></i>Seller</a>
      <a href="pembeli.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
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

            <select name="filter" onchange="this.form.submit()" class="bg-blue-50/80 px-4 py-2 rounded-xl text-xs text-[#142C52] font-bold outline-none border-none cursor-pointer">
                <option value="">Semua Status</option>
                <option value="Aktif" <?= $filter == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="Tidak Aktif" <?= $filter == 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
            </select>
        </form>
    </header>

    <div class="flex-1 p-8 overflow-y-auto">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h2 class="text-xl font-black italic">Data Seller (Penjual)</h2>
            </div>
            <button onclick="openModalTambah()" class="bg-[#142C52] text-white px-6 py-3 rounded-2xl text-[10px] font-black uppercase shadow-lg hover:scale-105 transition">+ Add Seller Account</button>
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
    <div class="flex justify-between items-center">
        <span class="text-[9px] text-slate-400 font-black uppercase">No. Rek</span>
        <span class="text-[10px] font-bold blur-data"><?= htmlspecialchars($row['norek']) ?: '-' ?></span>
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

<div id="modalPenjual" class="fixed inset-0 z-50 flex items-center justify-center bg-[#142C52]/60 backdrop-blur-sm hidden">
        <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden">
            <div class="bg-[#142C52] p-6 text-white flex justify-between items-center">
                <h2 id="modalTitle" class="text-xl font-black italic">Form Seller</h2>
                <button onclick="closeModal()"><i class="fa-solid fa-xmark text-2xl"></i></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data" class="p-8 space-y-4">
                <input type="hidden" name="id" id="formId">
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="text-[9px] font-black uppercase text-gray-400">Full Name</label>
                        <input type="text" name="username" id="formUsername" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none">
                    </div>
                    <div>
                        <label class="text-[9px] font-black uppercase text-gray-400">Email</label>
                        <input type="email" name="email" id="formEmail" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none">
                    </div>
                    <div>
                        <label class="text-[9px] font-black uppercase text-gray-400">Password</label>
                        <input type="text" name="password" id="formPassword" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-blue-100">
                    </div>
                    <div>
                        <label class="text-[9px] font-black uppercase text-gray-400">NIK</label>
                        <input type="text" name="nik" id="formNik" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none">
                    </div>
                    <div>
                        <label class="text-[9px] font-black uppercase text-gray-400">Phone</label>
                        <input type="text" name="telepon" id="formTelepon" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none">
                    </div>
                    <div class="col-span-2">
                        <label class="text-[9px] font-black uppercase text-gray-400">Bank Account</label>
                        <input type="text" name="norek" id="formNorek" class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none">
                    </div>
                    <div class="col-span-2">
            <label class="text-[9px] font-black uppercase text-gray-400">Upload QRIS Penjual (Image)</label>
            <input type="file" name="qris" class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-dashed border-blue-200">
            <p class="text-[8px] text-blue-400 mt-1">*Kosongkan jika tidak ingin mengubah QRIS</p>
        </div>
                    <div class="col-span-2">
                        <label class="text-[9px] font-black uppercase text-gray-400">Address</label>
                        <textarea name="alamat" id="formAlamat" rows="2" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none"></textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeModal()" class="flex-1 py-3 rounded-xl border text-gray-400 font-black text-[10px] uppercase">Cancel</button>
                    <button type="submit" id="formSubmitBtn" name="edit_penjual" class="flex-1 py-3 rounded-xl bg-[#142C52] text-white font-black text-[10px] uppercase shadow-lg">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalDetail" class="fixed inset-0 z-50 flex items-center justify-center bg-[#142C52]/60 backdrop-blur-sm hidden">
    <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden">
        <div class="bg-[#142C52] p-6 text-white flex justify-between items-center">
            <h2 class="text-xl font-black italic">Account Detail</h2>
            <button onclick="closeModal()"><i class="fa-solid fa-xmark text-2xl"></i></button>
        </div>
        <div class="p-8 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <p class="text-[9px] font-black uppercase text-gray-400">Username / Full Name</p>
                    <p id="detUsername" class="text-sm font-bold text-[#142C52] bg-gray-50 p-2 rounded-lg border border-gray-100"></p>
                </div>
                <div>
                    <p class="text-[9px] font-black uppercase text-gray-400">Email Address</p>
                    <p id="detEmail" class="text-sm font-bold text-[#142C52]"></p>
                </div>
                <div>
                    <p class="text-[9px] font-black uppercase text-gray-400">Password</p>
                    <p id="detPassword" class="text-sm font-bold text-red-600 bg-red-50 px-2 py-1 rounded italic"></p>
                </div>
                <div>
                    <p class="text-[9px] font-black uppercase text-gray-400">NIK</p>
                    <p id="detNik" class="text-sm font-bold text-[#142C52]"></p>
                </div>
                <div>
                    <p class="text-[9px] font-black uppercase text-gray-400">Phone Number</p>
                    <p id="detTelepon" class="text-sm font-bold text-[#142C52]"></p>
                </div>
                <div class="col-span-2">
                    <p class="text-[9px] font-black uppercase text-gray-400">Bank Account (No. Rekening)</p>
                    <p id="detNorek" class="text-sm font-bold text-[#142C52]"></p>
                </div>
                <div class="col-span-2">
    <p class="text-[9px] font-black uppercase text-gray-400">QRIS Payment</p>
    <div id="detQrisContainer" class="mt-2 text-center bg-gray-50 p-4 rounded-2xl border border-gray-100">
        </div>
</div>
                <div class="col-span-2">
                    <p class="text-[9px] font-black uppercase text-gray-400">Full Address</p>
                    <p id="detAlamat" class="text-[11px] text-[#142C52] italic bg-gray-50 p-3 rounded-xl border border-dashed border-gray-200"></p>
                </div>
            </div>
            <div class="pt-4">
                <button onclick="closeModal()" class="w-full py-3 rounded-xl bg-gray-100 text-gray-600 font-black text-[10px] uppercase hover:bg-gray-200 transition">Close Detail</button>
            </div>
        </div>
    </div>
</div>
    <script>
        const modal = document.getElementById('modalPenjual');

        function openModalTambah() {
            document.getElementById('modalTitle').innerText = "Add New Seller";
            document.getElementById('formSubmitBtn').name = "tambah_penjual";
            document.getElementById('formSubmitBtn').innerText = "Save Seller";
            // Kosongkan form
            document.getElementById('formId').value = "";
            document.getElementById('formUsername').value = "";
            document.getElementById('formEmail').value = "";
            document.getElementById('formPassword').value = "";
            document.getElementById('formNik').value = "";
            document.getElementById('formTelepon').value = "";
            document.getElementById('formNorek').value = "";
            document.getElementById('formAlamat').value = "";
            
            modal.classList.remove('hidden');
        }

        function openModalEdit(data) {
            document.getElementById('modalTitle').innerText = "Edit Seller Profile";
            document.getElementById('formSubmitBtn').name = "edit_penjual";
            document.getElementById('formSubmitBtn').innerText = "Save Changes";
            // Isi form dengan data dari parameter
            document.getElementById('formId').value = data.id;
            document.getElementById('formUsername').value = data.username;
            document.getElementById('formEmail').value = data.email;
            document.getElementById('formPassword').value = data.password;
            document.getElementById('formNik').value = data.nik;
            document.getElementById('formTelepon').value = data.telepon;
            document.getElementById('formNorek').value = data.norek;
            document.getElementById('formAlamat').value = data.alamat;

            modal.classList.remove('hidden');
        }

        function closeModal() {
            modal.classList.add('hidden');
        }

        // Tutup modal jika klik di area luar modal
        window.onclick = function(event) {
            if (event.target == modal) {
                closeModal();
            }
        }

        const modalDetail = document.getElementById('modalDetail');

function openModalDetail(data) {
    // Isi konten modal dengan data
    document.getElementById('detUsername').innerText = data.username;
    document.getElementById('detEmail').innerText = data.email;
    document.getElementById('detPassword').innerText = data.password; // Menampilkan password langsung
    document.getElementById('detNik').innerText = data.nik;
    document.getElementById('detTelepon').innerText = data.telepon;
    document.getElementById('detNorek').innerText = data.norek || '-';
    document.getElementById('detAlamat').innerText = data.alamat || 'Alamat belum diisi.';
    const qrisContainer = document.getElementById('detQrisContainer');
    if(data.qris) {
        qrisContainer.innerHTML = `<img src="../assets/qris/${data.qris}" class="w-40 mx-auto rounded-xl shadow-sm">`;
    } else {
        qrisContainer.innerHTML = `<p class="text-[10px] text-gray-400 italic">QRIS belum diupload</p>`;
    }

    // Tampilkan modal
    modalDetail.classList.remove('hidden');
}

        function closeModal() {
            modal.classList.add('hidden');
            modalDetail.classList.add('hidden');
        }

        // Tutup modal jika klik di area luar modal
        window.onclick = function(event) {
            if (event.target == modal || event.target == modalDetail) {
                closeModal();
            }
        }
    </script>

</body>
</html>