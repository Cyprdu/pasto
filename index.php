<?php
// index.php
session_start();
require_once 'db_connect.php';

// --- FONCTIONS UTILITAIRES ---
function formatDateFr($dateStr) {
    setlocale(LC_TIME, 'fr_FR.UTF8', 'fra');
    $date = new DateTime($dateStr);
    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
    return $formatter->format($date);
}

// --- LOGIQUE BACKEND ---

// 1. Traitement du formulaire de contact
$msg_sent = false;
$msg_error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['contact_submit'])) {
    $nom = htmlspecialchars($_POST['name']);
    $email = htmlspecialchars($_POST['email']);
    $sujet = htmlspecialchars($_POST['subject']);
    $message = htmlspecialchars($_POST['message']);

    if (!empty($nom) && !empty($email) && !empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO messages (nom_complet, email, sujet, message) VALUES (?, ?, ?, ?)");
        if($stmt->execute([$nom, $email, $sujet, $message])) {
            $msg_sent = true;
            // Redirection vers l'ancre contact pour voir le message de succès
            // On utilise du JS pour éviter le rechargement brutal si possible, mais ici redirection PHP propre
            // header("Location: index.php#contact"); 
            // Note: Si on redirige, on perd la variable $msg_sent sauf si on passe par session ou param GET.
            // Pour simplifier ici, on laisse le POST se terminer et on affiche le succès.
        } else {
            $msg_error = "Erreur lors de l'enregistrement.";
        }
    }
}

// 2. Récupérer le prochain événement
$stmt = $pdo->prepare("SELECT * FROM camps WHERE supprime = 0 AND date_debut >= CURDATE() ORDER BY date_debut ASC LIMIT 1");
$stmt->execute();
$nextEvent = $stmt->fetch();

// 3. Compteurs
$counters = [1 => 0, 2 => 0, 3 => 0];
$sqlCounters = "SELECT category_id, COUNT(*) as total FROM camp_category cc JOIN camps c ON c.id = cc.camp_id WHERE c.supprime = 0 AND c.date_debut >= CURDATE() GROUP BY category_id";
$stmt = $pdo->query($sqlCounters);
while ($row = $stmt->fetch()) { $counters[$row['category_id']] = $row['total']; }

