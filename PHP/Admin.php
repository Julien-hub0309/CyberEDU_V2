<?php
session_start();
require 'db.php'; 

// 1. Sécurité : redirection si non connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 2. Vérification du rôle admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: Acceuil.php?error=access_denied');
    exit("Accès refusé.");
}

// 3. Logique CRUD Utilisateurs
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // AJOUTER
    if (isset($_POST['add_user'])) {
        $stmt = $pdo->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, 'user')");
        $password_default = password_hash('123', PASSWORD_DEFAULT);
        $stmt->execute([$_POST['username'], $_POST['email'], $password_default]);
    }
    
    // MODIFIER
    if (isset($_POST['update_user'])) {
        $stmt = $pdo->prepare("UPDATE users SET nom = ?, email = ? WHERE id = ?");
        $stmt->execute([$_POST['username'], $_POST['email'], $_POST['id']]);
    }
    
    // SUPPRIMER
    if (isset($_POST['delete_user'])) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$_POST['id']]);
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 4. Récupération des utilisateurs
$users = $pdo->query("SELECT id, nom, email, role FROM users ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberEDU - Administration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../Module/Style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="bg-slate-100 text-slate-800 flex flex-col min-h-screen">

    <!-- HEADER (Identique à acceuil.php) -->
    <header class="bg-blue-700 text-white shadow-lg z-20">
        <div class="container mx-auto px-6 py-4 flex flex-col md:flex-row justify-between items-center gap-4">
            <img src="../Image/logo.png" alt="Logo CyberEDU" class="logo">
            <nav>
                <ul class="flex gap-6 text-sm font-medium">
                    <li><a href="Acceuil.php" class="hover:text-blue-200 transition">Accueil</a></li>
                    <li><a href="Cantine.php" class="hover:text-blue-200 transition">Cantine</a></li>
                    <li><a href="Dashboard.php" class="hover:text-blue-200 transition">Dashboard</a></li>
                    <li><a href="Messagerie.php" class="hover:text-blue-200 transition">Messagerie</a></li>
                    <li><a href="Admin.php" class="hover:text-blue-200 transition font-bold border-b-2 border-white">Admin</a></li>
                </ul>
            </nav>
            <div class="w-full md:w-64 relative text-slate-800">
                <div class="bg-blue-800/50 border border-blue-400 text-white text-xs rounded-lg px-4 py-2">
                    <i class="fa-solid fa-user-shield mr-2"></i> Mode Administrateur
                </div>
            </div>
        </div>
    </header>

    <main class="flex-grow py-10 px-6">
        <div class="container mx-auto max-w-6xl">
            
            <h1 class="text-3xl font-bold text-slate-700 mb-8 flex items-center gap-3">
                <i class="fa-solid fa-users-gear text-blue-600"></i> Gestion des Utilisateurs
            </h1>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
                
                <!-- Section Formulaire d'ajout (Style carte latérale) -->
                <section class="lg:col-span-1 bg-white border border-slate-200 rounded-2xl shadow-sm p-6 self-start">
                    <h2 class="text-lg font-bold text-slate-700 mb-6 underline decoration-blue-500">Ajouter un membre</h2>
                    
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold mb-1">Nom d'utilisateur</label>
                            <input type="text" name="username" placeholder="Ex: Jean Dupont" 
                                   class="w-full border border-slate-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500 outline-none transition" required>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">Adresse Email</label>
                            <input type="email" name="email" placeholder="email@cyberedu.fr" 
                                   class="w-full border border-slate-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500 outline-none transition" required>
                        </div>
                        <p class="text-[10px] text-slate-400 italic mt-2">Le mot de passe par défaut sera '123'.</p>
                        <button type="submit" name="add_user" 
                                class="w-full bg-blue-600 text-white font-bold py-2 rounded-lg hover:bg-blue-700 transition shadow-md flex items-center justify-center gap-2">
                            <i class="fa-solid fa-user-plus"></i> Créer le compte
                        </button>
                    </form>
                </section>

                <!-- Section Liste des utilisateurs (Style tableau Dashboard) -->
                <section class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-slate-100 bg-slate-50/50">
                        <h2 class="text-lg font-bold text-slate-700">Utilisateurs enregistrés</h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 text-xs uppercase">
                                    <th class="px-6 py-4 font-semibold">ID / Nom</th>
                                    <th class="px-6 py-4 font-semibold">Email</th>
                                    <th class="px-6 py-4 font-semibold text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($users as $u): ?>
                                <tr class="hover:bg-slate-50/80 transition">
                                    <form method="POST">
                                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                        <td class="px-6 py-4">
                                            <div class="flex flex-col">
                                                <span class="text-[10px] font-bold text-blue-600">#<?= $u['id'] ?></span>
                                                <input type="text" name="username" value="<?= htmlspecialchars($u['nom']) ?>" 
                                                       class="text-sm font-medium bg-transparent border-b border-transparent focus:border-blue-400 outline-none">
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <input type="email" name="email" value="<?= htmlspecialchars($u['email']) ?>" 
                                                   class="w-full bg-transparent border-b border-transparent focus:border-blue-400 outline-none">
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex gap-2 justify-center">
                                                <button type="submit" name="update_user" title="Modifier"
                                                        class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                                    <i class="fa-solid fa-floppy-disk"></i>
                                                </button>
                                                <button type="submit" name="delete_user" onclick="return confirm('Supprimer cet utilisateur ?')" title="Supprimer"
                                                        class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </form>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            </div>
        </div>
    </main>

    <!-- FOOTER (Identique à acceuil.php) -->
    <footer class="bg-slate-700 text-slate-300 py-4 text-center mt-auto">
        <p class="text-xs">&copy; <?= date("Y"); ?> Justradamus - Tous droits réservés.</p>
    </footer>

</body>
</html>