// Options-page navigation only. Rendering and viewport controls are separate work packages.
for (const form of document.querySelectorAll('[data-cft-options]')) {
  form.addEventListener('submit', () => {
    document.getElementById('cft-loading')?.classList.remove('d-none');
  });
}
document.querySelector('[data-cft-partner]')?.addEventListener('change', event => {
  event.currentTarget.form.requestSubmit();
});
