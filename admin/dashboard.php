<?php
require_once '../includes/db_firebase.php';

// SÉCURITÉ : Bloquer l'accès si l'utilisateur n'est pas admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Récupération des compteurs depuis Firebase pour le Dashboard
$totalActivites = 0;
$totalMembres = 0;

try {
    $actSnapshot = $database->getReference('activites')->getSnapshot();
    $totalActivites = $actSnapshot->exists() ? count($actSnapshot->getValue()) : 0;

    $membSnapshot = $database->getReference('utilisateurs')->getSnapshot();
    $totalMembres = $membSnapshot->exists() ? count($membSnapshot->getValue()) : 0;
} catch (Exception $e) {}

require_once '../includes/header.php';
?>

<div class="row bg-white p-4 rounded-3 shadow-sm mb-4">
    <div class="col-12 d-flex flex-column flex-md-row justify-content-between align-items-md-center">
        <div>
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-gauge me-2 text-primary"></i>Tableau de bord Administration</h2>
            <p class="text-muted mb-0">Vue d'ensemble et statistiques rapides du tabernacle.</p>
        </div>
        
        <!-- BOUTON SÉCURISÉ : Visible uniquement par le Gérant Central -->
        <?php if (!empty($_SESSION['user']['is_primary_admin'])): ?>
            <div class="mt-3 mt-md-0">
                <a href="gestion_admins.php" class="btn btn-danger fw-bold shadow-sm px-4 py-2">
                    <i class="fa-solid fa-user-shield me-2"></i>Gérer les Gérants
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-sm-6 col-lg-4">
        <div class="card bg-primary text-white border-0 shadow-sm">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1 opacity-75">Membres Inscrits</h6>
                    <h2 class="display-6 fw-bold mb-0"><?= $totalMembres ?></h2>
                </div>
                <i class="fa-solid fa-users fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4">
        <div class="card bg-success text-white border-0 shadow-sm">
            <div class="card-body p-4 p-lg-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1 opacity-75">Activités Programmées</h6>
                    <h2 class="display-6 fw-bold mb-0"><?= $totalActivites ?></h2>
                </div>
                <i class="fa-solid fa-calendar-days fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card bg-warning text-dark border-0 shadow-sm">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1 opacity-75">Flux Caisse</h6>
                    <h2 class="display-6 fw-bold mb-0">Actif</h2>
                </div>
                <i class="fa-solid fa-wallet fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>