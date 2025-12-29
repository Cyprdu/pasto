<?php
session_start();
require_once 'db_connect.php';

// Vérification de sécurité : Si pas connecté, dehors !
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}

// Gestion de la déconnexion
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin_login.php");
    exit;
}

// --- RECUPERATION DES STATS (Pour les widgets du dashboard) ---

// 1. Nombre de messages non lus
$stmt = $pdo->query("SELECT COUNT(*) FROM messages WHERE est_lu = 0");
$nb_msg_non_lus = $stmt->fetchColumn();

// 2. Prochain camp (Date future)
$stmt = $pdo->query("SELECT COUNT(*) FROM camps WHERE date_debut >= CURDATE() AND supprime = 0");
$nb_camps_futurs = $stmt->fetchColumn();

// 3. Total des albums
$stmt = $pdo->query("SELECT COUNT(*) FROM albums WHERE supprime = 0");
$nb_albums = $stmt->fetchColumn();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - PaJe Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @font-face { font-family: 'InsatiableDisplay'; src: url('https://raw.githubusercontent.com/Cyprdu/PaJe/main/police/InsatiableDisplay-BoldCondensed.ttf') format('truetype'); font-weight: bold; }
        .font-display { font-family: 'InsatiableDisplay', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800">

    <nav class="bg-white shadow-md px-6 py-4 flex justify-between items-center sticky top-0 z-50">
        <div class="flex items-center gap-4">
            <h1 class="font-display text-3xl text-red-600">PaJe Dashboard</h1>
            <span class="bg-gray-100 text-gray-600 px-3 py-1 rounded-full text-sm">Bienvenue, <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
        </div>
        <div class="flex gap-4">
            <a href="index.php" target="_blank" class="text-gray-500 hover:text-red-600 flex items-center gap-2 transition">
                <i class="fas fa-external-link-alt"></i> Voir le site
            </a>
            <a href="?logout=true" class="bg-red-100 text-red-600 px-4 py-2 rounded-lg hover:bg-red-600 hover:text-white transition font-medium">
                <i class="fas fa-sign-out-alt mr-2"></i>Déconnexion
            </a>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-6 py-10">
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
                <div>
                    <p class="text-gray-500 font-medium mb-1">Messages non lus</p>
                    <h3 class="text-3xl font-bold text-gray-800"><?= $nb_msg_non_lus ?></h3>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 text-xl">
                    <i class="fas fa-envelope"></i>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
                <div>
                    <p class="text-gray-500 font-medium mb-1">Camps à venir</p>
                    <h3 class="text-3xl font-bold text-gray-800"><?= $nb_camps_futurs ?></h3>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center text-green-600 text-xl">
                    <i class="fas fa-campground"></i>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
                <div>
                    <p class="text-gray-500 font-medium mb-1">Albums photos</p>
                    <h3 class="text-3xl font-bold text-gray-800"><?= $nb_albums ?></h3>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center text-purple-600 text-xl">
                    <i class="fas fa-images"></i>
                </div>
            </div>
        </div>

        <h2 class="font-display text-4xl text-gray-800 mb-8">Gestion du site</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            
            <a href="gestion_camps_admin.php" class="group bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-xl transition transform hover:-translate-y-1 cursor-pointer border border-gray-100">
                <div class="h-2 bg-green-500 w-full"></div>
                <div class="p-8 text-center">
                    <div class="w-20 h-20 bg-green-50 rounded-full flex items-center justify-center text-green-600 text-3xl mx-auto mb-6 group-hover:scale-110 transition">
                        <i class="fas fa-campground"></i>
                    </div>
                    <h3 class="font-display text-2xl text-gray-800 mb-2">Gestion des Camps</h3>
                    <p class="text-gray-500 text-sm">Ajouter, modifier ou supprimer les camps, pèlerinages et retraites.</p>
                </div>
            </a>

            <a href="gestion_albums_admin.php" class="group bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-xl transition transform hover:-translate-y-1 cursor-pointer border border-gray-100">
                <div class="h-2 bg-purple-500 w-full"></div>
                <div class="p-8 text-center">
                    <div class="w-20 h-20 bg-purple-50 rounded-full flex items-center justify-center text-purple-600 text-3xl mx-auto mb-6 group-hover:scale-110 transition">
                        <i class="fas fa-camera"></i>
                    </div>
                    <h3 class="font-display text-2xl text-gray-800 mb-2">Gestion des Albums</h3>
                    <p class="text-gray-500 text-sm">Gérer les galeries photos, les liens Youtube et Google Drive.</p>
                </div>
            </a>

            <a href="gestion_message_admin.php" class="group bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-xl transition transform hover:-translate-y-1 cursor-pointer border border-gray-100">
                <div class="h-2 bg-blue-500 w-full"></div>
                <div class="p-8 text-center">
                    <div class="w-20 h-20 bg-blue-50 rounded-full flex items-center justify-center text-blue-600 text-3xl mx-auto mb-6 group-hover:scale-110 transition">
                        <i class="fas fa-envelope-open-text"></i>
                    </div>
                    <h3 class="font-display text-2xl text-gray-800 mb-2">Messagerie</h3>
                    <?php if($nb_msg_non_lus > 0): ?>
                        <span class="inline-block bg-red-100 text-red-600 text-xs font-bold px-2 py-1 rounded-full mb-2">
                            <?= $nb_msg_non_lus ?> nouveau(x)
                        </span>
                    <?php endif; ?>
                    <p class="text-gray-500 text-sm">Lire les messages reçus via le formulaire de contact.</p>
                </div>
            </a>

        </div>
    </div>

</body>
</html>