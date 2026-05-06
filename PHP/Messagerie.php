<?php
session_start();
require 'db.php';

// 1. Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    if (isset($_GET['api'])) { 
        header('Content-Type: application/json'); 
        echo json_encode(['error' => 'Non connecté']); 
        exit(); 
    }
    header('Location: login.php');
    exit();
}

$currentUserId    = $_SESSION['user_id'];
$currentUserEmail = $_SESSION['user_email'] ?? 'Utilisateur inconnu';

// 2. GESTION DE L'API (Requêtes AJAX)
if (isset($_GET['api'])) {
    header('Content-Type: application/json');
    $action = $_GET['api'];

    if ($action === 'get_messages') {
        $groupId = (int)($_GET['group_id'] ?? 0);
        $lastId  = (int)($_GET['last_id']  ?? 0);
        $check = $pdo->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
        $check->execute([$groupId, $currentUserId]);
        if (!$check->fetch()) { echo json_encode(['messages' => [], 'allowed' => false]); exit(); }

        $stmt = $pdo->prepare("SELECT m.id, m.contenu AS content, m.date_envoi AS created_at, u.email
            FROM messages m JOIN users u ON m.expediteur_id = u.id
            WHERE m.group_id = ? AND m.id > ? 
            ORDER BY m.date_envoi ASC LIMIT 50");
        $stmt->execute([$groupId, $lastId]);
        echo json_encode(['messages' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'allowed' => true]);
        exit();
    }

    if ($action === 'send_message' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $content = htmlspecialchars(trim($data['content'] ?? ''));
        $groupId = (int)($data['group_id'] ?? 0);
        if ($content !== '' && $groupId > 0) {
            $pdo->prepare("INSERT INTO messages (expediteur_id, contenu, group_id) VALUES (?, ?, ?)")
                ->execute([$currentUserId, $content, $groupId]);
            echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
        }
        exit();
    }

    if ($action === 'create_group' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $nom  = htmlspecialchars(trim($data['nom'] ?? ''));
        if ($nom !== '') {
            $pdo->prepare("INSERT INTO chat_groups (nom, createur_id) VALUES (?, ?)")->execute([$nom, $currentUserId]);
            $newId = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)")->execute([$newId, $currentUserId]);
            echo json_encode(['ok' => true]);
        }
        exit();
    }

    if (($action === 'join_group' || $action === 'leave_group') && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        if ($action === 'join_group') $pdo->prepare("INSERT IGNORE INTO group_members (group_id, user_id) VALUES (?, ?)")->execute([(int)$data['group_id'], $currentUserId]);
        else $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?")->execute([(int)$data['group_id'], $currentUserId]);
        echo json_encode(['ok' => true]);
        exit();
    }
}

