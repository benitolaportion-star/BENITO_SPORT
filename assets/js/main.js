/* BENITO SPORT - Interactions discrètes */
(function () {
  'use strict';

  // Auto-fermeture des alertes flash
  document.querySelectorAll('.alert-auto').forEach(function (el) {
    window.setTimeout(function () {
      if (window.bootstrap && bootstrap.Alert) {
        bootstrap.Alert.getOrCreateInstance(el).close();
      } else {
        el.remove();
      }
    }, 5500);
  });

  // Incrément / décrément des quantités
  document.querySelectorAll('[data-qty]').forEach(function (group) {
    var input = group.querySelector('input[type="number"]');
    if (!input) return;
    group.querySelectorAll('[data-step]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var step = parseInt(btn.getAttribute('data-step'), 10) || 0;
        var min = parseInt(input.getAttribute('min') || '1', 10);
        var max = parseInt(input.getAttribute('max') || '999', 10);
        var value = parseInt(input.value || '1', 10) + step;
        if (isNaN(value)) value = min;
        input.value = Math.max(min, Math.min(max, value));
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
  });

  // Sidebar admin mobile
  var toggle = document.querySelector('[data-admin-toggle]');
  var sidebar = document.querySelector('.admin-sidebar');
  var overlay = document.querySelector('.admin-overlay');
  if (toggle && sidebar && overlay) {
    toggle.addEventListener('click', function () {
      sidebar.classList.toggle('show');
      overlay.classList.toggle('show');
    });
    overlay.addEventListener('click', function () {
      sidebar.classList.remove('show');
      overlay.classList.remove('show');
    });
  }

  // Confirmation des actions destructives
  document.querySelectorAll('[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  // Aperçu de l'image téléversée
  var fileInput = document.querySelector('[data-image-input]');
  var preview = document.querySelector('[data-image-preview]');
  if (fileInput && preview) {
    fileInput.addEventListener('change', function () {
      var file = fileInput.files && fileInput.files[0];
      if (file) {
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
      }
    });
  }
})();
