<?php
// header.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Détection de la page courante pour gérer les liens relatifs
$currentPage = basename($_SERVER['PHP_SELF']);
$isIndex = ($currentPage == 'index.php');

// Préfixe pour les liens d'ancres (si on n'est pas sur l'accueil, on ajoute index.php devant)
$anchorPrefix = $isIndex ? '' : 'index.php';

// Fonction pour gérer la classe active (optionnel, ici simplifié car on utilise surtout des ancres)
function getNavLinkClass($isActive) {
    return $isActive 
        ? 'text-red-600 font-medium' 
        : 'text-gray-700 hover:text-red-600 transition-colors duration-300 font-display';
}
?>

<nav class="bg-white shadow-lg fixed w-full top-0 z-50 transition-all duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            
            <a href="index.php" class="flex items-center cursor-pointer group">
                <h1 class="font-display text-2xl font-bold text-red-600 group-hover:scale-105 transition-transform">PaJe</h1>
            </a>

            <div class="hidden md:block">
                <div class="ml-10 flex items-baseline space-x-8">
                    <a href="<?= $anchorPrefix ?>#accueil" class="<?= getNavLinkClass(false) ?>">Accueil</a>
                    <a href="<?= $anchorPrefix ?>#qui-sommes-nous" class="<?= getNavLinkClass(false) ?>">Qui sommes-nous</a>
                    <a href="<?= $anchorPrefix ?>#camps" class="<?= getNavLinkClass(false) ?>">Nos camps</a>
                    <a href="<?= $anchorPrefix ?>#activites" class="<?= getNavLinkClass(false) ?>">Nos activités</a>
                    <a href="<?= $anchorPrefix ?>#photos" class="<?= getNavLinkClass(false) ?>">Photos</a>
                    <a href="<?= $anchorPrefix ?>#contact" class="<?= getNavLinkClass(false) ?>">Contact</a>

                    <?php if(isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true): ?>
                        <a href="dashboard_admin.php" class="bg-gray-800 text-white px-3 py-1 rounded hover:bg-black transition text-sm font-bold ml-4">
                            Dashboard
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="md:hidden">
                <button id="mobile-menu-btn" class="text-gray-700 hover:text-red-600 focus:outline-none p-2">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div id="mobile-menu" class="md:hidden hidden bg-white border-t absolute w-full shadow-xl">
        <div class="px-2 pt-2 pb-3 space-y-1">
            <a href="<?= $anchorPrefix ?>#accueil" class="block px-3 py-2 font-display text-gray-700 hover:text-red-600 hover:bg-gray-50 rounded-md">Accueil</a>
            <a href="<?= $anchorPrefix ?>#qui-sommes-nous" class="block px-3 py-2 font-display text-gray-700 hover:text-red-600 hover:bg-gray-50 rounded-md">Qui sommes-nous</a>
            <a href="<?= $anchorPrefix ?>#camps" class="block px-3 py-2 font-display text-gray-700 hover:text-red-600 hover:bg-gray-50 rounded-md">Nos camps</a>
            <a href="<?= $anchorPrefix ?>#activites" class="block px-3 py-2 font-display text-gray-700 hover:text-red-600 hover:bg-gray-50 rounded-md">Nos activités</a>
            <a href="<?= $anchorPrefix ?>#photos" class="block px-3 py-2 font-display text-gray-700 hover:text-red-600 hover:bg-gray-50 rounded-md">Photos</a>
            <a href="<?= $anchorPrefix ?>#contact" class="block px-3 py-2 font-display text-gray-700 hover:text-red-600 hover:bg-gray-50 rounded-md">Contact</a>
            
            <?php if(isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true): ?>
                <a href="dashboard_admin.php" class="block px-3 py-2 font-display text-white bg-gray-800 rounded-md mt-2">Dashboard Admin</a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Gestion du menu mobile et fermeture au clic sur un lien (pour effet one-page)
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('mobile-menu-btn');
            const menu = document.getElementById('mobile-menu');
            const links = menu.querySelectorAll('a');
            
            if(btn && menu) {
                btn.addEventListener('click', function() {
                    menu.classList.toggle('hidden');
                });
                
                // Fermer le menu quand on clique sur un lien
                links.forEach(link => {
                    link.addEventListener('click', () => {
                        menu.classList.add('hidden');
                    });
                });
            }
        });
    </script>
</nav>