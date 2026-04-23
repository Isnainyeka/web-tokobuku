<?php
session_start();

// Debugging error style
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Pakai koneksi dari koneksi.php
include 'koneksi.php';

if (!isset($_GET['token'])) {
    $_SESSION['message'] = 'Token tidak valid!';
    header('Location: login.php');
    exit;
}

$token = $_GET['token'];

$stmt = $koneksi->prepare(
    "SELECT email, expires FROM password_reset WHERE token = ?"
);
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();
$reset = $result->fetch_assoc();

if (!$reset || strtotime($reset['expires']) < time()) {
    $_SESSION['message'] = 'Token telah kadaluarsa atau tidak valid!';
    header('Location: login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Set New Password - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
                <h1 class="text-3xl md:text-4xl font-black text-white tracking-widest uppercase italic drop-shadow-md">New Password</h1>
                <div class="h-1.5 bg-[#142C52] w-16 mt-2 rounded-full mx-auto md:mx-0"></div>
            </div>
            
            <?php if (isset($_SESSION['message'])): ?>
                <?php 
                    $isError = (strpos($_SESSION['message'], 'tidak valid') !== false || strpos($_SESSION['message'], 'kadaluarsa') !== false);
                    $bgClass = $isError ? 'bg-red-100 border-red-500 text-red-700' : 'bg-yellow-100 border-yellow-500 text-yellow-700';
                ?>
                <div class="<?= $bgClass ?> border-l-4 p-3 mb-6 text-sm font-medium">
                    <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
                </div>
            <?php endif; ?>

            <form action="updatepw.php" method="POST" onsubmit="return validatePasswords()" class="space-y-8">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div class="relative">
                    <input type="password" placeholder="New Password" id="password" name="new_password" required class="input-line"/>
                </div>

                <div class="relative">
                    <input type="password" placeholder="Confirm Password" id="confirmpassword" name="confirm_password" required class="input-line"/>
                </div>

                <div class="space-y-4 pt-4">
                    <button type="submit" 
                        class="w-full bg-[#142C52] hover:bg-white hover:text-[#142C52] text-white font-black py-4 rounded-2xl transition-all duration-500 shadow-xl tracking-widest uppercase text-sm">
                        Update Password
                    </button>

                    <div class="text-center">
                        <a href="login.php" class="text-sm text-white font-bold hover:underline underline-offset-4 decoration-2">
                            Cancel and Login?
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="hidden md:flex md:w-2/5 bg-white/10 backdrop-blur-3xl items-center justify-center p-12 border-l border-white/20 relative">
            <div class="text-center relative z-20">
                <img src="https://img.freepik.com/free-vector/hand-drawn-stack-books-illustration_23-2149341898.jpg" 
                     alt="Book Illustration" 
                     class="w-full max-w-[250px] h-auto drop-shadow-2xl rounded-3xl transform hover:scale-105 transition duration-700 mx-auto">
                <div class="mt-10 text-white">
                    <p class="font-black text-2xl tracking-tighter italic uppercase text-white">Secure Access</p>
                    <div class="h-0.5 bg-white/30 w-12 mx-auto mt-2 text-white"></div>
                    <p class="text-white/60 text-[10px] mt-4 uppercase tracking-[0.3em]">Bookstore Security System</p>
                </div>
            </div>
            <div class="absolute inset-0 bg-gradient-to-br from-white/10 to-transparent"></div>
        </div>

    </div>

    <script>
        function validatePasswords() {
            const pass = document.getElementById('password').value;
            const confirm = document.getElementById('confirmpassword').value;
            if (pass !== confirm) {
                alert('Password dan Konfirmasi tidak cocok!');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>