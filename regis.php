<?php
include 'koneksi.php';

$role_enum = [];
$query = "SHOW COLUMNS FROM user LIKE 'role'";
$result = $koneksi->query($query);

if ($result && $row = $result->fetch_assoc()) {
    preg_match("/^enum\('(.*)'\)$/", $row['Type'], $matches);
    $role_enum = explode("','", $matches[1]);
}

$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username         = $_POST['username'];
    $email            = $_POST['email'];
    $password         = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $nik              = $_POST['nik'];
    $telepon          = $_POST['telepon'];
    $role             = $_POST['role'];
    $alamat           = $_POST['alamat'];
    
    // Inisialisasi default null (Aman jika DB sudah di-set NULL)
    $norek            = null;
    $qris             = null;

    if ($password !== $confirm_password) {
        $message = "<div class='bg-red-100 border-l-4 border-red-500 text-red-700 p-3 mb-4 text-sm'>Password tidak cocok!</div>";
    } else {
        $checkData = $koneksi->prepare("SELECT email, nik, telepon FROM user WHERE email = ? OR nik = ? OR telepon = ?");
        $checkData->bind_param("sss", $email, $nik, $telepon);
        $checkData->execute();
        $result = $checkData->get_result();

        if ($result->num_rows > 0) {
            $existing = $result->fetch_assoc();
            if ($existing['email'] === $email) { $message = "<div class='bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-3 mb-4 text-sm'>Email sudah terdaftar!</div>"; }
            elseif ($existing['nik'] === $nik) { $message = "<div class='bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-3 mb-4 text-sm'>NIK sudah digunakan!</div>"; }
            elseif ($existing['telepon'] === $telepon) { $message = "<div class='bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-3 mb-4 text-sm'>Nomor Telepon sudah digunakan!</div>"; }
        } else {
            // Ambil data norek jika ada
            if (!empty($_POST['norek'])) {
                $norek = $_POST['norek'];
            }

            // Logika Upload QRIS jika role penjual
            if ($role === 'penjual' && isset($_FILES['qris']) && $_FILES['qris']['error'] === 0) {
                $target_dir = "assets/qris/";
                if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
                
                $ext = pathinfo($_FILES["qris"]["name"], PATHINFO_EXTENSION);
                $file_name = "QRIS_" . time() . "." . $ext;
                if (move_uploaded_file($_FILES["qris"]["tmp_name"], $target_dir . $file_name)) {
                    $qris = $file_name;
                }
            }

            // Bind param 9 variabel (sssssssss)
            $insert = $koneksi->prepare("INSERT INTO user (username, email, password, nik, telepon, role, alamat, norek, qris, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Tidak Aktif')");
            $insert->bind_param("sssssssss", $username, $email, $password, $nik, $telepon, $role, $alamat, $norek, $qris);

            if ($insert->execute()) {
                header("Location: login.php");
                exit();
            } else {
                $message = "<div class='bg-red-100 border-l-4 border-red-500 text-red-700 p-3 mb-4 text-sm'>Error: {$insert->error}</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .input-line {
            width: 100%;
            border-bottom: 2px solid #ccc;
            background: transparent;
            padding: 8px 0;
            outline: none;
            transition: border-color 0.3s;
        }
        .input-line:focus {
            border-bottom-color: #142C52;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 md:p-8 relative overflow-hidden bg-no-repeat bg-cover bg-center" 
      style="background-image: url('blu.jpg');">
    
    <div class="absolute inset-0 bg-black/10"></div>

    <div class="relative z-10 bg-white/10 backdrop-blur-[30px] w-full max-w-5xl flex flex-col md:flex-row rounded-[40px] shadow-2xl border border-white/30 overflow-hidden items-stretch">
        
        <div class="flex-1 p-8 md:p-14 flex flex-col justify-center">
            <div class="mb-8 text-center md:text-left">
                <h1 class="text-4xl font-black text-white tracking-widest uppercase italic drop-shadow-md">Sign Up</h1>
                <div class="h-1 bg-[#142C52] w-16 mt-2 rounded-full mx-auto md:mx-0"></div>
            </div>
            
            <?php if(!empty($message)) echo $message; ?>

            <form action="" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                <input type="text" name="username" placeholder="Username" class="input-line" required>
                <input type="text" name="nik" placeholder="NIK" class="input-line" required>
                <input type="email" name="email" placeholder="Email" class="input-line" required>
                <input type="tel" name="telepon" placeholder="Phone" class="input-line" required>
                <div class="relative group">
    <input type="password" name="password" id="password" placeholder="Password" class="input-line pr-8" required>
    <button type="button" onclick="toggleVisibility('password', 'eyePassword')" class="absolute right-0 bottom-2 text-white/50 hover:text-white transition-colors">
        <i id="eyePassword" class="fa-solid fa-eye-slash text-xs"></i>
    </button>
</div>

<div class="relative group">
    <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm Password" class="input-line pr-8" required>
    <button type="button" onclick="toggleVisibility('confirm_password', 'eyeConfirm')" class="absolute right-0 bottom-2 text-white/50 hover:text-white transition-colors">
        <i id="eyeConfirm" class="fa-solid fa-eye-slash text-xs"></i>
    </button>
</div>
                
                <select name="role" id="roleSelect" class="input-line bg-transparent cursor-pointer" required>
                    <option value="" disabled selected class="text-gray-800">Select Role</option>
                    <?php foreach ($role_enum as $j): ?>
                        <?php if ($j === 'penjual' || $j === 'pembeli'): ?>
                            <option value="<?= $j ?>"><?= ucfirst($j) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                
                <input type="text" name="alamat" placeholder="Address" class="input-line" required>

                <div id="sellerFields" class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-8 hidden">
                    <input type="text" name="norek" placeholder="Nomor Rekening" class="input-line">
                    <div class="flex flex-col">
                        <label class="text-white text-xs mb-1">Upload QRIS (JPG/PNG)</label>
                        <input type="file" name="qris" class="text-white text-sm">
                    </div>
                </div>

                <div class="md:col-span-2 mt-6">
                    <button type="submit" class="w-full bg-[#142C52] hover:bg-white hover:text-[#142C52] text-white font-bold py-4 rounded-2xl transition-all duration-500 shadow-xl tracking-widest">
                        REGISTER
                    </button>
                    <p class="text-center text-sm text-white/80 mt-6">
                        Already have an account? <a href="login.php" class="text-white font-bold hover:underline underline-offset-4">LOGIN</a>
                    </p>
                </div>
            </form>
        </div>

        <div class="w-full md:w-2/5 bg-white/5 backdrop-blur-md flex items-center justify-center p-12 border-t md:border-t-0 md:border-l border-white/10">
            <div class="text-center">
                <img src="https://img.freepik.com/free-vector/hand-drawn-stack-books-illustration_23-2149341898.jpg" 
                     alt="Book Illustration" 
                     class="w-full max-w-[280px] md:max-w-full h-auto drop-shadow-2xl rounded-3xl transform hover:scale-105 transition duration-700 mx-auto">
                <div class="mt-8">
                    <p class="text-white font-black text-2xl tracking-tighter italic">BOOKSTORE</p>
                    <div class="h-0.5 bg-white/30 w-12 mx-auto mt-2"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const roleSelect = document.getElementById('roleSelect');
        const sellerFields = document.getElementById('sellerFields');
        const inputs = sellerFields.querySelectorAll('input');

        roleSelect.addEventListener('change', function() {
            if (this.value === 'penjual') {
                sellerFields.classList.remove('hidden');
                inputs.forEach(input => input.required = true);
            } else {
                sellerFields.classList.add('hidden');
                inputs.forEach(input => input.required = false);
            }
        });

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