document.addEventListener('DOMContentLoaded', function () {
  // Confirmation avant suppression
  document.querySelectorAll('form[data-confirm-delete]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      const msg = form.getAttribute('data-confirm-delete') || 'Confirmez-vous la suppression ?';
      if (!confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Auto-fermeture des alertes flash après 6 secondes
  document.querySelectorAll('.alert-dismissible').forEach(function (alertEl) {
    setTimeout(function () {
      const alert = bootstrap.Alert.getOrCreateInstance(alertEl);
      alert.close();
    }, 6000);
  });

  // Validation Bootstrap côté client pour les formulaires marqués
  document.querySelectorAll('form.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });
});
