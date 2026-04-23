<?php
session_start();
include "../koneksi.php"; 

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pembeli') {
    header("Location: ../login.php");
    exit();
}

// Mengambil ID user yang sedang login dari session
$user_login_id = $_SESSION['id'] ?? 0; 

// 2. LOGIKA API
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'get_messages' && isset($_GET['userId'])) {
        $userId = mysqli_real_escape_string($koneksi, $_GET['userId']);
        
        // Update status jadi terbaca (is_read = 1)
        mysqli_query($koneksi, "UPDATE chats SET is_read = 1 WHERE sender_id = '$userId' AND receiver_id = '$user_login_id'");

        $query = "SELECT * FROM chats WHERE (sender_id = '$userId' AND receiver_id = '$user_login_id') 
                  OR (sender_id = '$user_login_id' AND receiver_id = '$userId') ORDER BY timestamp ASC";
        $result = mysqli_query($koneksi, $query);
        $messages = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $messages[] = $row;
        }
        header('Content-Type: application/json');
        echo json_encode($messages);
        exit;
    }

    if ($_GET['action'] == 'send_message' && isset($_POST['message'])) {
        $to = mysqli_real_escape_string($koneksi, $_POST['to_id']);
        $msg = mysqli_real_escape_string($koneksi, $_POST['message']);
        
        mysqli_query($koneksi, "INSERT INTO chats (sender_id, receiver_id, message, is_read) 
                                VALUES ('$user_login_id', '$to', '$msg', 0)");
        echo json_encode(['status' => 'success']);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Chat - BookStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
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

    <main class="flex-1 flex p-4 gap-4 overflow-hidden">
        
        <div class="w-80 bg-white rounded-3xl shadow-sm border border-slate-200 flex flex-col overflow-hidden">
            <div class="p-5 border-b">
                <h2 class="text-xl font-black text-slate-800 tracking-tight">Messages</h2>
            </div>
            
            <div class="flex-1 overflow-y-auto" id="contactList">
                <?php
                // AMBIL DAFTAR PENJUAL
                $queryUsers = "SELECT u.id, u.username, 
                              (SELECT message FROM chats WHERE (sender_id = u.id AND receiver_id = '$user_login_id') OR (sender_id = '$user_login_id' AND receiver_id = u.id) ORDER BY timestamp DESC LIMIT 1) as last_msg,
                              (SELECT COUNT(*) FROM chats WHERE sender_id = u.id AND receiver_id = '$user_login_id' AND is_read = 0) as unread_count,
                              (SELECT sender_id FROM chats WHERE (sender_id = u.id AND receiver_id = '$user_login_id') OR (sender_id = '$user_login_id' AND receiver_id = u.id) ORDER BY timestamp DESC LIMIT 1) as last_sender_id
                              FROM user u WHERE u.id != '$user_login_id' AND u.role = 'penjual'";
                
                $resUsers = mysqli_query($koneksi, $queryUsers);
                while($u = mysqli_fetch_assoc($resUsers)):
                    // Logika Perlu Balas: Jika ada pesan terakhir DAN pengirimnya bukan user yang login
                    $needReply = ($u['last_sender_id'] != $user_login_id && !empty($u['last_msg']));
                ?>
                <div onclick="openChat(<?= $u['id'] ?>, '<?= $u['username'] ?>')" 
                     id="user-<?= $u['id'] ?>"
                     class="contact-item p-4 mx-2 my-1 rounded-2xl cursor-pointer hover:bg-slate-50 flex items-center gap-3 transition-all relative <?= $needReply ? 'bg-orange-50/50' : '' ?>">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-100 to-indigo-200 flex items-center justify-center text-[#142C52] font-bold shadow-sm">
                        <?= strtoupper(substr($u['username'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-bold text-slate-800 truncate"><?= $u['username'] ?></h3>
                        <p class="text-xs <?= $u['unread_count'] > 0 ? 'text-[#142C52] font-bold' : 'text-slate-400' ?> truncate">
                            <?= ($u['last_msg']) ? $u['last_msg'] : 'Belum ada pesan' ?>
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <?php if($u['unread_count'] > 0): ?>
                            <div class="w-5 h-5 bg-[#142C52] text-white text-[10px] flex items-center justify-center rounded-lg font-bold"><?= $u['unread_count'] ?></div>
                        <?php endif; ?>
                        <?php if($needReply): ?>
                            <div class="w-2 h-2 bg-orange-500 rounded-full animate-pulse"></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="flex-1 bg-white rounded-3xl shadow-sm border border-slate-200 flex flex-col overflow-hidden">
            <div id="chatHeader" class="p-4 border-b flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#142C52] flex items-center justify-center text-white text-xl font-bold shadow-lg shadow-indigo-200" id="headerAvatar">?</div>
                <div>
                    <h2 class="font-black text-slate-800 tracking-tight" id="headerTitle">Pilih Penjual</h2>
                </div>
            </div>

            <div id="chatWindow" class="flex-1 overflow-y-auto p-6 flex flex-col space-y-6 bg-slate-50/50">
                <div class="flex h-full items-center justify-center text-slate-300 flex-col gap-4">
                    <i class="fa-solid fa-comments text-6xl"></i>
                    <p class="font-medium">Klik pada salah satu kontak penjual untuk melihat pesan</p>
                </div>
            </div>
            
            <div class="p-4 bg-white border-t flex items-center gap-3">
                <input type="text" id="msgInput" class="flex-1 bg-slate-100 p-4 rounded-2xl outline-none text-sm focus:ring-2 focus:ring-indigo-500 transition-all" placeholder="Tulis pesan anda...">
                <button onclick="sendChatMessage()" class="bg-[#142C52] hover:bg-indigo-700 text-white w-14 h-14 rounded-2xl flex items-center justify-center transition-all shadow-xl shadow-indigo-200 active:scale-95">
                    <i class="fa-solid fa-paper-plane text-lg"></i>
                </button>
            </div>
        </div>

    </main>

<script>
    let currentSelectedId = null;

    async function openChat(userId, username) {
        currentSelectedId = userId;
        document.getElementById('headerTitle').innerText = username;
        document.getElementById('headerAvatar').innerText = username.charAt(0).toUpperCase();
        
        document.querySelectorAll('.contact-item').forEach(el => el.classList.remove('bg-indigo-50', 'ring-1', 'ring-indigo-100'));
        const contactEl = document.getElementById('user-' + userId);
        contactEl.classList.add('bg-indigo-50', 'ring-1', 'ring-indigo-100');

        loadMessages();
    }

    async function loadMessages() {
        if(!currentSelectedId) return;
        const res = await fetch(`?action=get_messages&userId=${currentSelectedId}`);
        const messages = await res.json();
        
        const windowChat = document.getElementById('chatWindow');
        if(messages.length === 0) {
            windowChat.innerHTML = '<div class="text-center text-slate-400 text-sm mt-10 italic">Belum ada sejarah percakapan.</div>';
            return;
        }

        windowChat.innerHTML = messages.map(m => {
            const isMe = m.sender_id == <?= $user_login_id ?>;
            return `
            <div class="${isMe ? 'self-end' : 'self-start'} max-w-[75%]">
                <div class="p-4 rounded-3xl shadow-sm ${isMe ? 'bg-[#142C52] text-white rounded-tr-none' : 'bg-white text-slate-700 border border-slate-100 rounded-tl-none'}">
                    <p class="text-sm leading-relaxed">${m.message}</p>
                </div>
                <div class="flex items-center gap-2 mt-2 ${isMe ? 'justify-end' : 'justify-start'}">
                    <span class="text-[9px] text-slate-400 font-bold uppercase tracking-tighter">${new Date(m.timestamp).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
                    ${isMe ? 
                        `<span class="${m.is_read == 1 ? 'text-indigo-500' : 'text-slate-300'} text-[9px]">
                            <i class="fa-solid fa-check-double"></i>
                        </span>` : ''}
                </div>
            </div>
            `;
        }).join('');
        windowChat.scrollTop = windowChat.scrollHeight;
    }

async function sendChatMessage() {
    const input = document.getElementById('msgInput');
    const messageText = input.value.trim(); // Simpan teks pesan
    if(!messageText || !currentSelectedId) return;

    const formData = new FormData();
    formData.append('to_id', currentSelectedId);
    formData.append('message', messageText);

    await fetch('?action=send_message', {
        method: 'POST',
        body: formData
    });

    // Update teks di sidebar secara instan
    updateSidebarText(currentSelectedId, messageText);

    input.value = '';
    loadMessages();
}

    setInterval(loadMessages, 3000);

    document.getElementById('msgInput').addEventListener('keypress', (e) => {
        if(e.key === 'Enter') sendChatMessage();
    });

    function updateSidebarText(userId, newMsg) {
    const contactEl = document.getElementById('user-' + userId);
    if (contactEl) {
        // Cari elemen paragraf yang menampung pesan terakhir
        const msgPreview = contactEl.querySelector('p.text-xs');
        if (msgPreview) {
            msgPreview.innerText = newMsg;
            // Opsional: Hilangkan styling font-bold jika sebelumnya itu pesan unread
            msgPreview.classList.remove('text-[#142C52]', 'font-bold');
            msgPreview.classList.add('text-slate-400');
        }
        
        // Opsional: Hilangkan titik "Perlu Balas" karena admin baru saja membalas
        const orangeDot = contactEl.querySelector('.bg-orange-500');
        if (orangeDot) orangeDot.remove();
        
        // Opsional: Hilangkan background orange (need-reply highlight)
        contactEl.classList.remove('bg-orange-50/50');
    }
}

// --- LOGIKA AUTO-OPEN ROOM CHAT ---
window.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const idTujuan = urlParams.get('id_tujuan');

    if (idTujuan) {
        // Cari elemen kontak di sidebar yang ID-nya sesuai
        const targetContact = document.getElementById('user-' + idTujuan);
        if (targetContact) {
            // Ambil nama username dari elemen tersebut
            const username = targetContact.querySelector('h3').innerText;
            // Jalankan fungsi buka chat secara otomatis
            openChat(idTujuan, username);
            
            // Opsional: Scroll sidebar ke posisi kontak tersebut agar terlihat
            targetContact.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }
});
</script>
</body>
</html>