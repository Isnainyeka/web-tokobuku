<?php
session_start();
include 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Ambil SEMUA data user
    $stmt = $koneksi->prepare("SELECT id, username, email, password, nik, telepon, alamat, role, gambar FROM user WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Cek password (plain text)
        if ($password === $user['password']) {

            $_SESSION['login']   = true;
            $_SESSION['id']      = $user['id'];
            $_SESSION['username']= $user['username']; 
            $_SESSION['email']   = $user['email'];
            $_SESSION['password']= $user['password']; // Simpan password di session (TIDAK DISARANKAN, tapi sesuai permintaan)
            $_SESSION['nik']     = $user['nik'];
            $_SESSION['telepon'] = $user['telepon'];
            $_SESSION['alamat']  = $user['alamat'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['gambar']  = $user['gambar']; // Simpan nama file gambar di session

            $id_user_login = $user['id'];
$query_sync = $koneksi->query("SELECT id_produk, qty FROM keranjang WHERE id_user = '$id_user_login'");
$_SESSION['cart'] = []; 
while($row_cart = $query_sync->fetch_assoc()){
    $_SESSION['cart'][$row_cart['id_produk']] = $row_cart['qty'];
}

            $update = $koneksi->prepare("UPDATE user SET status = 'Aktif' WHERE id = ?");
            $update->bind_param("i", $user['id']);
            $update->execute();

// --- LOGIKA REDIRECT BERDASARKAN ROLE ---
if ($user['role'] === 'superadmin') {
    header("Location: ./superadmin/dashboard_super.php");
    exit();
} elseif ($user['role'] === 'penjual') {
    header("Location: ./penjual/dashboard_penjual.php");
    exit();
} elseif ($user['role'] === 'pembeli') {
    header("Location: ./pembeli/dashboard_pembeli.php");
    exit();
} else {
    // Jika role aneh atau tidak terdaftar, lempar balik ke login
    header("Location: login.php?error=unauthorized");
    exit();
}

        } else {
            header("Location: login.php?error=password");
            exit();
        }
    } else {
        header("Location: login.php?error=email");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .input-line {
            width: 100%;
            border-bottom: 2px solid rgba(255, 255, 255, 0.4);
            background: transparent;
            padding: 12px 0;
            outline: none;
            transition: all 0.4s ease;
            color: white;
            font-size: 0.95rem;
        }
        .input-line::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }
        .input-line:focus {
            border-bottom-color: #142C52;
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 md:p-8 relative overflow-hidden bg-no-repeat bg-cover bg-center" 
      style="background-image: url('blu.jpg');">
    
    <div class="relative z-10 bg-white/10 backdrop-blur-2xl w-full max-w-4xl flex flex-col md:flex-row rounded-[40px] shadow-2xl border border-white/30 overflow-hidden items-stretch">
        
        <div class="flex-1 p-10 md:p-16 flex flex-col justify-center">
            <div class="mb-10 text-center md:text-left">
                <h1 class="text-4xl font-black text-white tracking-widest uppercase italic drop-shadow-md">Sign In</h1>
                <div class="h-1.5 bg-[#142C52] w-16 mt-2 rounded-full mx-auto md:mx-0"></div>
            </div>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-3 mb-6 text-sm">
                    <?php
                        if ($_GET['error'] === 'email') echo "Email belum terdaftar.";
                        elseif ($_GET['error'] === 'password') echo "Password salah!";
                    ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-8">
                <div class="relative">
                    <input type="email" name="email" required class="input-line" placeholder="Email">
                </div>

                <div class="relative group">
    <input type="password" name="password" id="password" placeholder="Password" class="input-line pr-8" required>
    <button type="button" onclick="toggleVisibility('password', 'eyePassword')" class="absolute right-0 bottom-2 text-white/50 hover:text-white transition-colors">
        <i id="eyePassword" class="fa-solid fa-eye-slash text-xs"></i>
    </button>
</div>

                <div class="text-right">
                    <a href="forgotpw.php" class="text-sm text-white/80 hover:text-white hover:underline transition">Forgot password?</a>
                </div>

                <button type="submit" 
                    class="w-full bg-[#142C52] hover:bg-white hover:text-[#142C52] text-white font-black py-4 rounded-2xl transition-all duration-500 shadow-xl tracking-widest uppercase">
                    Login
                </button>

                <p class="text-center text-sm text-white/70 mt-8 font-medium">
                    Don't have an account yet? 
                    <a href="regis.php" class="text-white font-black hover:underline underline-offset-4 decoration-2">REGISTER</a>
                </p>
            </form>
        </div>

        <div class="hidden md:flex md:w-2/5 bg-white/10 backdrop-blur-3xl items-center justify-center p-12 border-l border-white/20 relative">
            <div class="text-center relative z-20">
                <img src="https://img.freepik.com/free-vector/hand-drawn-stack-books-illustration_23-2149341898.jpg" 
                     alt="Book Illustration" 
                     class="w-full max-w-[250px] h-auto drop-shadow-2xl rounded-3xl transform hover:scale-105 transition duration-700 mx-auto">
                <div class="mt-10 text-white">
                    <p class="font-black text-2xl tracking-tighter italic">WELCOME BACK</p>
                    <div class="h-0.5 bg-white/30 w-12 mx-auto mt-2 text-white"></div>
                    <p class="text-white/60 text-[10px] mt-4 uppercase tracking-[0.3em]">Bookstore Premium Edition</p>
                </div>
            </div>
            <div class="absolute inset-0 bg-gradient-to-br from-white/10 to-transparent"></div>
        </div>
    </div>
    <script>
        function toggleVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    }
}
    </script>
</body>
</html>