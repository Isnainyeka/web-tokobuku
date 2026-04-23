<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}

$id = $_SESSION['id'];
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

if (isset($_POST['update_profile'])) {
    $username_post = $_POST['username'];
    $email_post    = $_POST['email'];
    $password_post = $_POST['password']; 
    $nik_post      = $_POST['nik'];
    $telepon_post  = $_POST['telepon'];
    $alamat_post   = $_POST['alamat'];

    // Logika Upload Foto
    $foto_name = $foto; // Default pake foto dari DB
    if (!empty($_FILES['gambar']['name'])) {
        $target_dir = "../assets/profil/";
        $foto_name = $_FILES['gambar']['name'];
        move_uploaded_file($_FILES['gambar']['tmp_name'], $target_dir . $foto_name);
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
        $sql = "UPDATE user SET username='$username_post', email='$email_post', password='$password_post', nik='$nik_post', telepon='$telepon_post', alamat='$alamat_post', gambar='$foto_name' WHERE id='$id'";
        
        if ($koneksi->query($sql)) {
            // Update Session (agar sinkron)
            $_SESSION['username'] = $username_post;
            $_SESSION['email']    = $email_post;
            $_SESSION['nik']      = $nik_post;
            $_SESSION['telepon']  = $telepon_post;
            $_SESSION['alamat']   = $alamat_post;
            $_SESSION['password'] = $password_post;
            $_SESSION['gambar']   = $foto_name;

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
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Superadmin Dashboard - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="h-screen flex bg-white overflow-hidden text-[#142C52]">
<aside class="w-64 bg-[#142C52] text-white flex flex-col shadow-xl sticky top-0 h-screen">
  <div class="px-6 py-6 flex items-center gap-3 border-b border-white/10">
    <div class="w-10 h-10 rounded-xl bg-white text-[#142C52] flex items-center justify-center font-bold">BS</div>
    <p class="font-semibold tracking-wide leading-none">Book Store</p>
  </div>

  <nav class="px-4 mt-6 space-y-1 text-sm flex-1 overflow-y-auto">
      <a href="dashboard_super.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
        <i class="fa-solid fa-user-shield text-xs"></i>Dashboard</a>
      <a href="penjual.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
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

<main class="flex-1 p-6 flex flex-col gap-6 max-h-screen overflow-hidden bg-[#F0F4F8]">
    
    <div class="bg-[#142C52] p-6 rounded-[2rem] shadow-lg relative overflow-hidden group">
        <div class="relative z-10">
            <h1 class="text-2xl font-black text-white tracking-tight italic">
                Halo, <span class="text-[#f7941d]"><?= $username ?>!</span>
            </h1>
            <p class="text-[10px] text-white/70 font-bold uppercase tracking-[0.2em] mt-1">
                <?= ucfirst($role) ?> Dashboard &bull; BookStore System
            </p>
        </div>
        <div class="absolute -right-10 -top-10 w-32 h-32 bg-blue-400/20 rounded-full"></div>
    </div>

    <div class="bg-white p-8 rounded-[2rem] shadow-md border border-blue-100 flex-1 flex flex-col">
        <div class="flex justify-between items-end mb-8">
            <div>
                <h2 class="text-[#142C52] font-black text-lg tracking-tighter italic">Personal Info</h2>
                <div class="h-1 bg-[#142C52] w-8 rounded-full mt-1"></div>
            </div>
            <button onclick="toggleModal()" class="px-4 py-1.5 rounded-full bg-[#142C52] text-white text-[9px] font-black uppercase tracking-widest hover:bg-[#1e3a6d] transition-all duration-300 shadow-md">
                Edit Profile
            </button>
        </div>

        <div class="flex items-center gap-6 mb-8 pb-8 border-b border-blue-50">
<div class="relative">
    <div class="w-16 h-16 bg-[#142C52] rounded-2xl flex items-center justify-center overflow-hidden shadow-lg transform -rotate-3">
        <?php if($foto != "default.png"): ?>
            <img src="../assets/profil/<?= $foto ?>" class="w-full h-full object-cover">
        <?php else: ?>
            <i class="fa-solid fa-user text-2xl text-white"></i>
        <?php endif; ?>
    </div>
    <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-green-500 border-2 border-white rounded-full"></div>
</div>
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <h3 class="text-xl font-black text-[#142C52] leading-none"><?= $username ?></h3>
                    <i class="fa-solid fa-circle-user text-[#142C52]/20 text-sm"></i>
                </div>
                <p class="text-[#142C52]/60 font-bold text-[10px] uppercase tracking-[0.2em]"><?= $role ?> Access Only</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-x-12 gap-y-6">
            <div class="flex flex-col">
                <span class="text-[9px] uppercase font-black text-[#142C52]/40 tracking-widest mb-1">Full Name</span>
                <p class="text-sm font-bold text-[#142C52] border-l-2 border-[#142C52]/10 pl-3"><?= $username ?></p>
            </div>

            <div class="flex flex-col">
                <span class="text-[9px] uppercase font-black text-[#142C52]/40 tracking-widest mb-1">Email Address</span>
                <p class="text-sm font-bold text-[#142C52] border-l-2 border-[#142C52]/10 pl-3"><?= $email ?></p>
            </div>

            <div class="flex flex-col">
                <span class="text-[9px] uppercase font-black text-[#142C52]/40 tracking-widest mb-1">Identity Number (NIK)</span>
                <p class="text-sm font-bold text-[#142C52] border-l-2 border-[#142C52]/10 pl-3"><?= $nik ?></p>
            </div>

            <div class="flex flex-col">
                <span class="text-[9px] uppercase font-black text-[#142C52]/40 tracking-widest mb-1">Contact Number</span>
                <p class="text-sm font-bold text-[#142C52] border-l-2 border-[#142C52]/10 pl-3"><?= $telepon ?></p>
            </div>

            <div class="col-span-2 flex flex-col pt-2">
                <span class="text-[9px] uppercase font-black text-[#142C52]/40 tracking-widest mb-1">Residential Address</span>
                <div class="bg-[#F0F7FF] p-4 rounded-xl border border-blue-100 mt-1">
                    <p class="text-xs font-bold text-[#142C52] leading-relaxed italic">
                        <i class="fa-solid fa-location-dot mr-2 text-blue-400"></i><?= $alamat ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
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
                            <img id="preview" src="../assets/profil/<?= $foto ?>?v=<?= time() ?>" class="w-12 h-12 rounded-lg object-cover shadow-sm">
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
            window.location.href = "dashboard_super.php";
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
</script>
</body>
</html>