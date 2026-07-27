<?php
require_once '../includes/db_firebase.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'participant') {
    header('Location: ../login.php');
    exit();
}

$userEmail = $_SESSION['user']['email'];
$paiements = [];
try {
    $snapshot = $database->getReference('paiements')->getSnapshot();
    if ($snapshot->exists()) {
        $allPayments = $snapshot->getValue();
        if (is_array($allPayments)) {
            foreach ($allPayments as $id => $payment) {
                if (($payment['membre_email'] ?? '') === $userEmail) {
                    $paiements[] = ['id' => $id, 'montant' => $payment['montant'] ?? 0, 'type' => $payment['type'] ?? '', 'date_paiement' => $payment['date_paiement'] ?? '', 'note' => $payment['note'] ?? ''];
                }
            }
        }
    }
} catch (Exception $e) {}

require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-3">Mes reçus</h4>
                <?php if (!empty($paiements)): ?>
                    <?php foreach ($paiements as $payment): ?>
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="fw-bold mb-1">Reçu de <?= htmlspecialchars($payment['type']) ?></h6>
                                    <p class="mb-0 text-muted small">Date : <?= htmlspecialchars($payment['date_paiement']) ?></p>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-success"><?= number_format((float) $payment['montant'], 2) ?></div>
                                    <button class="btn btn-sm btn-outline-primary mt-2" onclick="window.print()">Imprimer</button>
                                </div>
                            </div>
                            <hr>
                            <p class="mb-0">Note : <?= htmlspecialchars($payment['note']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">Aucun reçu disponible pour le moment.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>