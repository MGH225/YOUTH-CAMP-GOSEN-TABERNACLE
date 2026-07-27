<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/db_firebase.php';

// Vérification stricte : Seul le gérant central connecté peut accéder à cette page
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin' || empty($_SESSION['user']['is_primary_admin'])) {
    header('Location: ../login.php');
    exit();
}

$message = '';

// Actions : Approuver ou Supprimer un Gérant Secondaire
if (isset($_GET['action']) && isset($_GET['id'])) {
    $targetId = $_GET['id'];
    $action = $_GET['action'];

    try {
        $targetSnapshot = $database->getReference('utilisateurs/' . $targetId)->getSnapshot();
        if ($targetSnapshot->exists()) {
            $targetUser = $targetSnapshot->getValue();

            // Sécurité : Interdire de se modifier ou de supprimer le Gérant Central lui-même
            if (empty($targetUser['is_primary_admin']) || $targetUser['is_primary_admin'] !== true) {
                
                if ($action === 'approve') {
                    // Passer le statut à 'accepte'
                    $database->getReference('utilisateurs/' . $targetId . '/status')->set('accepte');
                    if ($firestore !== null) {
                        $firestore->collection('participants')->document($targetId)->update([
                            ['path' => 'status', 'value' => 'accepte']
                        ]);
                    }
                    $message = "<div class='alert alert-success'>Le compte de <strong>" . htmlspecialchars($targetUser['nom']) . "</strong> a été activé !</div>";
                } 
                
                elseif ($action === 'delete') {
                    // Supprimer le compte gérant
                    $database->getReference('utilisateurs/' . $targetId)->remove();
                    if ($firestore !== null) {
                        $firestore->collection('participants')->document($targetId)->delete();
                    }
                    $message = "<div class='alert alert-danger'>Le compte de <strong>" . htmlspecialchars($targetUser['nom']) . "</strong> a été définitivement supprimé.</div>";
                }
            }
        }
    } catch (Exception $e) {
        $message = "<div class='alert alert-danger'>Une erreur s'est produite : " . $e->getMessage() . "</div>";
    }
}

// Récupérer tous les gérants secondaires enregistrés
$allUsersSnapshot = $database->getReference('utilisateurs')->getSnapshot();
$allUsers = $allUsersSnapshot->exists() ? $allUsersSnapshot->getValue() : [];
$secondaryAdmins = [];

foreach ($allUsers as $uId => $u) {
    if (($u['role'] ?? '') === 'admin' && (empty($u['is_primary_admin']) || $u['is_primary_admin'] !== true)) {
        $secondaryAdmins[$uId] = $u;
    }
}

require_once '../includes/header.php';
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Contrôle des Gérants (Espace Maître)</h2>
        <a href="dashboard.php" class="btn btn-outline-secondary">Retour au Dashboard</a>
    </div>

    <?= $message ?>

    <div class="card shadow border-0 mb-4">
        <div class="card-body p-4">
            <h5 class="card-title fw-bold mb-3 text-primary">Informations de sécurité</h5>
            <p class="text-muted">
                En tant que <strong>Gérant Central</strong>, vous possédez le contrôle absolu sur la création des comptes d'administration. 
                L'application est limitée à un **maximum de 3 gérants simultanés** (Vous-même + 2 gérants secondaires approuvés).
            </p>
        </div>
    </div>

    <div class="card shadow border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Nom Complet</th>
                            <th>Adresse Email</th>
                            <th>Date d'inscription</th>
                            <th>Statut Actuel</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($secondaryAdmins)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Aucun autre gérant enregistré pour le moment.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($secondaryAdmins as $id => $admin): ?>
                                <tr>
                                    <td class="ps-4 fw-bold">
                                        <?= htmlspecialchars($admin['nom']) ?>
                                    </td>
                                    <td><?= htmlspecialchars($admin['email']) ?></td>
                                    <td><?= htmlspecialchars($admin['date_creation'] ?? 'Non spécifiée') ?></td>
                                    <td>
                                        <?php if (($admin['status'] ?? '') === 'accepte'): ?>
                                            <span class="badge bg-success px-3 py-2">Actif / Approuvé</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark px-3 py-2">En Attente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php if (($admin['status'] ?? '') !== 'accepte'): ?>
                                            <a href="gestion_admins.php?action=approve&id=<?= $id ?>" class="btn btn-success btn-sm me-2">Approuver</a>
                                        <?php endif; ?>
                                        <a href="gestion_admins.php?action=delete&id=<?= $id ?>" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement ce compte gérant ?')">Supprimer</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>