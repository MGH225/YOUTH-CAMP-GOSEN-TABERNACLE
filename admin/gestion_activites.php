<?php
require_once '../includes/db_firebase.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$notification = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_activite'])) {
    $titre = htmlspecialchars(trim($_POST['titre']));
    $date_act = htmlspecialchars($_POST['date_activite']);
    $description = htmlspecialchars(trim($_POST['description']));

    if (!empty($titre) && !empty($date_act)) {
        try {
            $id = 'act_' . time();
            $database->getReference('activites/' . $id)->set([
                'titre' => $titre,
                'date' => $date_act,
                'description' => $description,
                'cree_le' => date('Y-m-d H:i:s')
            ]);
            $notification = "<div class='alert alert-success'>Activité ajoutée avec succès !</div>";
        } catch (Exception $e) {
            $notification = "<div class='alert alert-danger'>Erreur lors du traitement : " . $e->getMessage() . "</div>";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publier'])) {
    $titre = htmlspecialchars(trim($_POST['publication_titre']));
    $contenu = htmlspecialchars(trim($_POST['publication_contenu']));
    if (!empty($titre) && !empty($contenu)) {
        try {
            $id = 'pub_' . time();
            $database->getReference('publications/' . $id)->set([
                'titre' => $titre,
                'contenu' => $contenu,
                'date' => date('Y-m-d H:i:s')
            ]);
            $notification = "<div class='alert alert-success'>Publication publiée avec succès.</div>";
        } catch (Exception $e) {
            $notification = "<div class='alert alert-danger'>Erreur publication : " . $e->getMessage() . "</div>";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accepter_participant'])) {
    $userId = trim($_POST['participant_id']);
    if (!empty($userId)) {
        try {
            $database->getReference('utilisateurs/' . $userId . '/status')->set('accepte');
            $notification = "<div class='alert alert-success'>Participant accepté.</div>";
        } catch (Exception $e) {
            $notification = "<div class='alert alert-danger'>Erreur admission : " . $e->getMessage() . "</div>";
        }
    }
}

$activites = [];
$participants = [];
$publications = [];
try {
    $snapshot = $database->getReference('activites')->orderByChild('date')->getSnapshot();
    if ($snapshot->exists()) {
        $activites = $snapshot->getValue();
    }

    $participantsSnapshot = $database->getReference('utilisateurs')->getSnapshot();
    if ($participantsSnapshot->exists()) {
        $participants = $participantsSnapshot->getValue();
    }

    $publicationsSnapshot = $database->getReference('publications')->getSnapshot();
    if ($publicationsSnapshot->exists()) {
        $publications = $publicationsSnapshot->getValue();
    }
} catch (Exception $e) {}

require_once '../includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="card-title fw-bold text-dark mb-3"><i class="fa-solid fa-plus text-primary me-2"></i>Nouvelle Activité</h5>
                <?= $notification ?>
                <form action="gestion_activites.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Titre de l'activité</label>
                        <input type="text" name="titre" class="form-control" required placeholder="Ex: Culte d'Enseignement">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date_activite" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Détails optionnels..."></textarea>
                    </div>
                    <button type="submit" name="ajouter_activite" class="btn btn-primary w-100">Enregistrer</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="card-title fw-bold text-dark mb-3"><i class="fa-solid fa-bullhorn text-primary me-2"></i>Publier une info</h5>
                <form action="gestion_activites.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Titre</label>
                        <input type="text" name="publication_titre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contenu</label>
                        <textarea name="publication_contenu" class="form-control" rows="4" required></textarea>
                    </div>
                    <button type="submit" name="publier" class="btn btn-success w-100">Publier</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="card-title fw-bold text-dark mb-3"><i class="fa-solid fa-list text-primary me-2"></i>Liste des Activités</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Événement / Activité</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($activites)): ?>
                                <?php foreach ($activites as $id => $act): ?>
                                    <tr>
                                        <td class="text-nowrap fw-semibold text-primary"><i class="fa-regular fa-calendar-check me-2"></i><?= htmlspecialchars($act['date']) ?></td>
                                        <td><strong><?= htmlspecialchars($act['titre']) ?></strong></td>
                                        <td class="text-muted"><?= htmlspecialchars($act['description']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">Aucune activité enregistrée.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="card-title fw-bold text-dark mb-3"><i class="fa-solid fa-users text-primary me-2"></i>Participants à valider</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr><th>Nom</th><th>Email</th><th>Statut</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($participants)): ?>
                                <?php foreach ($participants as $uid => $user): ?>
                                    <?php if (($user['role'] ?? 'participant') !== 'admin'): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($user['nom'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($user['email'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($user['status'] ?? 'en_attente') ?></td>
                                            <td>
                                                <?php if (($user['status'] ?? 'en_attente') !== 'accepte'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="participant_id" value="<?= htmlspecialchars($uid) ?>">
                                                        <button type="submit" name="accepter_participant" class="btn btn-sm btn-success">Accepter</button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-success">Accepté</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Aucun participant à afficher.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>