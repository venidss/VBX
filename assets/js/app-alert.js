(function () {
  'use strict';

  let dialog;
  let messageNode;

  window.showAppAlert = function (message) {
    if (!dialog) {
      dialog = document.createElement('dialog');
      dialog.className = 'app-alert';
      dialog.setAttribute('aria-labelledby', 'app-alert-title');
      dialog.setAttribute('aria-describedby', 'app-alert-message');
      dialog.innerHTML = '<div class="app-alert-icon" aria-hidden="true">!</div>' +
        '<h2 id="app-alert-title">Notice</h2>' +
        '<p id="app-alert-message"></p>' +
        '<button type="button" class="app-alert-ok">OK</button>';
      document.body.appendChild(dialog);
      messageNode = dialog.querySelector('#app-alert-message');
      dialog.querySelector('button').addEventListener('click', function () {
        dialog.close();
      });
    }

    messageNode.textContent = String(message);
    if (!dialog.open) dialog.showModal();
    dialog.querySelector('button').focus();
  };
})();
