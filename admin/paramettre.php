<?php
require_once '../includes/db_firebase.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$notification = '';
$config = [];

try {
    $snapshot = $database->getReference('configuration/generale')->getSnapshot();
    if ($snapshot->exists()) {
        $config = $snapshot->getValue();
    }
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sauvegarder_config'])) {
    $nom_eglise = htmlspecialchars(trim($_POST['nom_eglise']));
    $telephone = htmlspecialchars(trim($_POST['telephone']));
    $adresse = htmlspecialchars(trim($_POST['adresse']));
    $message_accueil = htmlspecialchars(trim($_POST['message_accueil']));
    $existingLogoUrl = $config['logo_url'] ?? 'assets/img/yout logo camp.png';
    $existingBgUrl = $config['bg_url'] ?? 'assets/img/img1.jpeg';

    $uploadDir = dirname(__DIR__) . '/uploads/site/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $saveUploadedFile = function ($fieldName, $fallback) use ($uploadDir) {
        if (!isset($_FILES[$fieldName]) || empty($_FILES[$fieldName]['name'])) {
            return $fallback;
        }

        if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            return $fallback;
        }

        $ext = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            return $fallback;
        }

        $fileName = $fieldName . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES[$fieldName]['tmp_name'], $targetPath)) {
            return 'uploads/site/' . $fileName;
        }

        return $fallback;
    };

    $logo_url = $saveUploadedFile('logo', $existingLogoUrl);
    $bg_url = $saveUploadedFile('bg_image', $existingBgUrl);

    try {
        $database->getReference('configuration/generale')->set([
            'nom_eglise' => $nom_eglise,
            'telephone' => $telephone,
            'adresse' => $adresse,
            'message_accueil' => $message_accueil,
            'logo_url' => $logo_url,
            'bg_url' => $bg_url,
            'mis_a_jour_par' => $_SESSION['user']['email']
        ]);
        $config = [
            'nom_eglise' => $nom_eglise,
            'telephone' => $telephone,
            'adresse' => $adresse,
            'message_accueil' => $message_accueil,
            'logo_url' => $logo_url,
            'bg_url' => $bg_url,
            'mis_a_jour_par' => $_SESSION['user']['email']
        ];
        $notification = "<div class='alert alert-success'>Configurations sauvegardées avec succès sur Firebase !</div>";
    } catch (Exception $e) {
        $notification = "<div class='alert alert-danger'>Erreur : " . $e->getMessage() . "</div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer_tous_les_comptes'])) {
    try {
        $database->getReference('utilisateurs')->remove();
        $notification = "<div class='alert alert-danger'>Tous les comptes utilisateur ont été supprimés.</div>";
    } catch (Exception $e) {
        $notification = "<div class='alert alert-danger'>Erreur de suppression : " . $e->getMessage() . "</div>";
    }
}

require_once '../includes/header.php';
?>

<div class="row bg-white p-4 rounded-3 shadow-sm mb-4">
    <div class="col-12">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-sliders text-primary me-2"></i>Configuration Système</h2>
        <p class="text-muted">Gérez le nom du site, les visuels et les messages d'accueil de l'application.</p>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h5 class="card-title fw-bold mb-4"><i class="fa-solid fa-church text-secondary me-2"></i>Informations principales</h5>
                <?= $notification ?>

                <form action="paramettre.php" method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Nom du Tabernacle</label>
                            <input type="text" name="nom_eglise" class="form-control" required value="<?= isset($config['nom_eglise']) ? htmlspecialchars($config['nom_eglise']) : 'Gosen Tabernacle' ?>">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Numéro de Contact</label>
                            <input type="text" name="telephone" class="form-control" placeholder="Ex: +243..." value="<?= isset($config['telephone']) ? htmlspecialchars($config['telephone']) : '' ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Adresse Physique</label>
                            <input type="text" name="adresse" class="form-control" placeholder="Avenue, Quartier, Ville" value="<?= isset($config['adresse']) ? htmlspecialchars($config['adresse']) : '' ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Importer le logo</label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                            <div class="form-text">Le fichier sera enregistré automatiquement et utilisé comme logo.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Importer l'image de fond</label>
                            <input type="file" name="bg_image" class="form-control" accept="image/*">
                            <div class="form-text">Le fichier sera enregistré automatiquement et utilisé comme image de fond.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Texte de bienvenue (Page d'accueil)</label>
                            <textarea name="message_accueil" class="form-control" rows="4" placeholder="Saisissez le texte descriptif principal du site..."><?= isset($config['message_accueil']) ? htmlspecialchars($config['message_accueil']) : '' ?></textarea>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-end gap-2 flex-wrap">
                        <button type="submit" name="sauvegarder_config" class="btn btn-primary px-4 py-2">
                            <i class="fa-solid fa-floppy-disk me-2"></i>Mettre à jour Firebase
                        </button>
                        <button type="submit" name="supprimer_tous_les_comptes" class="btn btn-outline-danger px-4 py-2" onclick="return confirm('Cette action supprimera tous les comptes utilisateur. Continuer ?')">
                            <i class="fa-solid fa-trash me-2"></i>Supprimer tous les comptes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>