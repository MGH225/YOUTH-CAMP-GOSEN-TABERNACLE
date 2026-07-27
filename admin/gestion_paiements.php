<?php
require_once '../includes/db_firebase.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$notification = '';

// Fonction pour récupérer le taux de change en direct (USD vers CDF)
function getTauxDeChange() {
    $taux_defaut = 2800; // Taux de secours
    try {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://open.er-api.com/v6/latest/USD");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        $response = curl_exec($ch);
        curl_close($ch);
        
        if ($response) {
            $data = json_decode($response, true);
            if (isset($data['rates']['CDF'])) {
                return $data['rates']['CDF'];
            }
        }
    } catch (Exception $e) {}
    return $taux_defaut;
}

$taux_actuel = getTauxDeChange();

// Traitement de l'enregistrement du paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enregistrer_paiement'])) {
    $membre_email = strtolower(trim($_POST['membre_email']));
    $nom_donateur = htmlspecialchars(trim($_POST['nom_donateur']));
    $montant = floatval($_POST['montant']);
    $devise_paiement = htmlspecialchars(trim($_POST['devise_paiement']));
    $type_paiement = htmlspecialchars($_POST['type_paiement']);
    $note = htmlspecialchars(trim($_POST['note']));

    if ((!empty($membre_email) || !empty($nom_donateur)) && $montant > 0) {
        $paymentId = 'pay_' . time();
        $montant_usd = $montant;
        
        if ($devise_paiement === 'CDF' || $devise_paiement === 'FC') {
            $montant_usd = $montant / $taux_actuel;
        }

        $paymentData = [
            'membre_email' => $membre_email,
            'nom_donateur' => $nom_donateur,
            'montant' => $montant,
            'montant_usd' => $montant_usd,
            'taux_applique' => ($devise_paiement === 'CDF' || $devise_paiement === 'FC') ? $taux_actuel : 1,
            'devise' => $devise_paiement,
            'type' => $type_paiement,
            'note' => $note,
            'date_paiement' => date('Y-m-d H:i:s'),
            'enregistre_par' => $_SESSION['user']['email']
        ];

        try {
            $database->getReference('paiements/' . $paymentId)->set($paymentData);

            if (!empty($membre_email)) {
                $userId = md5($membre_email);
            } else {
                $userId = 'sanscompte_' . md5(strtolower($nom_donateur) . time());
            }

            $userSnapshot = $database->getReference('utilisateurs/' . $userId)->getSnapshot();
            $existingUser = $userSnapshot->exists() ? $userSnapshot->getValue() : [];
            
            $montantAttendu = floatval($existingUser['montant_attendu'] ?? 0);
            $montantPaye = floatval($existingUser['montant_paye'] ?? 0) + $montant_usd;
            $montantValide = ($montantAttendu > 0 && $montantPaye >= $montantAttendu) ? 1 : 0;

            $database->getReference('utilisateurs/' . $userId)->set(array_merge($existingUser, [
                'nom' => $existingUser['nom'] ?? (!empty($nom_donateur) ? $nom_donateur : $membre_email),
                'email' => $existingUser['email'] ?? $membre_email,
                'role' => $existingUser['role'] ?? 'participant',
                'status' => $montantValide ? 'accepte' : ($existingUser['status'] ?? 'en_attente'),
                'montant_attendu' => $montantAttendu,
                'devise_attendu' => $existingUser['devise_attendu'] ?? 'USD',
                'montant_paye' => $montantPaye,
                'montant_valide' => $montantValide,
                'date_creation' => $existingUser['date_creation'] ?? date('Y-m-d H:i:s')
            ]));

            $notification = "<div class='alert alert-success'>Paiement de <strong>" . number_format($montant_usd, 2) . " USD</strong> enregistré avec succès !</div>";
        } catch (Exception $e) {
            $notification = "<div class='alert alert-danger'>Erreur Firebase : " . $e->getMessage() . "</div>";
        }
    } else {
        $notification = "<div class='alert alert-warning'>Veuillez renseigner un nom ou un email, ainsi qu'un montant valide.</div>";
    }
}

