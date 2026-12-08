// Only the server-checked family route emits this template. Unsupported/error layouts are left alone.
(() => {
  const insert = () => {
    const template = document.getElementById('cft-family-entry-template');
    if (!(template instanceof HTMLTemplateElement)) return;
    const members = document.querySelectorAll('.wt-page-content .wt-family-members');
    const headings = document.querySelectorAll('h2.wt-page-title');
    if (members.length === 1 && headings.length === 1 && !document.getElementById('cft-family-entry')) {
      const content = members[0].closest('.wt-page-content');
      // No rewriting, moving headings, broad selectors or mutation observers.
      content.prepend(template.content.cloneNode(true));
    }
    template.remove();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', insert, {once: true});
  else insert();
})();
