<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}
$id = $_SESSION['id'];
$role_user = $_SESSION['role'];
$message = "";
$messageType = "";

// --- 1. AMBIL DATA TERBARU DARI DATABASE (Agar data tetap ada walau logout-login) ---
$query_user = $koneksi->query("SELECT * FROM user WHERE id = '$id'");
$user_db = $query_user->fetch_assoc();

// Variabel untuk tampilan (Prioritas data dari DB)
$foto     = (!empty($user_db['gambar'])) ? $user_db['gambar'] : "default.png";
$username = $user_db['username'];
$role     = $user_db['role'];
$email    = $user_db['email'];
$nik      = $user_db['nik'];
$telepon  = $user_db['telepon'];
$alamat   = $user_db['alamat'];
$password = $user_db['password'];
$norek = $user_db['norek'] ?? "";
$qris  = (!empty($user_db['qris'])) ? $user_db['qris'] : "default_qris.png";

if (isset($_POST['update_profile'])) {
    $username_post = $_POST['username'];
    $email_post    = $_POST['email'];
    $password_post = $_POST['password']; 
    $nik_post      = $_POST['nik'];
    $telepon_post  = $_POST['telepon'];
    $alamat_post   = $_POST['alamat'];
    $norek_post = $_POST['norek'] ?? null;

    // Logika Upload Foto
    $foto_name = $foto; // Default pake foto dari DB
    if (!empty($_FILES['gambar']['name'])) {
        $target_dir = "assets/profil/";
        $foto_name = $_FILES['gambar']['name'];
        move_uploaded_file($_FILES['gambar']['tmp_name'], $target_dir . $foto_name);
    }

    // --- LOGIKA BARU: Upload QRIS (Hanya jika penjual) ---
    $qris_name = ($role_user == 'penjual') ? $qris : null; 
    
    if ($role_user == 'penjual' && !empty($_FILES['qris']['name'])) {
        $target_dir_qris = "assets/qris/";
        $qris_name = "qris_" . time() . "_" . $_FILES['qris']['name'];
        move_uploaded_file($_FILES['qris']['tmp_name'], $target_dir_qris . $qris_name);
    }

    // Pengecekan duplikat kecuali milik sendiri
    $cek = $koneksi->query("SELECT * FROM user WHERE (email = '$email_post' OR nik = '$nik_post' OR telepon = '$telepon_post') AND id != '$id'");
    
    if ($cek->num_rows > 0) {
        $existing = $cek->fetch_assoc();
        if ($existing['email'] == $email_post) $message = "Email sudah digunakan!";
        elseif ($existing['nik'] == $nik_post) $message = "NIK sudah terdaftar!";
        elseif ($existing['telepon'] == $telepon_post) $message = "Nomor Telepon sudah ada!";
        $messageType = "error";
    } else {
        // Query Update
        $sql_update = "UPDATE user SET username=?, email=?, password=?, nik=?, telepon=?, alamat=?, gambar=?, norek=?, qris=? WHERE id=?";
        $stmt_update = $koneksi->prepare($sql_update);
        $stmt_update->bind_param("sssssssssi", $username_post, $email_post, $password_post, $nik_post, $telepon_post, $alamat_post, $foto_name, $norek_post, $qris_name, $id);

        if ($stmt_update->execute()) {
            if ($role_user !== 'penjual') {
                $norek_post = null;
                $qris_name = null;
            }
            // Update Session (agar sinkron)
            $_SESSION['username'] = $username_post;
            $_SESSION['email']    = $email_post;
            $_SESSION['nik']      = $nik_post;
            $_SESSION['telepon']  = $telepon_post;
            $_SESSION['alamat']   = $alamat_post;
            $_SESSION['password'] = $password_post;
            $_SESSION['gambar']   = $foto_name;
            $_SESSION['norek']    = $norek_post;
            $_SESSION['qris']     = $qris_name;

            $message = "Profil berhasil diperbarui!";
            $messageType = "success";
            
            // Refresh data variabel setelah update agar tampilan langsung berubah
            $foto = $foto_name;
            $username = $username_post;
            $email = $email_post;
            $password = $password_post;
            $nik = $nik_post;
            $telepon = $telepon_post;
            $alamat = $alamat_post;
            $norek = $norek_post;
            $qris = $qris_name;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>My Account - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-[#F4F7FB] min-h-screen flex overflow-hidden">

<aside class="w-64 bg-[#142C52] text-white flex flex-col shadow-xl sticky top-0 h-screen">
        <div class="px-6 py-6 flex items-center gap-3 border-b border-white/10">
            <div class="w-10 h-10 rounded-xl bg-white text-[#142C52] flex items-center justify-center font-bold">BS</div>
            <p class="font-semibold tracking-wide leading-none">Book Store</p>
        </div>

        <nav class="px-4 mt-6 space-y-1 text-sm flex-1 overflow-y-auto">
            <?php if ($role_user == 'penjual'): ?>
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

            <?php else: ?>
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

            <a href="help.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                <i class="fa-solid fa-circle-question text-xs"></i>Help
            </a>
            <a href="profile.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
                <i class="fa-solid fa-user-gear text-xs"></i>My Account
            </a>
        </nav>

        <div class="p-4 border-t border-white/10">
            <a href="logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm hover:bg-red-500/10 hover:text-red-400 transition">
                <i class="fa-solid fa-right-from-bracket"></i> Sign Out
            </a>
        </div>
    </aside>
<main class="flex-1 p-6 bg-[#F8FAFC] overflow-y-auto h-screen">
    <form action="" method="POST" enctype="multipart/form-data" class="max-w-4xl mx-auto space-y-5 pb-10">
        
        <div class="bg-[#142C52] p-6 text-white rounded-[2rem] shadow-lg relative overflow-hidden">
            <div class="absolute top-0 right-0 w-40 h-40 bg-white/5 rounded-full -mr-10 -mt-10 blur-2xl"></div>
            
            <div class="relative flex flex-col md:flex-row items-center gap-6">
                <div class="relative group">
                    <div class="w-20 h-20 rounded-2xl bg-white/10 backdrop-blur-md p-1 ring-2 ring-white/20 shadow-xl transition-transform group-hover:scale-105">
                        <div class="w-full h-full rounded-xl overflow-hidden bg-slate-200 flex items-center justify-center relative">
                            <img id="preview" src="assets/profil/<?= $foto ?>?v=<?= time() ?>" class="w-full h-full object-cover">
                            <label for="inputGambar" class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                                <i class="fa-solid fa-camera text-sm text-white"></i>
                            </label>
                        </div>
                    </div>
                    <input type="file" name="gambar" id="inputGambar" onchange="previewImage()" class="hidden">
                </div>

                <div class="text-center md:text-left flex-1">
                    <div class="inline-block px-2 py-0.5 rounded-full bg-blue-500/20 text-blue-200 text-[8px] font-black uppercase tracking-widest border border-blue-500/30 mb-1">
                        <?= $role ?> Account
                    </div>
                    <h2 class="text-xl font-black italic tracking-tight"><?= $username ?></h2>
                </div>

                <button type="submit" name="update_profile" class="px-6 py-3 rounded-xl bg-white text-[#142C52] font-black text-[10px] uppercase tracking-widest shadow-lg hover:bg-blue-50 transition-all active:scale-95">
                    <i class="fa-solid fa-check-circle mr-2 text-blue-500"></i> Save Changes
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm focus-within:border-blue-300 transition-all">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 block ml-1">Full Identity Name</label>
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-id-card text-blue-500/30 text-xs"></i>
                    <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" required class="w-full text-sm font-bold text-slate-700 outline-none bg-transparent">
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm focus-within:border-blue-300 transition-all">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 block ml-1">Email Address</label>
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-envelope text-blue-500/30 text-xs"></i>
                    <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required class="w-full text-sm font-bold text-slate-700 outline-none bg-transparent">
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm focus-within:border-blue-300 transition-all">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 block ml-1">Identity Number (NIK)</label>
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-fingerprint text-blue-500/30 text-xs"></i>
                    <input type="text" name="nik" value="<?= htmlspecialchars($nik) ?>" required class="w-full text-sm font-bold text-slate-700 outline-none bg-transparent">
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm focus-within:border-blue-300 transition-all">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 block ml-1">Contact Phone</label>
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-phone text-blue-500/30 text-xs"></i>
                    <input type="text" name="telepon" value="<?= htmlspecialchars($telepon) ?>" required class="w-full text-sm font-bold text-slate-700 outline-none bg-transparent">
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm focus-within:border-blue-300 transition-all">
    <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 block ml-1">Security Code</label>
    <div class="flex items-center gap-3">
        <i class="fa-solid fa-lock text-blue-500/30 text-xs"></i>
        <input type="password" name="password" id="passwordInput" 
               value="<?= htmlspecialchars($password) ?>" required 
               class="w-full text-sm font-bold text-slate-700 outline-none bg-transparent">
        
        <button type="button" onclick="togglePassword()" class="text-slate-400 hover:text-blue-500 transition-colors">
            <i id="eyeIcon" class="fa-solid fa-eye-slash text-xs"></i>
        </button>
    </div>
</div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm focus-within:border-blue-300 transition-all">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 block ml-1">Home Address</label>
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-location-dot text-blue-500/30 text-xs"></i>
                    <textarea name="alamat" rows="1" required class="w-full text-sm font-bold text-slate-700 outline-none bg-transparent resize-none"><?= htmlspecialchars($alamat) ?></textarea>
                </div>
            </div>

            <?php if ($role_user == 'penjual'): ?>
            <div class="md:col-span-2 bg-white p-6 rounded-[2rem] border border-blue-100 shadow-sm flex flex-col md:flex-row items-center gap-6 mt-2">
                <div class="flex-1 w-full space-y-3">
                    <p class="text-[10px] font-black text-[#142C52] uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-credit-card text-blue-500"></i> Financial Settings
                    </p>
                    <div class="space-y-1">
                        <label class="text-[8px] font-bold text-slate-400 uppercase ml-1">Bank Account</label>
                        <input type="text" name="norek" value="<?= htmlspecialchars($norek) ?>" placeholder="e.g. BCA 123456" class="w-full bg-blue-50/50 p-3 rounded-xl text-sm font-bold text-[#142C52] outline-none border border-blue-100/50 focus:bg-white transition-all">
                    </div>
                </div>

                <div class="flex items-center gap-4 bg-slate-50 p-3 rounded-2xl border border-slate-100">
                    <div class="text-right">
                        <p class="text-[9px] font-black text-[#142C52] uppercase">QRIS Code</p>
                        <label for="inputQris" class="text-[8px] text-blue-500 font-bold hover:underline cursor-pointer">Update Image</label>
                    </div>
                    <div class="w-16 h-16 bg-white p-1 rounded-lg shadow-sm border border-blue-100">
                        <img id="qris_preview" src="assets/qris/<?= $qris ?>?v=<?= time() ?>" class="w-full h-full object-contain">
                    </div>
                    <input type="file" name="qris" id="inputQris" onchange="previewQris()" class="hidden">
                </div>
            </div>
            <?php endif; ?>
        </div>
    </form>
</main>

<div id="modalEdit" class="fixed inset-0 z-50 flex items-center justify-center bg-[#142C52]/60 backdrop-blur-sm hidden">
    <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden">
        <div class="bg-[#142C52] p-6 text-white flex justify-between items-center">
            <h2 class="text-xl font-black italic">Edit Profile</h2>
            <button onclick="toggleModal()"><i class="fa-solid fa-xmark text-2xl"></i></button>
        </div>
        
        <form action="" method="POST" enctype="multipart/form-data" class="p-8 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                
                <div class="col-span-2">
                    <label class="text-[9px] font-black uppercase text-gray-400">Profile Picture</label>
                    <div class="flex flex-col gap-2">
                        <div class="flex items-center gap-3 bg-blue-50 p-3 rounded-xl border border-blue-100">
                            <img id="preview" src="assets/profil/<?= $foto ?>?v=<?= time() ?>" class="w-12 h-12 rounded-lg object-cover shadow-sm">
                            <div class="flex-1 overflow-hidden">
                                <p class="text-[10px] text-gray-400 uppercase font-black tracking-widest">Current File:</p>
                                <p class="text-xs font-bold text-[#142C52] truncate italic"><?= ($foto != 'default.png') ? $foto : 'No file uploaded' ?></p>
                            </div>
                        </div>
                        <input type="file" name="gambar" id="inputGambar" onchange="previewImage()" class="w-full bg-blue-50 p-2 rounded-xl text-xs font-bold outline-none border border-dashed border-blue-200 cursor-pointer">
                    </div>
                </div>

                <div class="col-span-2">
                    <label class="text-[9px] font-black uppercase text-gray-400">Full Name</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-blue-50">
                </div>
                
                <div>
                    <label class="text-[9px] font-black uppercase text-gray-400">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-blue-50">
                </div>
                
                <div>
                    <label class="text-[9px] font-black uppercase text-gray-400">Password</label>
                    <input type="text" name="password" value="<?= htmlspecialchars($password) ?>" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-blue-100">
                </div>
                
                <div>
                    <label class="text-[9px] font-black uppercase text-gray-400">NIK</label>
                    <input type="text" name="nik" value="<?= htmlspecialchars($nik) ?>" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-blue-50">
                </div>
                
                <div>
                    <label class="text-[9px] font-black uppercase text-gray-400">Phone</label>
                    <input type="text" name="telepon" value="<?= htmlspecialchars($telepon) ?>" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-blue-50">
                </div>
                
                <div class="col-span-2">
                    <label class="text-[9px] font-black uppercase text-gray-400">Address</label>
                    <textarea name="alamat" rows="2" required class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-blue-50"><?= htmlspecialchars($alamat) ?></textarea>
                </div>

                <?php if ($role_user == 'penjual'): ?>
<div class="col-span-2 grid grid-cols-2 gap-4 pt-4 border-t border-gray-100">
    <div>
        <label class="text-[9px] font-black uppercase text-gray-400">No. Rekening</label>
        <input type="text" name="norek" value="<?= htmlspecialchars($norek) ?>" class="w-full bg-blue-50 p-2 rounded-xl text-sm font-bold outline-none border border-blue-50" placeholder="Contoh: BCA 12345678">
    </div>
    <div>
        <label class="text-[9px] font-black uppercase text-gray-400">Upload QRIS</label>
        <input type="file" name="qris" class="w-full bg-blue-50 p-1.5 rounded-xl text-[10px] font-bold outline-none border border-dashed border-blue-200">
        <?php if($qris != 'default_qris.png'): ?>
            <p class="text-[8px] text-green-600 mt-1 italic">QRIS sudah tersedia: <?= $qris ?></p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
            </div>

            <div class="flex gap-3 pt-4">
                <button type="button" onclick="toggleModal()" class="flex-1 py-3 rounded-xl border text-gray-400 font-black text-[10px] uppercase">Cancel</button>
                <button type="submit" name="update_profile" class="flex-1 py-3 rounded-xl bg-[#142C52] text-white font-black text-[10px] uppercase shadow-lg">Save Changes</button>
            </div>
        </form>
    </div>
</div>

    <?php if ($message): ?>
    <script>
        alert("<?= $message ?>");
        // Atau kalau mau keren, pakai window.location agar halaman refresh bersih
        <?php if ($messageType == 'success'): ?>
            window.location.href = "profile.php";
        <?php endif; ?>
    </script>
<?php endif; ?>
<script>
    function toggleModal() {
        const modal = document.getElementById('modalEdit');
        modal.classList.toggle('hidden');
    }
function previewImage() {
    const input = document.getElementById('inputGambar');
    const preview = document.getElementById('preview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

function togglePassword() {
    const passwordInput = document.getElementById('passwordInput');
    const eyeIcon = document.getElementById('eyeIcon');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text'; // Tampilkan teks
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye'); // Ganti ikon jadi mata terbuka
    } else {
        passwordInput.type = 'password'; // Sembunyikan lagi
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash'); // Ganti ikon jadi mata dicoret
    }
}
</script>
</body>
</html>