<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>About Us - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-slate-100 flex h-screen overflow-hidden text-slate-700">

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
    <a href="chat.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition text-sm">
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
    <a href="../about_us.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-white/10 border-l-4 border-white text-sm">
        <i class="fa-solid fa-user-gear text-xs"></i>About Us
    </a>
</nav>

        <div class="p-4 border-t border-white/10">
            <a href="../logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm hover:bg-red-500/10 hover:text-red-400 transition cursor-pointer">
                <i class="fa-solid fa-right-from-bracket"></i> Sign Out
            </a>
        </div>
    </aside>
    
    <main class="flex-1 bg-slate-50 min-h-screen p-8">
    <div class="max-w-4xl mx-auto mb-12 text-center">
        <h1 class="text-4xl font-black text-[#142C52] uppercase tracking-tighter mb-4 italic">
            About <span class="text-blue-500">Us</span>
        </h1>
        <div class="h-1.5 bg-[#142C52] w-20 mx-auto rounded-full mb-6"></div>
        <p class="text-slate-600 leading-relaxed font-medium">
            Selamat datang di <span class="font-bold text-[#142C52]">BookStore</span>. Kami adalah platform literasi digital yang menghubungkan pembaca dengan koleksi buku terbaik dari berbagai genre. 
            Misi kami adalah memberikan pengalaman belanja buku yang mudah, cepat, dan terpercaya.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto mb-16">
        <div class="bg-white p-8 rounded-[30px] border border-slate-100 shadow-sm text-center transform hover:scale-105 transition duration-500">
            <div class="w-14 h-14 bg-blue-50 rounded-2xl flex items-center justify-center text-[#142C52] mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-book-open"></i>
            </div>
            <h3 class="text-2xl font-black text-[#142C52]">1000+</h3>
            <p class="text-[10px] text-slate-400 font-black uppercase tracking-widest">Koleksi Buku</p>
        </div>

        <div class="bg-white p-8 rounded-[30px] border border-slate-100 shadow-sm text-center transform hover:scale-105 transition duration-500">
            <div class="w-14 h-14 bg-green-50 rounded-2xl flex items-center justify-center text-green-600 mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-users"></i>
            </div>
            <h3 class="text-2xl font-black text-[#142C52]">500+</h3>
            <p class="text-[10px] text-slate-400 font-black uppercase tracking-widest">Pengguna Aktif</p>
        </div>

        <div class="bg-white p-8 rounded-[30px] border border-slate-100 shadow-sm text-center transform hover:scale-105 transition duration-500">
            <div class="w-14 h-14 bg-red-50 rounded-2xl flex items-center justify-center text-red-500 mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-star"></i>
            </div>
            <h3 class="text-2xl font-black text-[#142C52]">4.8</h3>
            <p class="text-[10px] text-slate-400 font-black uppercase tracking-widest">Rating Layanan</p>
        </div>
    </div>

    <div class="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-8">
        <div class="bg-[#142C52] p-10 rounded-[40px] text-white shadow-xl relative overflow-hidden">
            <i class="fa-solid fa-rocket absolute -right-4 -bottom-4 text-8xl opacity-10"></i>
            <h2 class="text-xl font-black uppercase italic mb-4 tracking-wider">Visi Kami</h2>
            <p class="text-sm leading-relaxed text-blue-100/80">
                Menjadi toko buku digital nomor satu yang menginspirasi kecerdasan bangsa melalui akses bacaan yang inklusif dan berkualitas tinggi bagi semua kalangan.
            </p>
        </div>

        <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm relative overflow-hidden">
            <i class="fa-solid fa-bullseye absolute -right-4 -bottom-4 text-8xl text-slate-100"></i>
            <h2 class="text-xl font-black uppercase italic mb-4 tracking-wider text-[#142C52]">Misi Kami</h2>
            <ul class="text-sm space-y-3 text-slate-600">
                <li class="flex items-center gap-3">
                    <i class="fa-solid fa-check text-blue-500"></i> Menyediakan platform transaksi yang aman dan transparan.
                </li>
                <li class="flex items-center gap-3">
                    <i class="fa-solid fa-check text-blue-500"></i> Mendukung penulis lokal untuk mempublikasikan karyanya.
                </li>
                <li class="flex items-center gap-3">
                    <i class="fa-solid fa-check text-blue-500"></i> Memberikan layanan pelanggan yang responsif dan solutif.
                </li>
            </ul>
        </div>
    </div>
</main>
</body>
</html>