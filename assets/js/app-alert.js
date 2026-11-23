(function () {
  'use strict';

  let dialog;
  let titleNode;
  let messageNode;
  let iconNode;
  let cancelButton;
  let pendingResolve = null;

  function ensureDialog() {
    if (dialog) return;

    dialog = document.createElement('dialog');
    dialog.className = 'app-alert';
    dialog.setAttribute('aria-labelledby', 'app-alert-title');
    dialog.setAttribute('aria-describedby', 'app-alert-message');

    iconNode = document.createElement('div');
    iconNode.className = 'app-alert-icon';
    iconNode.setAttribute('aria-hidden', 'true');

    titleNode = document.createElement('h2');
    titleNode.id = 'app-alert-title';

    messageNode = document.createElement('p');
    messageNode.id = 'app-alert-message';

    const actions = document.createElement('div');
    actions.className = 'app-alert-actions';

    cancelButton = document.createElement('button');
    cancelButton.type = 'button';
    cancelButton.className = 'app-alert-cancel';
    cancelButton.textContent = 'Cancel';
    cancelButton.addEventListener('click', function () { settle(false); });

    const okButton = document.createElement('button');
    okButton.type = 'button';
    okButton.className = 'app-alert-ok';
    okButton.textContent = 'OK';
    okButton.addEventListener('click', function () { settle(true); });

    actions.append(cancelButton, okButton);
    dialog.append(iconNode, titleNode, messageNode, actions);
    document.body.appendChild(dialog);
    dialog.addEventListener('cancel', function (event) {
      event.preventDefault();
      settle(false);
    });
  }

  function settle(result) {
    if (!pendingResolve) return;
    const resolve = pendingResolve;
    pendingResolve = null;
    if (dialog.open) dialog.close();
    resolve(result);
  }

  function open(message, options, confirmMode) {
    ensureDialog();
    if (pendingResolve) settle(false);

    return new Promise(function (resolve) {
      pendingResolve = resolve;
      const kind = options.type || (confirmMode ? 'warning' : 'info');
      const iconByKind = { success: '✓', error: '×', warning: '!', info: 'i' };
      dialog.dataset.type = kind;
      iconNode.textContent = iconByKind[kind] || iconByKind.info;
      titleNode.textContent = options.title || (confirmMode ? 'Please confirm' : 'Notice');
      messageNode.textContent = String(message);
      cancelButton.hidden = !confirmMode;
      const okButton = dialog.querySelector('.app-alert-ok');
      okButton.textContent = options.confirmText || (confirmMode ? 'Continue' : 'OK');
      cancelButton.textContent = options.cancelText || 'Cancel';
      dialog.showModal();
      okButton.focus();
    });
  }

  window.showAppAlert = function (message, options) {
    return open(message, options || {}, false);
  };

  window.showAppConfirm = function (message, options) {
    return open(message, options || {}, true);
  };
})();
