import {attachInteraction} from './interaction.js';
import {attachViewport} from './viewport.js';

export function mountViewer(svg, regions, payload, labels, navigate, focus) {
  const chart = document.getElementById('cft-chart');
  const scene = document.createElement('div');
  scene.className = 'cft-scene';
  const bounds = (svg.getAttribute('viewBox') || '').split(/\s+/).map(Number);
  const width = bounds[2] || parseFloat(svg.getAttribute('width'));
  const height = bounds[3] || parseFloat(svg.getAttribute('height'));
  if (!Number.isFinite(width) || !Number.isFinite(height) || width <= 0 || height <= 0) throw new Error('invalid');
  scene.style.width = `${width}px`;
  scene.style.height = `${height}px`;
  scene.append(svg);
  chart.replaceChildren(scene);
  const interaction = attachInteraction(scene, svg, regions, payload, labels, navigate);
  const viewport = attachViewport(chart, scene, width, height, labels);
  if (focus) {
    const root = payload.request.xref || payload.people_map.root.h;
    [...interaction.overlay.querySelectorAll('[data-person]')].find(item => item.dataset.person === root)?.focus({preventScroll: true});
  }
  return {svg, dispose: () => { interaction.dispose(); viewport.dispose(); scene.remove(); }};
}
