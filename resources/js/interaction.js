import {localUrl, showPerson} from './person-popover.js';

const ns = 'http://www.w3.org/2000/svg';

// Original SVG is untouched. This sibling SVG is a disposable UI overlay, never an export source.
export function attachInteraction(scene, svg, regions, payload, labels, navigate) {
  const controller = new AbortController();
  const options = {signal: controller.signal};
  const overlay = document.createElementNS(ns, 'svg');
  overlay.setAttribute('viewBox', svg.getAttribute('viewBox') || `0 0 ${svg.getAttribute('width')} ${svg.getAttribute('height')}`);
  overlay.classList.add('cft-hit-overlay');
  overlay.setAttribute('aria-label', document.getElementById('cft-chart').getAttribute('aria-label'));
  const seen = new Set();
  let active;
  let trigger;
  let timer;
  const close = (restore = false) => {
    clearTimeout(timer);
    active?.dispose();
    active = null;
    if (restore) trigger?.focus();
  };
  // Mark every occurrence: CFT merges repeated couples, but one person can appear in several couples.
  const highlight = xref => {
    for (const item of overlay.children) {
      // A name label lies on its person box, which already carries the frame.
      item.classList.toggle('cft-selected', item.dataset.person === xref && item.dataset.kind !== 'label');
    }
  };
  const root = (person, open) => {
    close();
    if (!localUrl(person.root_url)) return;
    if ((person.families || []).filter(id => payload.families?.[id]).length > 1) {
      open();
      active?.popup?.querySelector('select')?.focus();
    } else navigate(person.root_url);
  };
  for (const region of regions) {
    const person = payload.persons?.[region.person_id];
    if (!person || person.interactive !== true || !localUrl(person.url)) continue;
    const rect = document.createElementNS(ns, 'rect');
    // At least 18 SVG units for small child glyphs; person boxes always use their drawn extent.
    const least = region.kind === 'child' ? 18 : 0;
    for (const [key, value] of Object.entries({x: region.x - Math.max(0, least - region.width) / 2,
      y: region.y - Math.max(0, least - region.height) / 2,
      width: Math.max(least, region.width), height: Math.max(least, region.height)})) rect.setAttribute(key, value);
    rect.classList.add('cft-hit');
    rect.dataset.person = person.xref;
    rect.dataset.kind = region.kind;
    rect.setAttribute('role', 'button');
    rect.setAttribute('aria-label', person.name);
    rect.setAttribute('aria-haspopup', 'dialog');
    rect.setAttribute('aria-expanded', 'false');
    rect.setAttribute('tabindex', seen.has(person.xref) ? '-1' : '0');
    seen.add(person.xref);
    const open = () => {
      close();
      trigger = rect;
      highlight(person.xref);
      active = showPerson(rect, person, payload, labels, navigate, () => highlight(null));
    };
    rect.addEventListener('click', event => {
      event.stopPropagation();
      clearTimeout(timer);
      // Touch and keyboard do not need a double-click delay.
      if (event.detail === 0 || event.pointerType === 'touch') open();
      else if (event.detail === 1) timer = setTimeout(open, 250);
    }, options);
    rect.addEventListener('dblclick', event => { event.stopPropagation(); root(person, open); }, options);
    rect.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (event.shiftKey && event.key === 'Enter') root(person, open); else open();
      }
    }, options);
    overlay.append(rect);
  }
  scene.append(overlay);
  document.addEventListener('pointerdown', event => {
    if (!active?.popup?.contains(event.target) && !overlay.contains(event.target)) close();
  }, options);
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && active) { event.preventDefault(); close(true); }
  }, options);
  scene.addEventListener('cft:viewport', () => close(), options);
  return {overlay, dispose: () => { close(); controller.abort(); overlay.remove(); }};
}
