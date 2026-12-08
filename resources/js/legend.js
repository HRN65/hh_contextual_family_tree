export const LEGEND_KEY = 'hh-cft-legend-open';

export function attachLegend(svg) {
  const button = document.getElementById('cft-legend-toggle');
  const panel = document.getElementById('cft-legend');
  const stage = document.getElementById('cft-stage');
  const image = document.getElementById('cft-legend-image');
  let open = false;
  try { open = localStorage.getItem(LEGEND_KEY) === '1'; } catch { /* Storage is optional. */ }
  const update = () => {
    panel.hidden = !open;
    stage.classList.toggle('cft-with-legend', open);
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
  };
  const toggle = () => {
    open = !open;
    update();
    try { localStorage.setItem(LEGEND_KEY, open ? '1' : '0'); } catch { /* No genealogy is stored. */ }
  };
  image.replaceChildren(svg);
  button.disabled = false;
  button.addEventListener('click', toggle);
  update();
  return {dispose: () => {
    button.removeEventListener('click', toggle);
    button.disabled = true;
    panel.hidden = true;
    stage.classList.remove('cft-with-legend');
    image.replaceChildren();
  }};
}
