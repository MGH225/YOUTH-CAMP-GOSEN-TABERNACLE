<?php
require_once '../includes/db_firebase.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'participant') {
    header('Location: ../login.php?role=participant');
    exit();
}

$notification = '';
$userEmail = $_SESSION['user']['email'];
$userId = md5($userEmail);
$profileImage = $_SESSION['user']['profile_image_url'] ?? '';
$participant = [];
$paiements = [];
$publications = [];
$receipts = [];

// Traitement de l'upload de l'avatar en local
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $tmpName = $_FILES['avatar']['tmp_name'];
    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
    $extensions_autorisees = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($ext, $extensions_autorisees)) {
        $dossier_destination = '../uploads/avatars/';
        
        if (!is_dir($dossier_destination)) {
            mkdir($dossier_destination, 0777, true);
        }

        foreach ($extensions_autorisees as $ancienne_ext) {
            $ancien_fichier = $dossier_destination . $userId . '.' . $ancienne_ext;
            if (file_exists($ancien_fichier)) {
                unlink($ancien_fichier);
            }
        }

        $nom_fichier = $userId . '.' . $ext;
        $chemin_destination = $dossier_destination . $nom_fichier;

        if (move_uploaded_file($tmpName, $chemin_destination)) {
            $imageUrl = 'uploads/avatars/' . $nom_fichier;

            try {
                $database->getReference('utilisateurs/' . $userId . '/profile_image_url')->set($imageUrl);
                
                $profileImage = $imageUrl;
                $_SESSION['user']['profile_image_url'] = $imageUrl;
                
                $notification = "<div class='alert alert-success'>Photo de profil enregistrée avec succès !</div>";
            } catch (Exception $e) {
                $notification = "<div class='alert alert-danger'>Erreur Firebase : " . $e->getMessage() . "</div>";
            }
        } else {
            $notification = "<div class='alert alert-danger'>Erreur lors du déplacement du fichier téléchargé.</div>";
        }
    } else {
        $notification = "<div class='alert alert-warning'>Format de fichier non autorisé (utilisez JPG, JPEG, PNG ou WEBP).</div>";
    }
}

try {
    $participantSnapshot = $database->getReference('utilisateurs/' . $userId)->getSnapshot();
    if ($participantSnapshot->exists()) {
        $participant = $participantSnapshot->getValue();
        $profileImage = $participant['profile_image_url'] ?? $profileImage;
    }

    $paymentsSnapshot = $database->getReference('paiements')->getSnapshot();
    if ($paymentsSnapshot->exists()) {
        foreach ($paymentsSnapshot->getValue() as $key => $payment) {
            if (($payment['membre_email'] ?? '') === $userEmail) {
                $paiements[$key] = $payment;
            }
        }
    }

    $publicationsSnapshot = $database->getReference('publications')->getSnapshot();
    if ($publicationsSnapshot->exists()) {
        $publications = $publicationsSnapshot->getValue();
    }

    $receiptsSnapshot = $database->getReference('reçus')->getSnapshot();
    if ($receiptsSnapshot->exists()) {
        $receipts = $receiptsSnapshot->getValue();
    }
} catch (Exception $e) {
    $notification = "<div class='alert alert-danger'>Erreur de chargement : " . $e->getMessage() . "</div>";
}

$sortedPayments = array_reverse($paiements);
$totalPaid = floatval($participant['montant_paye'] ?? 0);
$montantAttendu = floatval($participant['montant_attendu'] ?? 0);
$montantValide = !empty($participant['montant_valide']) ? (int) $participant['montant_valide'] : 0;

require_once '../includes/header.php';

// --- SÉCURITÉ D'AFFICHAGE DE L'AVATAR ---
$displayPhoto = '';
$hasValidImage = false;

