<?php
require_once 'includes/db_firebase.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = htmlspecialchars(trim($_POST['nom']));
    $email = htmlspecialchars(trim($_POST['email']));
    $password = trim($_POST['password']);
    $roleInput = isset($_POST['role']) ? trim($_POST['role']) : 'participant';
    $role = ($roleInput === 'admin') ? 'admin' : 'participant';

    if (!empty($nom) && !empty($email) && !empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $userId = md5($email);

        $existingSnapshot = $database->getReference('utilisateurs/' . $userId)->getSnapshot();
        $existingUserData = $existingSnapshot->exists() ? $existingSnapshot->getValue() : [];

        if ($role === 'admin') {
            // 1. Récupérer tous les utilisateurs pour vérifier le nombre de gérants existants
            $allUsersSnapshot = $database->getReference('utilisateurs')->getSnapshot();
            $allUsers = $allUsersSnapshot->exists() ? $allUsersSnapshot->getValue() : [];
            
            $admins = [];
            $hasPrimaryAdmin = false;

            foreach ($allUsers as $uId => $u) {
                if (($u['role'] ?? '') === 'admin') {
                    $admins[$uId] = $u;
                    if (!empty($u['is_primary_admin']) && $u['is_primary_admin'] === true) {
                        $hasPrimaryAdmin = true;
                    }
                }
            }

            $isNewAdmin = !isset($admins[$userId]);

            // 2. Bloquer si la limite de 3 gérants est atteinte pour une nouvelle inscription
            if ($isNewAdmin && count($admins) >= 3) {
                $message = "<div class='alert alert-danger fw-bold'>La limite maximale de 3 gérants pour cette application a été atteinte. Inscription impossible.</div>";
            } else {
                // 3. Déterminer si c'est le Gérant Central (le premier inscrit) ou un secondaire
                if (!$hasPrimaryAdmin && $isNewAdmin) {
                    $status = 'accepte';
                    $isPrimary = true;
                } else {
                    // Si c'est une mise à jour d'un compte existant, on garde ses infos, sinon 'en_attente'
                    $status = $existingUserData['status'] ?? 'en_attente';
                    $isPrimary = $existingUserData['is_primary_admin'] ?? false;
                }

                $userData = array_merge($existingUserData, [
                    'nom' => $nom,
                    'email' => $email,
                    'password' => $hashedPassword,
                    'role' => 'admin',
                    'status' => $status,
                    'is_primary_admin' => $isPrimary,
                    'profile_image_url' => $existingUserData['profile_image_url'] ?? '',
                    'montant_attendu' => $existingUserData['montant_attendu'] ?? 0,
                    'devise_attendu' => $existingUserData['devise_attendu'] ?? 'USD',
                    'montant_paye' => $existingUserData['montant_paye'] ?? 0,
                    'montant_valide' => $existingUserData['montant_valide'] ?? 0,
                    'date_creation' => $existingUserData['date_creation'] ?? date('Y-m-d H:i:s')
                ]);

                try {
                    // Sauvegarde dans Realtime Database
                    $database->getReference('utilisateurs/' . $userId)->set($userData);

                    // Sauvegarde dans Firestore (si configuré)
                    if ($firestore !== null) {
                        $firestore->collection('participants')->document($userId)->set([
                            'nom' => $nom,
                            'email' => $email,
                            'role' => $role,
                            'status' => $userData['status'],
                            'montant_paye' => $userData['montant_paye'],
                            'profile_image_url' => $userData['profile_image_url'],
                            'date_creation' => $userData['date_creation']
                        ]);
                    }

                    if ($isPrimary) {
                        $message = "<div class='alert alert-success fw-bold'>Félicitations ! Vous êtes enregistré comme le Gérant Central de la plateforme. <a href='login.php?role=manager' class='alert-link'>Connectez-vous ici</a></div>";
                    } else {
                        $message = "<div class='alert alert-warning fw-bold'>Votre demande d'inscription comme gérant secondaire a été enregistrée. Elle doit être validée par le Gérant Central avant votre première connexion.</div>";
                    }
                } catch (Exception $e) {
                    $message = "<div class='alert alert-danger'>Erreur Firebase : " . $e->getMessage() . "</div>";
                }
            }
        } else {
            // Inscription Standard Participant
            $userData = array_merge($existingUserData, [
                'nom' => $nom,
                'email' => $email,
                'password' => $hashedPassword,
                'role' => 'participant',
                'status' => $existingUserData['status'] ?? 'en_attente',
                'profile_image_url' => $existingUserData['profile_image_url'] ?? '',
                'montant_attendu' => $existingUserData['montant_attendu'] ?? 0,
                'devise_attendu' => $existingUserData['devise_attendu'] ?? 'USD',
                'montant_paye' => $existingUserData['montant_paye'] ?? 0,
                'montant_valide' => $existingUserData['montant_valide'] ?? 0,
                'date_creation' => $existingUserData['date_creation'] ?? date('Y-m-d H:i:s')
            ]);

            try {
                $database->getReference('utilisateurs/' . $userId)->set($userData);

                if ($firestore !== null) {
                    $firestore->collection('participants')->document($userId)->set([
                        'nom' => $nom,
                        'email' => $email,
                        'role' => $role,
                        'status' => $userData['status'],
                        'montant_paye' => $userData['montant_paye'],
                        'profile_image_url' => $userData['profile_image_url'],
                        'date_creation' => $userData['date_creation']
                    ]);
                }

                $message = "<div class='alert alert-success'>Inscription réussie ! <a href='login.php?role=participant'>Connectez-vous ici</a></div>";
            } catch (Exception $e) {
                $message = "<div class='alert alert-danger'>Erreur Firebase : " . $e->getMessage() . "</div>";
            }
        }
    } else {
        $message = "<div class='alert alert-warning'>Veuillez remplir tous les champs !</div>";
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow border-0 mt-4">
            <div class="card-body p-4 p-md-5">
                <h3 class="card-title text-center fw-bold mb-4">Créer un compte</h3>
                <?= $message ?>
                <form action="register.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nom complet</label>
                        <input type="text" name="nom" class="form-control" required placeholder="Ex: Salem Mongo">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Adresse Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="nom@exemple.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mot de passe</label>
                        <input type="password" name="password" class="form-control" required placeholder="••••••••">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type de compte</label>
                        <select name="role" class="form-select">
                            <option value="participant" selected>Participant</option>
                            <option value="admin">Gérant / Administrateur</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 mt-2">S'inscrire</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>