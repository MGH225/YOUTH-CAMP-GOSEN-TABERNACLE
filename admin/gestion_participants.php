<?php
require_once '../includes/db_firebase.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$notification = '';

// Traitement de la suppression d'un participant
if (isset($_GET['delete_id'])) {
    $id_a_supprimer = htmlspecialchars(trim($_GET['delete_id']));
    try {
        $database->getReference('utilisateurs/' . $id_a_supprimer)->remove();
        $notification = "<div class='alert alert-success alert-dismissible fade show'>Participant supprimé avec succès du système.</div>";
    } catch (Exception $e) {
        $notification = "<div class='alert alert-danger'>Erreur lors de la suppression : " . $e->getMessage() . "</div>";
    }
}

$participants = [];
$total_inscrits = 0;
$total_valides = 0;

try {
    $snapshot = $database->getReference('utilisateurs')->getSnapshot();
    if ($snapshot->exists()) {
        $users = $snapshot->getValue();
        foreach ($users as $key => $user) {
            // On filtre pour cibler les participants ou les profils rattachés à des mouvements financiers
            if ((isset($user['role']) && $user['role'] === 'participant') || (!isset($user['role']) && isset($user['montant_paye'])) || isset($user['email'])) {
                
                // Normalisation des données pour l'affichage
                $user['nom'] = $user['nom'] ?? 'Anonyme';
                $user['email'] = $user['email'] ?? 'Non renseigné';
                $user['montant_paye'] = floatval($user['montant_paye'] ?? 0);
                $user['montant_attendu'] = floatval($user['montant_attendu'] ?? 0);
                $user['status'] = $user['status'] ?? 'en_attente';
                
                $participants[$key] = $user;
                
                // Comptage précis
                $total_inscrits++;
                if (isset($user['status']) && $user['status'] === 'accepte') {
                    $total_valides++;
                }
            }
        }
    }
} catch (Exception $e) {
    $erreur = "Erreur de chargement : " . $e->getMessage();
}

require_once '../includes/header.php';
?>

<!-- En-tête et Statistiques globales -->
<div class="row bg-white p-4 rounded-3 shadow-sm mb-4 align-items-center">
    <div class="col-12 col-md-6 mb-3 mb-md-0">
        <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-users text-primary me-2"></i>Gestion des Participants</h2>
        <p class="text-muted mb-0">Suivi rigoureux des membres, des statuts et des contributions.</p>
    </div>
    <div class="col-12 col-md-6 text-md-end">
        <div class="d-inline-block bg-light border px-3 py-2 rounded-3 me-2 text-start">
            <span class="d-block text-muted small">Total Inscrits</span>
            <span class="fw-bold fs-5 text-dark"><?= $total_inscrits ?></span>
        </div>
        <div class="d-inline-block bg-light border px-3 py-2 rounded-3 text-start">
            <span class="d-block text-muted small">Montants Validés</span>
            <span class="fw-bold fs-5 text-success"><?= $total_valides ?></span>
        </div>
    </div>
</div>

<?= $notification ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <?php if (isset($erreur)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Nom du Membre</th>
                        <th>Email</th>
                        <th>Statut</th>
                        <th class="text-center">Montant Attendu</th>
                        <th class="text-center">Total Payé (USD)</th>
                        <th class="text-center">Validation</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($participants)): ?>
                        <?php foreach (array_reverse($participants) as $id => $p): ?>
                            <tr>
                                <td class="fw-semibold">
                                    <?= htmlspecialchars($p['nom']) ?>
                                    <?php if(strpos($id, 'sanscompte_') === 0): ?>
                                        <span class="badge bg-warning ms-2 text-dark" title="Créé automatiquement via un paiement sans compte actif">Sans compte</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="text-muted"><?= htmlspecialchars($p['email']) ?></td>
                                
                                <td>
                                    <?php if ($p['status'] === 'accepte'): ?>
                                        <span class="badge bg-success">Accepté</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">En attente</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="text-center fw-bold text-dark">
                                    <?= number_format($p['montant_attendu'], 2) ?> $
                                </td>
                                
                                <td class="text-center fw-bold text-primary">
                                    <?= number_format($p['montant_paye'], 2) ?> $
                                </td>
                                
                                <td class="text-center">
                                    <?php if ($p['montant_attendu'] > 0 && $p['montant_paye'] >= $p['montant_attendu']): ?>
                                        <i class="fa-solid fa-circle-check text-success fs-5" title="Objectif atteint"></i>
                                    <?php elseif ($p['montant_paye'] > 0): ?>
                                        <i class="fa-solid fa-circle-half-stroke text-warning fs-5" title="Partiellement payé"></i>
                                    <?php else: ?>
                                        <i class="fa-solid fa-circle-xmark text-danger fs-5" title="Aucun paiement"></i>
                                    <?php endif; ?>
                                </td>

                                <td class="text-end">
                                    <a href="gestion_participants.php?delete_id=<?= urlencode($id) ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Attention : Voulez-vous vraiment supprimer ce participant du système ?');"
                                       title="Supprimer ce participant">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Aucun participant enregistré pour le moment.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>