// 3. CHARGEMENT INITIAL
$allGroups = $pdo->query("SELECT g.*, COUNT(gm.user_id) AS nb_membres FROM chat_groups g LEFT JOIN group_members gm ON gm.group_id = g.id GROUP BY g.id ORDER BY g.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$myIdsStmt = $pdo->prepare("SELECT group_id FROM group_members WHERE user_id = ?");
$myIdsStmt->execute([$currentUserId]);
$myGroupIds = array_column($myIdsStmt->fetchAll(), 'group_id');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberEDU - Messagerie</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="Style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .main-height { height: calc(100vh - 180px); }
        #messages-box { height: 100%; overflow-y: auto; display: flex; flex-direction: column; gap: 1rem; padding-right: 10px; }
        .bubble-me { background: #4F46E5; color: white; align-self: flex-end; border-radius: 1.2rem 1.2rem 0 1.2rem; }
        .bubble-other { background: #F1F5F9; color: #1E293B; align-self: flex-start; border-radius: 1.2rem 1.2rem 1.2rem 0; border: 1px solid #E2E8F0; }
        .active-group { border-left: 4px solid #4F46E5; background-color: #F8FAFC; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 flex flex-col min-h-screen">

    <!-- HEADER (Identique à Accueil) -->
    <header class="bg-blue-700 text-white shadow-lg z-20">
        <div class="container mx-auto px-6 py-4 flex flex-col md:flex-row justify-between items-center gap-4">
            <img src="../Image/logo.png" alt="Logo CyberEDU" class="h-10">
            <nav>
                <ul class="flex gap-6 text-sm font-medium">
                    <li><a href="Acceuil.php" class="hover:text-blue-200 transition">Accueil</a></li>
                    <li><a href="Cantine.php" class="hover:text-blue-200 transition">Cantine</a></li>
                    <li><a href="Dashboard.php" class="hover:text-blue-200 transition">Dashboard</a></li>
                    <li><a href="Messagerie.php" class="hover:text-blue-200 transition font-bold border-b-2 border-white">Messagerie</a></li>
                    <li><a href="Admin.php" class="hover:text-blue-200 transition">Admin</a></li>
                </ul>
            </nav>
            <div class="w-full md:w-64 relative">
                <input type="search" placeholder="Rechercher un groupe..." 
                       class="w-full bg-blue-800/50 border border-blue-400 text-white placeholder-blue-200 text-sm rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-white/50 transition">
                <i class="fa-solid fa-magnifying-glass absolute right-3 top-2.5 text-blue-200"></i>
            </div>
        </div>
    </header>

    <main class="flex-grow container mx-auto max-w-7xl py-8 px-6">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 main-height">
            
            <!-- SIDEBAR GROUPES -->
            <aside class="lg:col-span-1 bg-white rounded-2xl shadow-sm border border-slate-200 flex flex-col overflow-hidden">
                <div class="p-4 border-b flex justify-between items-center bg-slate-50">
                    <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider">Mes Groupes</h2>
                    <button onclick="openModal()" class="text-blue-600 hover:bg-blue-100 h-8 w-8 rounded-full transition">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                </div>
                <div class="flex-grow overflow-y-auto p-2 space-y-1">
                    <?php foreach($allGroups as $g): $isMember = in_array($g['id'], $myGroupIds); ?>
                    <div class="p-3 rounded-xl cursor-pointer hover:bg-slate-50 transition flex items-center gap-3 <?= !$isMember ? 'opacity-50' : '' ?>"
                         data-id="<?= $g['id'] ?>" data-name="<?= htmlspecialchars($g['nom']) ?>" data-member="<?= $isMember ? '1' : '0' ?>" onclick="selectGroup(this)">
                        <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">
                            <i class="fa-solid <?= $isMember ? 'fa-users' : 'fa-lock' ?>"></i>
                        </div>
                        <div class="overflow-hidden">
                            <p class="font-bold text-sm truncate"><?= htmlspecialchars($g['nom']) ?></p>
                            <p class="text-[10px] text-slate-500"><?= $g['nb_membres'] ?> membres</p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </aside>

            <!-- ZONE DE CHAT -->
            <section class="lg:col-span-3 bg-white rounded-2xl shadow-sm border border-slate-200 flex flex-col overflow-hidden">
                <div id="welcome-screen" class="flex-1 flex flex-col items-center justify-center text-slate-400">
                    <i class="fa-solid fa-comments text-6xl mb-4 opacity-10"></i>
                    <p class="font-medium">Sélectionnez une discussion pour commencer</p>
                </div>

                <div id="chat-content" class="hidden flex-1 flex flex-col overflow-hidden">
                    <!-- Header Chat -->
                    <div class="p-4 bg-white border-b flex justify-between items-center">
                        <div>
                            <h2 id="active-group-name" class="font-bold text-slate-800">Groupe</h2>
                            <p class="text-[10px] text-green-500 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> Discussion active
                            </p>
                        </div>
                        <button id="btn-join-leave" onclick="toggleMembership()" class="text-xs font-bold px-4 py-2 rounded-lg transition"></button>
                    </div>

                    <!-- Messages -->
                    <div id="messages-box" class="p-6"></div>

                    <!-- Saisie -->
                    <div class="p-4 border-t bg-slate-50">
                        <div id="member-input" class="flex gap-2">
                            <input type="text" id="msg-input" placeholder="Votre message..." 
                                   class="flex-1 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            <button onclick="sendMessage()" class="bg-blue-600 text-white px-5 rounded-xl hover:bg-blue-700 transition">
                                <i class="fa-solid fa-paper-plane"></i>
                            </button>
                        </div>
                        <div id="non-member-msg" class="hidden text-center py-2 text-sm text-slate-500 italic">
                            Rejoignez le groupe pour participer à la conversation.
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- FOOTER (Identique à Accueil) -->
    <footer class="bg-slate-700 text-slate-300 py-4 text-center mt-auto">
        <p class="text-xs">&copy; <?= date("Y"); ?> Justradamus - Tous droits réservés.</p>
    </footer>

    <!-- MODAL CRÉATION -->
    <div id="modal-create" class="fixed inset-0 bg-slate-900/60 hidden z-50 flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl w-full max-w-sm p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Nouveau groupe</h3>
            <input type="text" id="new-group-name" placeholder="Nom du groupe..." class="w-full border rounded-xl p-3 text-sm mb-4 outline-none focus:ring-2 focus:ring-blue-500">
            <div class="flex gap-2 justify-end">
                <button onclick="closeModal()" class="px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700">Annuler</button>
                <button onclick="submitNewGroup()" class="px-5 py-2 bg-blue-600 text-white rounded-lg font-bold text-sm hover:bg-blue-700">Créer</button>
            </div>
        </div>
    </div>

    <script>
        const MY_EMAIL = <?= json_encode($currentUserEmail) ?>;
        let activeGroupId = null, isMemberOfActive = false, lastMsgId = 0, pollTimer = null;

        function selectGroup(el) {
            document.querySelectorAll('[data-id]').forEach(i => i.classList.remove('active-group'));
            el.classList.add('active-group');
            activeGroupId = el.dataset.id;
            isMemberOfActive = el.dataset.member === '1';
            lastMsgId = 0;
            document.getElementById('welcome-screen').classList.add('hidden');
            document.getElementById('chat-content').classList.remove('hidden');
            document.getElementById('active-group-name').textContent = el.dataset.name;
            updateUI();
            loadMessages(true);
            if(pollTimer) clearInterval(pollTimer);
            pollTimer = setInterval(() => loadMessages(false), 3000);
        }

        function updateUI() {
            const btn = document.getElementById('btn-join-leave');
            const input = document.getElementById('member-input');
            const msg = document.getElementById('non-member-msg');
            btn.innerHTML = isMemberOfActive ? '<i class="fa-solid fa-right-from-bracket mr-2"></i>Quitter' : '<i class="fa-solid fa-user-plus mr-2"></i>Rejoindre';
            btn.className = isMemberOfActive ? "text-red-500 text-xs font-bold hover:bg-red-50 px-3 py-2 rounded-lg" : "bg-blue-600 text-white text-xs font-bold px-4 py-2 rounded-lg";
            input.classList.toggle('hidden', !isMemberOfActive);
            msg.classList.toggle('hidden', isMemberOfActive);
        }

        async function loadMessages(isInitial) {
            if(!activeGroupId) return;
            const box = document.getElementById('messages-box');
            try {
                const res = await fetch(`?api=get_messages&group_id=${activeGroupId}&last_id=${lastMsgId}`);
                const data = await res.json();
                if(isInitial) box.innerHTML = '';
                data.messages.forEach(msg => {
                    const isMe = msg.email === MY_EMAIL;
                    const div = document.createElement('div');
                    div.className = `p-4 max-w-[75%] shadow-sm ${isMe ? 'bubble-me' : 'bubble-other'}`;
                    div.innerHTML = `<p class="text-[10px] mb-1 font-bold opacity-70">${isMe ? 'Moi' : msg.email}</p><p class="text-sm">${msg.content}</p>`;
                    box.appendChild(div);
                    lastMsgId = Math.max(lastMsgId, msg.id);
                });
                if(data.messages.length > 0) box.scrollTop = box.scrollHeight;
            } catch(e) {}
        }

        async function sendMessage() {
            const input = document.getElementById('msg-input');
            const content = input.value.trim();
            if(!content) return;
            input.value = '';
            await fetch('?api=send_message', { method: 'POST', body: JSON.stringify({ group_id: activeGroupId, content }) });
            loadMessages(false);
        }

        async function toggleMembership() {
            const action = isMemberOfActive ? 'leave_group' : 'join_group';
            await fetch(`?api=${action}`, { method: 'POST', body: JSON.stringify({ group_id: activeGroupId }) });
            location.reload();
        }

        function openModal() { document.getElementById('modal-create').classList.remove('hidden'); }
        function closeModal() { document.getElementById('modal-create').classList.add('hidden'); }
        async function submitNewGroup() {
            const nom = document.getElementById('new-group-name').value;
            await fetch('?api=create_group', { method: 'POST', body: JSON.stringify({ nom }) });
            location.reload();
        }
    </script>
</body>
</html>