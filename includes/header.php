<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$base_path = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false || strpos($_SERVER['SCRIPT_NAME'], '/participant/') !== false) ? '../' : '';

function resolveAssetUrl($value, $basePath) {
    if (empty($value)) {
        return '';
    }
    if (preg_match('~^(https?:)?//~', $value)) {
        return $value;
    }
    return $basePath . ltrim($value, '/');
}

$nom_eglise = 'Gosen Tabernacle';
$logo_url = resolveAssetUrl('assets/img/yout logo camp.png', $base_path);
$bg_url = resolveAssetUrl('assets/img/img1.jpeg', $base_path);
$message_accueil = 'Une plateforme moderne dédiée à la gestion centralisée des activités, des participants et du suivi des contributions financières.';

if (isset($database)) {
    try {
        $configSnapshot = $database->getReference('configuration/generale')->getSnapshot();
        if ($configSnapshot->exists()) {
            $configData = $configSnapshot->getValue();
            $nom_eglise = $configData['nom_eglise'] ?? $nom_eglise;
            
            // CORRECTION ICI : Passage par resolveAssetUrl pour ajouter '../' sur les sous-pages
            if (!empty($configData['logo_url'])) {
                $logo_url = resolveAssetUrl($configData['logo_url'], $base_path);
            }
            if (!empty($configData['bg_url'])) {
                $bg_url = resolveAssetUrl($configData['bg_url'], $base_path);
            }
            
            $message_accueil = $configData['message_accueil'] ?? $message_accueil;
        }
    } catch (Exception $e) {
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($nom_eglise) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base_path ?>assets/css/style.css">

    <style>
        <?php if (!empty($bg_url)): ?>
        body.dynamic-bg {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('<?= $bg_url ?>') no-repeat center center fixed;
            background-size: cover;
        }
        <?php endif; ?>

        .navbar-brand img {
            max-height: 40px;
            object-fit: contain;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
        }
        .profile-photo {
            width: 96px;
            height: 96px;
            object-fit: cover;
            border-radius: 50%;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100 <?= empty($bg_url) ? 'bg-light' : 'dynamic-bg' ?>">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-4 sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center fw-bold text-primary" href="<?= $base_path ?>index.php">
            <?php if (!empty($logo_url)): ?>
                <img src="<?= $logo_url ?>" alt="Logo" class="me-2">
            <?php else: ?>
                <i class="fa-solid fa-church me-2"></i>
            <?php endif; ?>
            <?= htmlspecialchars($nom_eglise) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="<?= $base_path ?>index.php">Accueil</a></li>
                <?php if (isset($_SESSION['user'])): ?>
                    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= $base_path ?>admin/dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= $base_path ?>admin/gestion_activites.php">Activités</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= $base_path ?>admin/gestion_paiements.php">Paiements</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= $base_path ?>admin/gestion_participants.php">Participants</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= $base_path ?>admin/gestion_publications.php">Publications</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= $base_path ?>admin/paramettre.php">Paramètres</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="<?= $base_path ?>participant/profil.php">Mon Profil</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center">
                <?php if (isset($_SESSION['user'])): ?>
                    <span class="navbar-text me-3 text-white">
                        <i class="fa-solid fa-user me-1"></i> <?= htmlspecialchars($_SESSION['user']['nom']) ?>
                        <span class="badge bg-secondary ms-1"><?= $_SESSION['user']['role'] === 'admin' ? 'Gérant' : 'Participant' ?></span>
                    </span>
                    <a href="<?= $base_path ?>login.php?logout=1" class="btn btn-outline-danger btn-sm">Déconnexion</a>
                <?php else: ?>
                    <a href="<?= $base_path ?>login.php?role=participant" class="btn btn-outline-primary btn-sm me-2">Connexion</a>
                    <a href="<?= $base_path ?>register.php" class="btn btn-primary btn-sm">S'inscrire</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="main-content">
<div class="container mb-5 py-2">