import {localUrl, showPerson} from './person-popover.js';

const ns = 'http://www.w3.org/2000/svg';

// Original SVG is untouched. This sibling SVG is a disposable UI overlay, never an export source.
export function attachInteraction(scene, svg, regions, payload, labels, navigate, compact = false) {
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
    // At least 18 SVG units for small child glyphs; foreground boxes still use their original extent.
    for (const [key, value] of Object.entries({x: region.x - Math.max(0, 18 - region.width) / 2,
      y: region.y - Math.max(0, 18 - region.height) / 2,
      width: Math.max(18, region.width), height: Math.max(18, region.height)})) rect.setAttribute(key, value);
    rect.classList.add('cft-hit');
    rect.dataset.person = person.xref;
    rect.dataset.kind = region.kind;
    rect.setAttribute('role', compact ? 'link' : 'button');
    rect.setAttribute('aria-label', person.name);
    if (!compact) {
      rect.setAttribute('aria-haspopup', 'dialog');
      rect.setAttribute('aria-expanded', 'false');
    }
    rect.setAttribute('tabindex', seen.has(person.xref) ? '-1' : '0');
    seen.add(person.xref);
    const open = () => {
      close();
      if (compact) { navigate(person.url); return; }
      trigger = rect;
      active = showPerson(rect, person, payload, labels, navigate);
    };
    rect.addEventListener('click', event => {
      event.stopPropagation();
      clearTimeout(timer);
      // Touch and keyboard do not need a double-click delay.
      if (compact || event.detail === 0 || event.pointerType === 'touch') open();
      else if (event.detail === 1) timer = setTimeout(open, 250);
    }, options);
    rect.addEventListener('dblclick', event => { event.stopPropagation(); if (!compact) root(person, open); }, options);
    rect.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (!compact && event.shiftKey && event.key === 'Enter') root(person, open); else open();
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
