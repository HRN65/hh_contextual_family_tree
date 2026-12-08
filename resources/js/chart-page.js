// Delegation also covers server-rendered forms replaced after an in-page root change.
document.addEventListener('submit', event => {
  if (event.target.matches('[data-cft-options]')) {
    document.getElementById('cft-loading')?.classList.remove('d-none');
  }
});
document.addEventListener('change', event => {
  if (event.target.matches('[data-cft-partner]')) event.target.form.requestSubmit();
});
