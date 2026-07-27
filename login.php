<?php
require_once 'includes/db_firebase.php';

if (isset($_GET['logout'])) {
    if (isset($_SESSION['user']) && !empty($_SESSION['user']['email'])) {
        $logoutUserId = md5($_SESSION['user']['email']);
        try {
            $database->getReference('utilisateurs/' . $logoutUserId . '/remember_token')->remove();
        } catch (Exception $e) {
        }
    }

    setcookie('remember_user_id', '', time() - 3600, '/');
    setcookie('remember_token', '', time() - 3600, '/');
    session_destroy();
    header('Location: login.php');
    exit();
}

if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: participant/profil.php');
    }
    exit();
}

$message = '';
$emailValue = isset($_POST['email']) ? trim($_POST['email']) : '';
$rememberChecked = !empty($_POST['remember_me']) || !empty($_COOKIE['remember_user_id']);
$roleChoice = isset($_GET['role']) ? trim($_GET['role']) : (isset($_POST['role_login']) ? trim($_POST['role_login']) : 'participant');
$expectedRole = ($roleChoice === 'manager') ? 'admin' : 'participant';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = htmlspecialchars(trim($_POST['email']));
    $password = trim($_POST['password']);
    $rememberMe = !empty($_POST['remember_me']);
    $roleChoice = isset($_POST['role_login']) ? trim($_POST['role_login']) : $roleChoice;
    $expectedRole = ($roleChoice === 'manager') ? 'admin' : 'participant';

    try {
        $userId = md5($email);
        $userRef = $database->getReference('utilisateurs/' . $userId)->getSnapshot();
        if ($userRef->exists()) {
            $user = $userRef->getValue();
            if (password_verify($password, $user['password'])) {
                if (($user['role'] ?? 'participant') !== $expectedRole) {
                    $message = "<div class='alert alert-warning'>Ce compte ne correspond pas à l'espace demandé.</div>";
                } 
                // SECURITÉ AJOUTÉE : Vérifier le statut de connexion pour les gérants
                else if ($user['role'] === 'admin' && ($user['status'] ?? '') !== 'accepte') {
                    $message = "<div class='alert alert-danger fw-bold'>Votre compte gérant est en attente d'approbation ou a été suspendu par le Gérant Central.</div>";
                } 
                else {
                    $_SESSION['user'] = [
                        'nom' => $user['nom'],
                        'email' => $user['email'],
                        'role' => $user['role'],
                        'is_primary_admin' => $user['is_primary_admin'] ?? false, // Ajouté à la session
                        'status' => $user['status'] ?? 'accepte',
                        'profile_image_url' => $user['profile_image_url'] ?? ''
                    ];

                    if ($rememberMe) {
                        $rememberToken = bin2hex(random_bytes(32));
                        $database->getReference('utilisateurs/' . $userId . '/remember_token')->set(password_hash($rememberToken, PASSWORD_BCRYPT));
                        setcookie('remember_user_id', $userId, time() + 60 * 60 * 24 * 30, '/');
                        setcookie('remember_token', $rememberToken, time() + 60 * 60 * 24 * 30, '/');
                    } else {
                        $database->getReference('utilisateurs/' . $userId . '/remember_token')->remove();
                        setcookie('remember_user_id', '', time() - 3600, '/');
                        setcookie('remember_token', '', time() - 3600, '/');
                    }

                    if ($user['role'] === 'admin') {
                        header('Location: admin/dashboard.php');
                    } else {
                        header('Location: participant/profil.php');
                    }
                    exit();
                }
            } else {
                $message = "<div class='alert alert-danger'>Mot de passe incorrect.</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'>Aucun compte associé à cet e-mail.</div>";
        }
    } catch (Exception $e) {
        $message = "<div class='alert alert-danger'>Erreur système : " . $e->getMessage() . "</div>";
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow border-0 mt-5">
            <div class="card-body p-4">
                <h3 class="card-title text-center fw-bold mb-4">Connexion</h3>
                <p class="text-muted small text-center mb-3">Choisissez l'espace auquel vous souhaitez accéder.</p>
                <?= $message ?>
                <form action="login.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Espace</label>
                        <select name="role_login" class="form-select">
                            <option value="participant" <?= $roleChoice === 'participant' ? 'selected' : '' ?>>Participant</option>
                            <option value="manager" <?= $roleChoice === 'manager' ? 'selected' : '' ?>>Gérant / Administrateur</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($emailValue) ?>" required autocomplete="email">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mot de passe</label>
                        <input type="password" name="password" class="form-control" required autocomplete="current-password">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember_me" id="rememberMe" <?= $rememberChecked ? 'checked' : '' ?>>
                        <label class="form-check-label" for="rememberMe">Rester connecté sur cet appareil</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Se connecter</button>
                    <div class="text-center mt-3">
                        <a href="forgot_password.php" class="small text-decoration-none">Mot de passe oublié ?</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>