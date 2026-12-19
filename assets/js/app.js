document.addEventListener('DOMContentLoaded', function () {
  // Mobile sidebar toggle
  var toggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('appSidebar');
  var backdrop = document.getElementById('sidebarBackdrop');

  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('show');
  }

  if (toggle && sidebar) {
    toggle.addEventListener('click', function () {
      sidebar.classList.toggle('open');
      if (backdrop) backdrop.classList.toggle('show');
    });
  }
  if (backdrop) {
    backdrop.addEventListener('click', closeSidebar);
  }

  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      var password = document.getElementById(button.getAttribute('data-password-toggle'));
      if (!password) return;
      var showing = password.type === 'text';
      password.type = showing ? 'password' : 'text';
      button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
      button.innerHTML = '<i class="bi bi-eye' + (showing ? '' : '-slash') + '"></i>';
    });
  });

  // Close sidebar automatically when a nav link is tapped (mobile)
  document.querySelectorAll('.sidebar-nav a').forEach(function (link) {
    link.addEventListener('click', closeSidebar);
  });

  // Auto-dismiss success/info alerts after a few seconds (keep danger alerts visible)
  document.querySelectorAll('.alert-success, .alert-info').forEach(function (alertEl) {
    setTimeout(function () {
      var bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
      bsAlert.close();
    }, 4000);
  });

  // Quantity inputs: keep within min/max bounds client-side (server still re-validates)
  document.querySelectorAll('input[type="number"][max]').forEach(function (input) {
    input.addEventListener('change', function () {
      var max = parseInt(input.getAttribute('max'), 10);
      var min = parseInt(input.getAttribute('min') || '1', 10);
      var val = parseInt(input.value, 10);
      if (isNaN(val)) val = min;
      if (val > max) val = max;
      if (val < min) val = min;
      input.value = val;
    });
  });
});
