import {prefixSvgIds} from './svg-ids.js';
import {attachInteraction} from './interaction.js';
import {attachViewport} from './viewport.js';
import {attachLegend} from './legend.js';
import {attachExport} from './export.js';

let instance = 0;

export function mountViewer(svg, regions, payload, config, navigate, focus, legendSvg) {
  const scope = ++instance;
  svg = prefixSvgIds(svg, 'cft-chart-' + scope);
  legendSvg = prefixSvgIds(legendSvg, 'cft-legend-' + scope);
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
  const interaction = attachInteraction(scene, svg, regions, payload, config.interaction,
    navigate, config.compact === true);
  const viewport = attachViewport(chart, scene, width, height, config.interaction);
  const legend = config.compact ? null : attachLegend(legendSvg);
  const download = config.compact ? null : attachExport(svg, legendSvg, payload, config);
  if (focus) {
    const root = payload.request.xref || payload.people_map.root.h;
    [...interaction.overlay.querySelectorAll('[data-person]')].find(item => item.dataset.person === root)?.focus({preventScroll: true});
  }
  return {svg, dispose: () => {
    interaction.dispose(); viewport.dispose(); legend?.dispose(); download?.dispose(); scene.remove();
  }};
}