if (!empty($profileImage)) {
    // Si c'est une ancienne URL web (http/https), on l'ignore pour éviter les images cassées
    if (!str_starts_with($profileImage, 'http://') && !str_starts_with($profileImage, 'https://')) {
        $cleanPath = ltrim($profileImage, './');
        $physicalPath = '../' . $cleanPath;
        
        // On vérifie si le fichier existe VRAIMENT sur le disque du serveur
        if (file_exists($physicalPath)) {
            $hasValidImage = true;
            $displayPhoto = $physicalPath;
        }
    }
}
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm p-4">
            <div class="text-center mb-3">
                <?php if ($hasValidImage): ?>
                    <!-- Affichage de la photo si elle existe réellement -->
                    <img src="<?= htmlspecialchars($displayPhoto) ?>" alt="Photo de profil" class="profile-photo border border-3 border-primary shadow-sm" style="object-fit: cover; width: 120px; height: 120px; border-radius: 50%;">
                <?php else: ?>
                    <!-- Affichage de l'icône par défaut si aucune photo n'est uploadée -->
                    <div class="bg-light d-inline-flex align-items-center justify-content-center rounded-circle mb-3 border shadow-sm mx-auto" style="width: 120px; height: 120px;">
                        <i class="fa-solid fa-user-check fa-3x text-primary"></i>
                    </div>
                <?php endif; ?>

                <h3 class="fw-bold mt-3"><?= htmlspecialchars($_SESSION['user']['nom']) ?></h3>
                <span class="badge bg-secondary px-3 py-2 text-uppercase">Participant</span>
            </div>

            <?= $notification ?>

            <form action="profil.php" method="POST" enctype="multipart/form-data" class="mt-3">
                <label class="form-label fw-semibold">Changer la photo de profil</label>
                <input type="file" name="avatar" class="form-control mb-2" accept="image/*" required>
                <button type="submit" class="btn btn-primary w-100">Enregistrer la photo</button>
            </form>

            <hr>
            <div class="row g-2">
                <div class="col-6 text-muted">Email</div>
                <div class="col-6 fw-semibold small text-break"><?= htmlspecialchars($_SESSION['user']['email']) ?></div>
                <div class="col-6 text-muted">Statut</div>
                <div class="col-6 fw-semibold text-success"><?= htmlspecialchars($participant['status'] ?? 'en_attente') ?></div>
                <div class="col-6 text-muted">Montant payé</div>
                <div class="col-6 fw-semibold text-primary"><?= number_format($totalPaid, 2) ?> USD</div>
                <div class="col-6 text-muted">Montant attendu</div>
                <div class="col-6 fw-semibold text-dark"><?= number_format($montantAttendu, 2) ?> USD</div>
                <div class="col-6 text-muted">Validation</div>
                <div class="col-6 fw-semibold text-<?= $montantValide ? 'success' : 'warning' ?>"><?= $montantValide ? 'Validé' : 'En attente' ?></div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm p-4 mb-4">
            <h4 class="fw-bold mb-3"><i class="fa-solid fa-receipt text-primary me-2"></i>Reçus et paiements</h4>
            <?php if (!empty($sortedPayments)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th class="text-end">Montant</th>
                                <th>Reçu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sortedPayments as $id => $payment): ?>
                                <tr>
                                    <td><?= htmlspecialchars($payment['date_paiement'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($payment['type'] ?? '') ?></td>
                                    <td class="text-end fw-semibold text-success"><?= number_format(floatval($payment['montant'] ?? 0), 2) ?></td>
                                    <td>
                                        <a href="receipts.php" class="btn btn-sm btn-outline-primary">Voir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-light border">Aucun paiement enregistré pour votre compte.</div>
            <?php endif; ?>
        </div>

        <div class="card border-0 shadow-sm p-4 mb-4">
            <h4 class="fw-bold mb-3"><i class="fa-solid fa-newspaper text-primary me-2"></i>Publications du site</h4>
            <?php if (!empty($publications)): ?>
                <?php foreach ($publications as $id => $pub): ?>
                    <div class="border rounded p-3 mb-3">
                        <h6 class="fw-bold mb-1"><?= htmlspecialchars($pub['titre'] ?? 'Publication') ?></h6>
                        <p class="text-muted small mb-2"><?= htmlspecialchars($pub['publie_le'] ?? $pub['date'] ?? '') ?></p>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($pub['contenu'] ?? '')) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-light border">Aucune publication disponible pour le moment.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>