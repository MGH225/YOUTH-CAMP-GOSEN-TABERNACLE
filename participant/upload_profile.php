<?php
require_once '../includes/db_firebase.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'participant') {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $tmpName = $_FILES['avatar']['tmp_name'];
    $name = time() . '_' . basename($_FILES['avatar']['name']);
    $target = '../uploads/avatars/' . $name;

    if (move_uploaded_file($tmpName, $target)) {
        $imageUrl = 'uploads/avatars/' . $name;
        $userId = md5($_SESSION['user']['email']);
        try {
            $database->getReference('utilisateurs/' . $userId)->update(['profile_image_url' => $imageUrl]);
            $_SESSION['user']['profile_image_url'] = $imageUrl;
            header('Location: profil.php?uploaded=1');
            exit();
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">Erreur lors de la mise à jour : ' . $e->getMessage() . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Impossible d’enregistrer l’image.</div>';
    }
}

require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-3">Ajouter une photo de profil</h4>
                <?php if (!empty($message)) echo $message; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <input type="file" name="avatar" class="form-control" accept="image/*" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Téléverser</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>