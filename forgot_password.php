<?php
require_once 'includes/db_firebase.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = htmlspecialchars(trim($_POST['email']));

    if (!empty($email)) {
        $userId = md5($email);
        try {
            $snapshot = $database->getReference('utilisateurs/' . $userId)->getSnapshot();
            if ($snapshot->exists()) {
                $user = $snapshot->getValue();
                $newPassword = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 10);
                $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
                $database->getReference('utilisateurs/' . $userId . '/password')->set($hashedPassword);
                $database->getReference('utilisateurs/' . $userId . '/password_reset_required')->set(true);
                $database->getReference('utilisateurs/' . $userId . '/remember_token')->remove();
                setcookie('remember_user_id', '', time() - 3600, '/');
                setcookie('remember_token', '', time() - 3600, '/');
                $message = "<div class='alert alert-success'>Un nouveau mot de passe temporaire a été généré pour <strong>{$email}</strong>. Utilisez-le pour vous connecter puis changez-le immédiatement depuis votre profil. Mot de passe temporaire : <strong>{$newPassword}</strong>.</div>";
            } else {
                $message = "<div class='alert alert-warning'>Aucun compte n'est associé à cet email.</div>";
            }
        } catch (Exception $e) {
            $message = "<div class='alert alert-danger'>Erreur : " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert alert-warning'>Veuillez saisir votre adresse email.</div>";
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow border-0 mt-5">
            <div class="card-body p-4">
                <h3 class="card-title text-center fw-bold mb-4">Réinitialiser le mot de passe</h3>
                <p class="text-muted small text-center mb-3">Saisissez votre email pour générer un mot de passe temporaire et reprendre l'accès à votre compte.</p>
                <?= $message ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Générer un mot de passe temporaire</button>
                </form>
                <div class="text-center mt-3">
                    <a href="login.php" class="small text-decoration-none">Retour à la connexion</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
