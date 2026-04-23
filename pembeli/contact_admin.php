<?php
session_start();
include '../koneksi.php';

// Proteksi login
if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}

$id_user = $_SESSION['id'];

// Ambil data detail user dari database
$query_user = $koneksi->query("SELECT * FROM user WHERE id = '$id_user'");
$data = $query_user->fetch_assoc();

$nama_user = $data['username'] ?? 'User';
$email_user = $data['email'] ?? 'Belum diatur';
$telepon_user = $data['telepon'] ?? '-'; 
$alamat_user = $data['alamat'] ?? 'Alamat belum diisi di profil';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Admin - BookStore</title>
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
            <a href="chat.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
                <i class="fa-solid fa-comments text-xs"></i>Chat
            </a>
            <a href="report.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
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

<main class="flex-1 overflow-y-auto bg-slate-50 p-8">
        <div class="max-w-5xl mx-auto">
            <div class="mb-8">
                <div class="flex items-center gap-3 mb-2">
                    <span class="px-3 py-1 bg-blue-100 text-[#142C52] text-[10px] font-black uppercase tracking-widest rounded-full">Support Center</span>
                </div>
                <h1 class="text-3xl font-black italic tracking-tight uppercase text-[#142C52]">Hubungi Admin</h1>
                <p class="text-sm text-slate-500">Konfirmasi data profil kamu sebelum mengirim laporan, Naomi.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="space-y-4">
                    <div class="bg-white p-5 rounded-[2rem] shadow-sm border border-slate-100 hover:border-blue-200 transition">
                        <div class="flex items-center gap-4">
                            <div class="w-10 h-10 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center flex-shrink-0">
                                <i class="fa-solid fa-envelope text-sm"></i>
                            </div>
                            <div class="overflow-hidden">
                                <h3 class="font-bold text-xs text-slate-400 uppercase tracking-tighter">Email Terdaftar</h3>
                                <p class="text-[11px] text-[#142C52] font-bold truncate"><?= $email_user ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-[2rem] shadow-sm border border-slate-100 hover:border-green-200 transition">
                        <div class="flex items-center gap-4">
                            <div class="w-10 h-10 bg-green-50 text-green-600 rounded-2xl flex items-center justify-center flex-shrink-0">
                                <i class="fa-solid fa-phone text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-xs text-slate-400 uppercase tracking-tighter">Nomor Telepon</h3>
                                <p class="text-[11px] text-[#142C52] font-bold"><?= $telepon_user ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100 hover:border-orange-200 transition">
                        <div class="w-10 h-10 bg-orange-50 text-orange-600 rounded-2xl flex items-center justify-center mb-4">
                            <i class="fa-solid fa-location-dot text-sm"></i>
                        </div>
                        <h3 class="font-bold text-xs text-slate-400 uppercase tracking-tighter mb-1">Alamat Pengiriman</h3>
                        <p class="text-[11px] text-[#142C52] font-medium leading-relaxed italic">
                            "<?= $alamat_user ?>"
                        </p>
                        <div class="mt-3 pt-3 border-t border-dashed border-slate-100">
                            <a href="../profile.php" class="text-[9px] font-black text-orange-600 uppercase hover:underline">
                                Ubah Alamat <i class="fa-solid fa-chevron-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-slate-100 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-slate-50 rounded-bl-full -mr-16 -mt-16 transition-all"></div>

                        <form action="proses_contact.php" method="POST" class="relative z-10 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400 ml-2">ID Pelanggan</label>
                                    <div class="mt-2 px-5 py-3 bg-slate-50 rounded-xl text-xs font-bold text-slate-400 border border-slate-100">
                                        #USER-<?= str_pad($id_user, 4, '0', STR_PAD_LEFT) ?>
                                    </div>
                                </div>
                                <div>
                                    <label class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400 ml-2">Kategori Bantuan</label>
                                    <select name="subjek" required
                                            class="w-full mt-2 bg-slate-50 border-2 border-transparent px-5 py-3 rounded-xl text-xs font-bold focus:border-[#142C52] focus:bg-white transition outline-none">
                                        <option value="Akun">Masalah Akun & Login</option>
                                        <option value="Transaksi">Pembayaran & Refund</option>
                                        <option value="Pengiriman">Kendala Alamat & Kurir</option>
                                        <option value="Lainnya">Lain-lain</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400 ml-2">Pesan Pesan</label>
                                <textarea name="pesan" rows="6" placeholder="Halo Admin, saya mengalami kendala pada..." required
                                          class="w-full mt-2 bg-slate-50 border-2 border-transparent px-5 py-4 rounded-2xl text-xs font-medium focus:border-[#142C52] focus:bg-white transition outline-none resize-none"></textarea>
                            </div>

                            <button type="submit" 
                                    class="group w-full py-4 bg-[#142C52] text-white rounded-2xl text-xs font-black uppercase tracking-[0.25em] hover:bg-blue-700 transition-all shadow-xl active:scale-[0.97] flex items-center justify-center gap-3">
                                <span>Kirim Laporan</span>
                                <i class="fa-solid fa-paper-plane text-[10px] group-hover:translate-x-1 group-hover:-translate-y-1 transition-transform"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>