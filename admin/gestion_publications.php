<?php
require_once '../includes/db_firebase.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$notification = '';

// --- NOUVEAU : Traitement de la suppression ---
if (isset($_GET['delete_id'])) {
    $id_a_supprimer = htmlspecialchars(trim($_GET['delete_id']));
    try {
        // Suppression du noeud spécifique dans Firebase
        $database->getReference('publications/' . $id_a_supprimer)->remove();
        $notification = "<div class='alert alert-success'>Publication supprimée avec succès.</div>";
    } catch (Exception $e) {
        $notification = "<div class='alert alert-danger'>Erreur lors de la suppression : " . $e->getMessage() . "</div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publier'])) {
    $titre = htmlspecialchars(trim($_POST['titre']));
    $contenu = htmlspecialchars(trim($_POST['contenu']));
    if (!empty($titre) && !empty($contenu)) {
        $publicationId = 'pub_' . time();
        $publicationData = [
            'titre' => $titre,
            'contenu' => $contenu,
            'publie_le' => date('Y-m-d H:i:s'),
            'publie_par' => $_SESSION['user']['email']
        ];
        try {
            $database->getReference('publications/' . $publicationId)->set($publicationData);
            $notification = "<div class='alert alert-success'>Publication enregistrée.</div>";
        } catch (Exception $e) {
            $notification = "<div class='alert alert-danger'>Erreur : " . $e->getMessage() . "</div>";
        }
    }
}

$publications = [];
try {
    $snapshot = $database->getReference('publications')->getSnapshot();
    if ($snapshot->exists()) {
        $publications = $snapshot->getValue();
    }
} catch (Exception $e) {}

require_once '../includes/header.php';
?>

<div class="row bg-white p-4 rounded-3 shadow-sm mb-4">
    <div class="col-12">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-newspaper text-primary me-2"></i>Gestion des publications</h2>
        <p class="text-muted">Publiez ou supprimez des annonces pour les participants depuis le tableau de bord du gérant.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Nouvelle publication</h5>
                <?= $notification ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Titre</label>
                        <input type="text" name="titre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contenu</label>
                        <textarea name="contenu" class="form-control" rows="4" required></textarea>
                    </div>
                    <button type="submit" name="publier" class="btn btn-primary w-100">Publier</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Publications récentes</h5>
                <?php if (!empty($publications)): ?>
                    <?php 
                    // Ajout de true à array_reverse pour garantir la conservation des clés (IDs Firebase)
                    foreach (array_reverse($publications, true) as $id => $pub): 
                    ?>
                        <!-- NOUVEAU : Ajout de position-relative pour placer le bouton proprement -->
                        <div class="border rounded p-3 mb-3 position-relative">
                            
                            <!-- Bouton de suppression -->
                            <a href="?delete_id=<?= urlencode($id) ?>" 
                               class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 m-3" 
                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette publication ? Cette action est irréversible.');">
                                <i class="fa-solid fa-trash"></i> Supprimer
                            </a>

                            <!-- Ajout d'un padding-right (pe-5) au titre pour qu'il ne passe pas sous le bouton -->
                            <h6 class="fw-bold text-primary pe-5"><?= htmlspecialchars($pub['titre']) ?></h6>
                            <p class="mb-2 text-muted small"><?= htmlspecialchars($pub['publie_le']) ?></p>
                            <p class="mb-0"><?= nl2br(htmlspecialchars($pub['contenu'])) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted mb-0">Aucune publication pour le moment.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>