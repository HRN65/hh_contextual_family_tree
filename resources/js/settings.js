// Delegation also covers options replaced during an in-page root change.
document.addEventListener('submit', event => {
  const form = event.target.closest('[data-cft-settings-form]');
  if (!form) return;
  const action = form.querySelector('input[name="settings_action"]');
  action.value = event.submitter?.matches('[data-cft-settings-reset]') ? 'reset' : 'apply';
  // The dialog has no fade: hide completes before navigation replaces its DOM.
  const modal = document.getElementById('cft-settings');
  window.bootstrap?.Modal.getInstance(modal)?.hide();
});
