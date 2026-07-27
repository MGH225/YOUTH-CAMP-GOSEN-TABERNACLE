// Scripts d'automatisation d'interface utilisateur
document.addEventListener('DOMContentLoaded', function () {
    // Masquer automatiquement les alertes de succès après 4 secondes
    const alerts = document.querySelectorAll('.alert-success');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = new bootstrap.Collapse(alert, { toggle: false });
            alert.remove();
        }, 4000);
    });
});