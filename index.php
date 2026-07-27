<?php
require_once 'includes/db_firebase.php';
require_once 'includes/header.php';
?>

<div class="p-4 p-md-5 mb-4 glass-card shadow border-0 mt-4">
    <div class="container-fluid py-3 text-center">
        <h1 class="display-5 fw-bold text-dark mb-3">Bienvenue à <?= htmlspecialchars($nom_eglise) ?></h1>
        <p class="col-md-8 mx-auto fs-5 text-muted mb-4">
            <?= htmlspecialchars($message_accueil) ?>
        </p>

        <?php if (!isset($_SESSION['user'])): ?>
            <div class="row g-4 justify-content-center mt-2">
                <div class="col-sm-6 col-md-5 col-lg-4">
                    <div class="card h-100 border-light shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-primary bg-gradient text-white rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fa-solid fa-user-graduate fs-4"></i>
                            </div>
                            <h4 class="fw-bold">Espace Participant</h4>
                            <p class="text-muted small">Accédez à votre espace personnel, consultez vos paiements, reçus et publications.</p>
                            <a href="login.php?role=participant" class="btn btn-primary w-100 mt-2">Connexion participant</a>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-md-5 col-lg-4">
                    <div class="card h-100 border-light shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-danger bg-gradient text-white rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fa-solid fa-user-shield fs-4"></i>
                            </div>
                            <h4 class="fw-bold">Espace Gérant</h4>
                            <p class="text-muted small">Gérez les activités, les admissions, les paiements et les publications du site.</p>
                            <a href="login.php?role=manager" class="btn btn-danger w-100 mt-2">Connexion gérant</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-2">
                <span class="text-muted">Nouveau sur la plateforme ?</span>
                <a href="register.php" class="link-primary fw-bold ms-1 text-decoration-none">Créer un compte maintenant</a>
            </div>

        <?php else: ?>
            <div class="mt-4 py-3">
                <div class="alert alert-success d-inline-block px-4 py-2 border-0 shadow-sm mb-3">
                    <i class="fa-solid fa-circle-check me-2"></i> Vous êtes connecté avec succès en tant que <strong><?= htmlspecialchars($_SESSION['user']['nom']) ?></strong>.
                </div>
                <div>
                    <a href="<?= $_SESSION['user']['role'] === 'admin' ? 'admin/dashboard.php' : 'participant/profil.php' ?>" class="btn btn-success btn-lg px-5 shadow-sm">
                        <i class="fa-solid fa-gauge-high me-2"></i>Aller sur mon tableau de bord
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>