// 4. Albums
$stmt = $pdo->prepare("SELECT * FROM albums WHERE supprime = 0 ORDER BY created_at DESC LIMIT 3");
$stmt->execute();
$albums = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth"> <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PaJe - Pastorale des Jeunes</title>
    <link rel="icon" type="image/png" href="https://github.com/Cyprdu/PaJe/blob/main/img/favico.png?raw=true">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Polices et Styles Globaux */
        @font-face { font-family: 'InsatiableDisplay'; src: url('https://raw.githubusercontent.com/Cyprdu/PaJe/main/police/InsatiableDisplay-BoldCondensed.ttf') format('truetype'); font-weight: bold; }
        @font-face { font-family: 'RobotoMedium'; src: url('https://raw.githubusercontent.com/Cyprdu/PaJe/main/police/Roboto-Medium.ttf') format('truetype'); font-weight: 500; }
        @font-face { font-family: 'RobotoRegular'; src: url('https://raw.githubusercontent.com/Cyprdu/PaJe/main/police/Roboto-Regular.ttf') format('truetype'); font-weight: 400; }
        
        .font-display { font-family: 'InsatiableDisplay', sans-serif; }
        .font-regular { font-family: 'RobotoRegular', sans-serif; }
        
        /* Force Smooth Scroll pour tous les navigateurs */
        html { scroll-behavior: smooth; }
        
        .hero-gradient {
            background: linear-gradient(135deg, rgba(220, 38, 38, 0.4) 0%, rgba(153, 27, 27, 0.4) 100%), url('https://github.com/Cyprdu/PaJe/raw/refs/heads/main/img/2025-08-22_17-06-05_328.heic');
            background-attachment: fixed; background-repeat: no-repeat; background-size: cover; background-position: center;
        }
        @media (max-width: 768px) { .hero-gradient { background-attachment: scroll; } }
        
        .card-hover { transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .card-hover:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
        .activity-card { background: linear-gradient(145deg, #f8fafc, #e2e8f0); border: 1px solid rgba(255, 255, 255, 0.2); }
        
        /* Animations (Fade in Up) */
        .fade-in-up { opacity: 0; transform: translateY(30px); transition: opacity 0.8s ease, transform 0.8s ease; }
        .fade-in-up.visible { opacity: 1; transform: translateY(0); }
        
        /* Modales */
        .video-modal, .registration-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1000; display: none; }
        .video-modal { background: rgba(0, 0, 0, 0.85); align-items: center; justify-content: center; }
        .registration-overlay { background: white; flex-direction: column; }
        .registration-iframe { flex: 1; border: none; width: 100%; }

        /* SVG Icons Animations */
        .telescope-scope { transition: transform 0.8s ease-in-out; }
        .btn-with-telescope:hover .telescope-scope { transform: rotate(-15deg); }
        .clap-icon svg { overflow: visible; }
        .btn-with-clap:hover .clap-main { animation: clap-rotate 0.8s ease-in-out; }
        @keyframes clap-rotate { 0% { transform: rotate(0deg); } 25% { transform: rotate(-10deg); } 50% { transform: rotate(-10deg); } 100% { transform: rotate(0deg); } }
    </style>
</head>
<body class="font-regular text-gray-800">

    <?php include 'header.php'; ?>

    <section id="accueil" class="hero-gradient min-h-screen flex items-center justify-center text-white pt-16">
        <div class="max-w-4xl mx-auto text-center px-4">
            <h1 class="font-display text-6xl md:text-8xl font-bold mb-6 drop-shadow-lg">PaJe</h1>
            <h2 class="font-medium text-2xl md:text-3xl mb-8 drop-shadow-md">Pastorale des Jeunes</h2>
            <p class="font-regular text-xl md:text-2xl mb-12 max-w-3xl mx-auto leading-relaxed drop-shadow-md">
                Viens vivre des moments inoubliables de foi, de partage et d'amitié avec d'autres jeunes de ton âge
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="#camps" class="btn-with-telescope bg-white text-red-600 font-display px-8 py-4 rounded-full hover:bg-gray-100 transition-colors text-lg inline-flex items-center justify-center gap-2 shadow-lg">
                    <span>Découvrir nos camps</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="telescope-scope"><circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-2.12 2.12"/><path d="m14.12 14.12 2.12 2.12"/><path d="m9.88 14.12-2.12 2.12"/><path d="m7.76 7.76 2.12 2.12"/></svg>
                </a>
                <a href="#qui-sommes-nous" class="border-2 border-white text-white font-display px-8 py-4 rounded-full hover:bg-white hover:text-red-600 transition-colors text-lg inline-flex items-center justify-center gap-2 shadow-lg">
                    <span>En savoir plus</span>
                </a>
            </div>
        </div>
    </section>

    <section id="qui-sommes-nous" class="py-24 bg-gray-50">
        <div class="max-w-6xl mx-auto px-4">
            <div class="text-center mb-16 fade-in-up">
                <h2 class="font-display text-5xl font-bold text-gray-800 mb-6">Qui sommes-nous ?</h2>
                <div class="w-24 h-1 bg-red-600 mx-auto mb-8"></div>
            </div>
            
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <div class="fade-in-up">
                    <h3 class="font-display text-2xl text-red-600 mb-6">La Pastorale des Jeunes et des vocations</h3>
                    <p class="font-regular text-lg text-gray-700 mb-6 leading-relaxed">
                        La PaJe est la Pastorale des Jeunes et des vocations du Diocèse de Belley-Ars. Notre mission est d'accompagner les jeunes de 6-35 ans dans leur découverte et leur approfondissement de la foi chrétienne.
                    </p>
                    <p class="font-regular text-lg text-gray-700 mb-6 leading-relaxed">
                        À travers nos camps, week-ends et journées de retraite, nous proposons aux jeunes de vivre des expériences authentiques de rencontre avec le Christ, dans un climat de joie, de fraternité et de partage.
                    </p>
                    <a href="qui_sommes_nous.php" class="inline-block bg-white border border-red-600 text-red-600 font-bold py-2 px-6 rounded-full hover:bg-red-600 hover:text-white transition-colors">
                        En savoir +
                    </a>
                </div>
                <div class="bg-white rounded-2xl p-8 shadow-lg fade-in-up">
                    <h4 class="font-medium text-xl text-red-600 mb-4">Nos valeurs</h4>
                    <ul class="space-y-3">
                        <li class="flex items-center text-gray-700"><span class="w-2 h-2 bg-red-600 rounded-full mr-3"></span>Accueil et bienveillance</li>
                        <li class="flex items-center text-gray-700"><span class="w-2 h-2 bg-red-600 rounded-full mr-3"></span>Fraternité et partage</li>
                        <li class="flex items-center text-gray-700"><span class="w-2 h-2 bg-red-600 rounded-full mr-3"></span>Découverte de la foi</li>
                        <li class="flex items-center text-gray-700"><span class="w-2 h-2 bg-red-600 rounded-full mr-3"></span>Joie et épanouissement</li>
                    </ul>
                </div>
            </div>

            <div class="mt-24 fade-in-up">
                <div class="text-center mb-12">
                    <h3 class="font-display text-3xl font-bold text-gray-800 mb-4">Notre prochain événement</h3>
                    <div class="w-24 h-1 bg-red-600 mx-auto"></div>
                </div>
                
                <div class="max-w-5xl mx-auto">
                    <?php if($nextEvent): ?>
                        <div class="bg-gradient-to-r from-red-50 to-red-100 rounded-2xl p-8 shadow-lg border border-red-200">
                            <div class="grid md:grid-cols-2 gap-8 items-center">
                                <div>
                                    <div class="flex items-center gap-3 mb-4">
                                        <span class="bg-red-600 text-white px-4 py-2 rounded-full text-sm font-medium">
                                            <?= $nextEvent['age_min'] . '-' . $nextEvent['age_max'] ?> ans
                                        </span>
                                        <span class="bg-white text-red-600 px-4 py-2 rounded-full text-sm font-medium border border-red-200">
                                            <?= formatdateFr($nextEvent['date_debut']) ?>
                                        </span>
                                    </div>
                                    <h4 class="font-display text-3xl text-gray-800 mb-3"><?= htmlspecialchars($nextEvent['titre']) ?></h4>
                                    <p class="text-red-600 font-medium mb-4 flex items-center gap-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <?= htmlspecialchars($nextEvent['adresse']) ?>
                                    </p>
                                    <p class="font-regular text-gray-700 mb-8 leading-relaxed">
                                        <?= substr(htmlspecialchars($nextEvent['description']), 0, 180) ?>...
                                    </p>
                                    
                                    <div class="flex flex-wrap gap-3">
                                        <a href="camp_detail.php?id=<?= $nextEvent['id'] ?>" class="bg-white text-red-600 border border-red-600 font-display px-6 py-3 rounded-full hover:bg-red-50 transition-colors inline-flex items-center justify-center">
                                            Détail
                                        </a>

                                        <button onclick="openRegistration('<?= htmlspecialchars($nextEvent['lien_inscription']) ?>')"
                                           class="bg-red-600 text-white font-display px-6 py-3 rounded-full hover:bg-red-700 transition-colors inline-flex items-center justify-center gap-2 shadow-md">
                                            S'inscrire
                                        </button>
                                        
                                        <?php if(!empty($nextEvent['lien_teaser'])): ?>
                                        <button onclick="openVideoModal('<?= htmlspecialchars($nextEvent['lien_teaser']) ?>')"
                                           class="btn-with-clap border-2 border-red-600 text-red-600 font-display px-6 py-3 rounded-full hover:bg-red-600 hover:text-white transition-colors inline-flex items-center justify-center gap-2">
                                            <span>Teaser</span>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="h-80 bg-red-100 rounded-xl overflow-hidden shadow-lg relative transform rotate-1 hover:rotate-0 transition duration-500">
                                    <?php $img = !empty($nextEvent['image_couverture']) ? htmlspecialchars($nextEvent['image_couverture']) : 'https://github.com/Cyprdu/PaJe/blob/main/img/ado.png?raw=true'; ?>
                                    <img src="<?= $img ?>" alt="Next Event" class="w-full h-full object-cover">
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12 bg-white rounded-xl shadow-sm">
                            <h4 class="font-display text-xl text-gray-600 mb-2">Aucun événement prévu</h4>
                            <p class="font-regular text-gray-500">De nouveaux événements seront bientôt annoncés !</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section id="camps" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-16 fade-in-up">
                <h2 class="font-display text-5xl font-bold text-gray-800 mb-6">Nos camps</h2>
                <div class="w-24 h-1 bg-red-600 mx-auto mb-8"></div>
            </div>
            
            <div class="grid md:grid-cols-3 gap-8">
                <div onclick="window.location.href='camps/ados.php'" class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover fade-in-up cursor-pointer group">
                    <div class="h-56 bg-gradient-to-br from-blue-100 to-blue-200 relative overflow-hidden">
                        <img src="https://github.com/Cyprdu/PaJe/blob/main/img/ado.png?raw=true" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <div class="absolute bottom-4 left-4">
                            <h3 class="font-display text-xl text-white font-bold drop-shadow-lg bg-black/40 backdrop-blur-sm rounded-lg px-3 py-1">10-17 ans</h3>
                        </div>
                    </div>
                    <div class="p-6">
                        <p class="text-gray-600 text-sm mb-4">Tu as envie de mieux te connaître et d'apprendre à connaître Jésus ? Viens vivre des temps forts !</p>
                        <div class="flex items-center justify-between border-t pt-4">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wide"><?= $counters[1] ?> événement(s)</span>
                            <span class="text-red-600 font-bold text-sm group-hover:translate-x-1 transition-transform">Découvrir →</span>
                        </div>
                    </div>
                </div>

                <div onclick="window.location.href='camps/jeunes_pros.php'" class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover fade-in-up cursor-pointer group" style="transition-delay: 100ms">
                    <div class="h-56 bg-gradient-to-br from-green-100 to-green-200 relative overflow-hidden">
                        <img src="https://github.com/Cyprdu/PaJe/blob/main/img/pro.png?raw=true" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <div class="absolute bottom-4 left-4">
                            <h3 class="font-display text-xl text-white font-bold drop-shadow-lg bg-black/40 backdrop-blur-sm rounded-lg px-3 py-1">18-35 ans</h3>
                        </div>
                    </div>
                    <div class="p-6">
                        <p class="text-gray-600 text-sm mb-4">Étudiant ou jeune pro ? C'est le lieu pour grandir dans ta foi et rencontrer d'autres jeunes adultes.</p>
                        <div class="flex items-center justify-between border-t pt-4">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wide"><?= $counters[2] ?> événement(s)</span>
                            <span class="text-red-600 font-bold text-sm group-hover:translate-x-1 transition-transform">Découvrir →</span>
                        </div>
                    </div>
                </div>

                <div onclick="window.location.href='camps/vocations.php'" class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover fade-in-up cursor-pointer group" style="transition-delay: 200ms">
                    <div class="h-56 bg-gradient-to-br from-purple-100 to-purple-200 relative overflow-hidden">
                        <img src="https://github.com/Cyprdu/PaJe/blob/main/img/voc.png?raw=true" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <div class="absolute bottom-4 left-4">
                            <h3 class="font-display text-xl text-white font-bold drop-shadow-lg bg-black/40 backdrop-blur-sm rounded-lg px-3 py-1">Vocations</h3>
                        </div>
                    </div>
                    <div class="p-6">
                        <p class="text-gray-600 text-sm mb-4">Et si Dieu t'appelait ? La vocation est une aventure. Viens te poser des questions sur ton avenir.</p>
                        <div class="flex items-center justify-between border-t pt-4">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wide"><?= $counters[3] ?> événement(s)</span>
                            <span class="text-red-600 font-bold text-sm group-hover:translate-x-1 transition-transform">Découvrir →</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="activites" class="py-24 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-16 fade-in-up">
                <h2 class="font-display text-5xl font-bold text-gray-800 mb-6">Nos activités</h2>
                <div class="w-24 h-1 bg-red-600 mx-auto mb-8"></div>
            </div>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="activity-card rounded-2xl p-6 card-hover fade-in-up">
                    <div class="h-48 bg-gray-200 rounded-xl mb-6 overflow-hidden">
                        <img src="https://github.com/Cyprdu/PaJe/raw/refs/heads/main/img/DSC00736.jpeg" alt="Louange" class="w-full h-full object-cover hover:scale-110 transition duration-500">
                    </div>
                    <h3 class="font-display text-xl text-red-600 mb-3">Louange</h3>
                    <p class="font-regular text-gray-700 text-sm">Des moments de chant et de prière pour exprimer notre joie et notre reconnaissance envers Dieu.</p>
                </div>
                <div class="activity-card rounded-2xl p-6 card-hover fade-in-up" style="transition-delay: 100ms">
                    <div class="h-48 bg-gray-200 rounded-xl mb-6 overflow-hidden">
                        <img src="https://github.com/Cyprdu/PaJe/raw/refs/heads/main/img/DSC00667.jpeg" alt="Témoignages" class="w-full h-full object-cover hover:scale-110 transition duration-500">
                    </div>
                    <h3 class="font-display text-xl text-red-600 mb-3">Témoignages</h3>
                    <p class="font-regular text-gray-700 text-sm">Écoute et partage d'expériences de foi authentiques qui touchent le cœur et inspirent.</p>
                </div>
                <div class="activity-card rounded-2xl p-6 card-hover fade-in-up" style="transition-delay: 200ms">
                    <div class="h-48 bg-gray-200 rounded-xl mb-6 overflow-hidden">
                        <img src="https://github.com/Cyprdu/PaJe/raw/refs/heads/main/img/FaiK9Rc4T-GU9M5tXeLtUA.jpeg" alt="Grands jeux" class="w-full h-full object-cover hover:scale-110 transition duration-500">
                    </div>
                    <h3 class="font-display text-xl text-red-600 mb-3">Grands jeux</h3>
                    <p class="font-regular text-gray-700 text-sm">Des activités ludiques et dynamiques pour créer des liens et vivre des moments de pure joie ensemble.</p>
                </div>
                <div class="activity-card rounded-2xl p-6 card-hover fade-in-up">
                    <div class="h-48 bg-gray-200 rounded-xl mb-6 overflow-hidden">
                        <img src="https://github.com/Cyprdu/PaJe/raw/refs/heads/main/img/8MQTKhaJSqC2ea0H9pNPlA.jpeg" alt="Adoration" class="w-full h-full object-cover hover:scale-110 transition duration-500">
                    </div>
                    <h3 class="font-display text-xl text-red-600 mb-3">Adoration</h3>
                    <p class="font-regular text-gray-700 text-sm">Des temps de silence et de recueillement pour rencontrer Jésus dans l'intimité de la prière.</p>
                </div>
                <div class="activity-card rounded-2xl p-6 card-hover fade-in-up" style="transition-delay: 100ms">
                    <div class="h-48 bg-gray-200 rounded-xl mb-6 overflow-hidden">
                        <img src="https://github.com/Cyprdu/PaJe/raw/refs/heads/main/img/DSC00582.jpeg" alt="Enseignements" class="w-full h-full object-cover hover:scale-110 transition duration-500">
                    </div>
                    <h3 class="font-display text-xl text-red-600 mb-3">Enseignements</h3>
                    <p class="font-regular text-gray-700 text-sm">Des topos adaptés aux jeunes pour approfondir la foi et découvrir la richesse de l'Évangile.</p>
                </div>
                <div class="activity-card rounded-2xl p-6 card-hover fade-in-up" style="transition-delay: 200ms">
                    <div class="h-48 bg-gray-200 rounded-xl mb-6 overflow-hidden">
                        <img src="https://github.com/Cyprdu/PaJe/raw/refs/heads/main/img/A4aBSxjvQFqglyO0Vt9hew.jpeg" alt="Prière personnelle" class="w-full h-full object-cover hover:scale-110 transition duration-500">
                    </div>
                    <h3 class="font-display text-xl text-red-600 mb-3">Prière personnelle</h3>
                    <p class="font-regular text-gray-700 text-sm">Des moments privilégiés pour développer sa relation personnelle avec Dieu dans le calme.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="photos" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-16 fade-in-up">
                <h2 class="font-display text-5xl font-bold text-gray-800 mb-6">Nos albums photos</h2>
                <div class="w-24 h-1 bg-red-600 mx-auto mb-8"></div>
            </div>

            <div class="grid md:grid-cols-3 gap-8 mb-12">
                <?php foreach($albums as $index => $album): 
                    $delay = $index * 100;
                    $bgImg = !empty($album['image_illustration']) ? htmlspecialchars($album['image_illustration']) : 'assets/default.jpg';
                ?>
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover fade-in-up" style="transition-delay: <?= $delay ?>ms;">
                    <div class="h-64 bg-gray-200 overflow-hidden relative group">
                        <img src="<?= $bgImg ?>" alt="<?= htmlspecialchars($album['titre']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <div class="absolute inset-0 bg-black/20 flex items-center justify-center opacity-0 group-hover:opacity-100 transition duration-300">
                            <?php if($album['type_media'] === 'youtube'): ?>
                                <i class="fas fa-play-circle text-white text-5xl drop-shadow-lg"></i>
                            <?php else: ?>
                                <i class="fas fa-images text-white text-4xl drop-shadow-lg"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="p-6">
                        <h3 class="font-display text-xl text-gray-800 mb-2 truncate"><?= htmlspecialchars($album['titre']) ?></h3>
                        
                        <?php if($album['type_media'] === 'youtube'): ?>
                            <button onclick="openVideoModal('<?= htmlspecialchars($album['lien_externe']) ?>')"
                               class="text-red-600 font-bold hover:underline flex items-center gap-2">
                                Voir la vidéo <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </button>
                        <?php else: ?>
                            <button onclick="openAlbum('<?= htmlspecialchars($album['lien_externe']) ?>', '<?= htmlspecialchars($album['titre'], ENT_QUOTES) ?>')"
                               class="text-red-600 font-bold hover:underline flex items-center gap-2">
                                Voir l'album <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center">
                <a href="photo.php" class="inline-block bg-gray-800 text-white font-display px-8 py-3 rounded-full hover:bg-gray-700 transition-colors shadow-lg">
                    Tous les albums
                </a>
            </div>
        </div>
    </section>

    <section id="contact" class="py-24 bg-gray-50">
        <div class="max-w-4xl mx-auto px-4">
            <div class="text-center mb-16 fade-in-up">
                <h2 class="font-display text-5xl font-bold text-gray-800 mb-6">Contactez-nous</h2>
                <div class="w-24 h-1 bg-red-600 mx-auto mb-8"></div>
                <p class="font-regular text-xl text-gray-600 max-w-3xl mx-auto">
                    Une question ? Envie de nous rejoindre ? N'hésitez pas !
                </p>
            </div>

            <div class="bg-white rounded-2xl shadow-xl p-8 md:p-12 fade-in-up">
                <?php if($msg_sent): ?>
                    <div class="text-center py-10">
                        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                        <h3 class="font-medium text-2xl text-gray-800 mb-2">Message envoyé !</h3>
                        <p class="font-regular text-gray-600">Merci. Nous vous répondrons très rapidement.</p>
                        <button onclick="window.location.href='index.php'" class="mt-6 text-red-600 font-bold hover:underline">Envoyer un autre message</button>
                    </div>
                <?php else: ?>
                    <form method="POST" action="index.php#contact" class="space-y-6">
                        <?php if($msg_error): ?>
                            <div class="bg-red-100 text-red-700 p-3 rounded text-center mb-4"><?= $msg_error ?></div>
                        <?php endif; ?>
                        
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <label for="name" class="block font-medium text-gray-700 mb-2">Nom complet</label>
                                <input type="text" id="name" name="name" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 transition-colors bg-gray-50 focus:bg-white">
                            </div>
                            <div>
                                <label for="email" class="block font-medium text-gray-700 mb-2">Votre email</label>
                                <input type="email" id="email" name="email" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 transition-colors bg-gray-50 focus:bg-white">
                            </div>
                        </div>
                        <div>
                            <label for="subject" class="block font-medium text-gray-700 mb-2">Sujet</label>
                            <input type="text" id="subject" name="subject" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 transition-colors bg-gray-50 focus:bg-white">
                        </div>
                        <div>
                            <label for="message" class="block font-medium text-gray-700 mb-2">Votre message</label>
                            <textarea id="message" name="message" rows="6" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 transition-colors resize-vertical bg-gray-50 focus:bg-white"></textarea>
                        </div>
                        <div class="text-center pt-4">
                            <button type="submit" name="contact_submit" class="bg-red-600 text-white font-display px-10 py-4 rounded-full hover:bg-red-700 transition shadow-lg text-lg transform hover:-translate-y-1">
                                Envoyer le message
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

<?php include 'footer.php'; ?>

    <div id="video-modal" class="video-modal hidden">
        <div class="relative w-[90%] max-w-4xl aspect-video bg-black rounded-xl overflow-hidden shadow-2xl">
            <button class="absolute -top-10 right-0 text-white text-3xl hover:text-red-500" onclick="closeVideoModal()">&times;</button>
            <iframe id="video-iframe" class="w-full h-full" frameborder="0" allowfullscreen></iframe>
        </div>
    </div>

    <div id="registration-overlay" class="registration-overlay hidden">
        <div class="bg-red-600 p-4 flex justify-between items-center shadow-md">
            <button onclick="closeRegistration()" class="text-white font-bold flex items-center gap-2 hover:bg-white/10 px-3 py-1 rounded transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Retour
            </button>
            <h2 class="font-display text-xl text-white tracking-wide" id="overlay-title">PaJe</h2>
            <div class="w-20"></div> </div>
        <iframe id="registration-iframe" class="registration-iframe"></iframe>
    </div>

    <script>
        // Animations au scroll (Fade In)
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.fade-in-up').forEach(el => observer.observe(el));

        // Modales Logic
        function openVideoModal(url) {
            let embedUrl = url;
            if (url.includes('youtu.be/')) embedUrl = 'https://www.youtube.com/embed/' + url.split('youtu.be/')[1].split('?')[0];
            else if (url.includes('youtube.com/watch?v=')) embedUrl = 'https://www.youtube.com/embed/' + url.split('v=')[1].split('&')[0];
            
            // Ajout autoplay pour confort
            embedUrl += "?autoplay=1";

            document.getElementById('video-modal').style.display = 'flex';
            document.getElementById('video-iframe').src = embedUrl;
        }
        function closeVideoModal() {
            document.getElementById('video-modal').style.display = 'none';
            document.getElementById('video-iframe').src = '';
        }
        
        function openRegistration(url) {
            document.getElementById('registration-overlay').style.display = 'flex';
            document.getElementById('registration-iframe').src = url;
            document.getElementById('overlay-title').innerText = "Inscription";
            document.body.style.overflow = 'hidden'; // Bloquer le scroll du body
        }
        function openAlbum(url, title) {
            document.getElementById('registration-overlay').style.display = 'flex';
            document.getElementById('registration-iframe').src = url;
            document.getElementById('overlay-title').innerText = title;
            document.body.style.overflow = 'hidden';
        }
        function closeRegistration() {
            document.getElementById('registration-overlay').style.display = 'none';
            document.getElementById('registration-iframe').src = '';
            document.body.style.overflow = 'auto'; // Réactiver le scroll
        }
        
        // Fermer la modale vidéo si on clique dehors
        document.getElementById('video-modal').addEventListener('click', function(e) {
            if(e.target === this) closeVideoModal();
        });
    </script>
</body>
</html>