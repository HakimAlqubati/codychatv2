/* CodyChat Stage 2: lightweight navigation state; all requests stay on native handlers. */
(function () {
  'use strict';
  document.addEventListener('click', function (event) {
    var item = event.target.closest('#my_menu .modern-bottom-item:not([disabled])');
    if (!item) return;
    document.querySelectorAll('#my_menu .modern-bottom-item').forEach(function (button) {
      button.classList.remove('is-active');
      button.removeAttribute('aria-current');
    });
    item.classList.add('is-active');
    item.setAttribute('aria-current', 'page');
  }, true);
})();