$paiements = [];
try {
    $snapshot = $database->getReference('paiements')->getSnapshot();
    if ($snapshot->exists()) {
        $paiements = $snapshot->getValue();
    }
} catch (Exception $e) {}

require_once '../includes/header.php';
?>

<div class="row bg-white p-4 rounded-3 shadow-sm mb-4">
    <div class="col-12">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-money-bill-transfer text-primary me-2"></i>Gestion des Contributions financières</h2>
        <p class="text-muted">Taux du jour : <strong class="text-success">1 USD = <?= number_format($taux_actuel, 2) ?> FC</strong></p>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-square-plus text-primary me-2"></i>Nouveau Paiement</h5>
                <?= $notification ?>
                <form action="gestion_paiements.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nom du Donateur</label>
                        <input type="text" name="nom_donateur" class="form-control" placeholder="Ex: Jean Dupont">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email du Membre</label>
                        <input type="email" name="membre_email" class="form-control" placeholder="Ex: fidele@gosen.com">
                        <small class="text-muted">Liaison automatique au compte utilisateur.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Montant</label>
                        <input type="number" step="0.01" name="montant" id="montant" class="form-control" required placeholder="0.00" oninput="calculerEquivalent()">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Devise</label>
                        <select name="devise_paiement" id="devise_paiement" class="form-select" onchange="calculerEquivalent()">
                            <option value="USD">USD</option>
                            <option value="CDF">CDF</option>
                            <option value="FC">FC</option>
                        </select>
                        <div id="conversion_info" class="form-text text-success fw-bold mt-1"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type de contribution</label>
                        <select name="type_paiement" class="form-select">
                            <option value="Dîme">Dîme</option>
                            <option value="Offrande Ordinaire">Offrande Ordinaire</option>
                            <option value="Construction">Don de Construction</option>
                            <option value="Action de grâce">Action de grâce</option>
                            <option value="Autre">Autre Contribution</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Remarque / Note explicative</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Optionnel..."></textarea>
                    </div>
                    <button type="submit" name="enregistrer_paiement" class="btn btn-primary w-100 py-2">Enregistrer le paiement</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Flux de Caisse Récents</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date & Heure</th>
                                <th>Membre / Donateur</th>
                                <th>Type</th>
                                <th class="text-end">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($paiements)): ?>
                                <?php foreach (array_reverse($paiements) as $id => $pay): ?>
                                    <tr>
                                        <td class="text-nowrap text-muted small"><?= htmlspecialchars($pay['date_paiement']) ?></td>
                                        <td>
                                            <span class="fw-semibold text-dark"><?= htmlspecialchars($pay['nom_donateur'] ?? $pay['membre_email']) ?></span>
                                            <?php if(!empty($pay['nom_donateur']) && !empty($pay['membre_email'])): ?>
                                                <br><small class="text-muted"><?= htmlspecialchars($pay['membre_email']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-primary border border-primary-subtle"><?= htmlspecialchars($pay['type']) ?></span></td>
                                        <td class="text-end fw-bold text-success"><?= number_format($pay['montant'], 2) ?> <?= htmlspecialchars($pay['devise']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Aucune transaction financière répertoriée.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const tauxActuel = <?= $taux_actuel ?>;
function calculerEquivalent() {
    const montant = parseFloat(document.getElementById('montant').value) || 0;
    const devise = document.getElementById('devise_paiement').value;
    const divInfo = document.getElementById('conversion_info');
    if (devise === 'CDF' || devise === 'FC') {
        const equivalentUsd = (montant / tauxActuel).toFixed(2);
        divInfo.innerHTML = `Équivalent : ~${equivalentUsd} USD`;
    } else {
        divInfo.innerHTML = '';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>