const ns = 'http://www.w3.org/2000/svg';
export const CITATION = 'Borges, J. (2019). A contextual family tree visualization design. Information Visualization 18(4), 439–454.';
export const DOI = 'https://doi.org/10.1177/1473871619845095';

const element = (tag, attributes = {}, text) => {
  const node = document.createElementNS(ns, tag);
  for (const [key, value] of Object.entries(attributes)) node.setAttribute(key, value);
  if (text !== undefined) node.textContent = text;
  return node;
};

export function localDate(date = new Date()) {
  return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'),
    String(date.getDate()).padStart(2, '0')].join('-');
}

export function filename(family, date = new Date()) {
  const id = String(family).replace(/[^a-zA-Z0-9._-]/g, '_').slice(0, 96);
  return `cft-${id}-${localDate(date)}`;
}

function dimensions(svg) {
  const box = (svg.getAttribute('viewBox') || '').split(/\s+/).map(Number);
  const width = box[2] || parseFloat(svg.getAttribute('width'));
  const height = box[3] || parseFloat(svg.getAttribute('height'));
  if (![width, height].every(value => Number.isFinite(value) && value > 0 && value <= 10000)) {
    throw new Error('invalid');
  }
  return {width, height};
}

function copy(svg, prefix, x, y) {
  const clone = svg.cloneNode(true);
  const ids = new Map([...clone.querySelectorAll('[id]')].map(node => [node.id, prefix + '-' + node.id]));
  if (clone.id) ids.set(clone.id, prefix + '-' + clone.id);
  for (const node of [clone, ...clone.querySelectorAll('*')]) {
    if (node.id) node.id = ids.get(node.id);
    const clip = node.getAttribute('clip-path');
    if (clip) node.setAttribute('clip-path', clip.replace(/url\(#([a-zA-Z0-9_-]+)\)/g,
      (_match, id) => `url(#${ids.get(id) || id})`));
  }
  // Root UI sizing is replaced by explicit intrinsic dimensions, not a viewport transform.
  clone.removeAttribute('style');
  clone.setAttribute('x', x);
  clone.setAttribute('y', y);
  clone.dataset.cftExportPart = prefix;
  return clone;
}

function lines(svg, text, x, y, max = 88, size = 14) {
  const words = String(text).split(/\s+/);
  const context = document.createElement('canvas').getContext('2d');
  if (!context) throw new Error('canvas');
  context.font = `${size}px sans-serif`;
  const fits = value => context.measureText(value).width <= max * size * 0.52;
  let line = '';
  for (const word of words) {
    if (line && !fits(line + ' ' + word)) {
      svg.append(element('text', {x, y, 'font-size': size}, line));
      y += size * 1.5;
      line = '';
    }
    // Break unusually long user-provided words without dropping text.
    let remaining = [...word];
    while (remaining.length > 1 && !fits(remaining.join(''))) {
      if (line) { svg.append(element('text', {x, y, 'font-size': size}, line)); y += size * 1.5; line = ''; }
      let end = 1;
      while (end < remaining.length && fits(remaining.slice(0, end + 1).join(''))) ++end;
      svg.append(element('text', {x, y, 'font-size': size}, remaining.slice(0, end).join('')));
      y += size * 1.5;
      remaining = remaining.slice(end);
    }
    line = line ? line + ' ' + remaining.join('') : remaining.join('');
  }
  svg.append(element('text', {x, y, 'font-size': size}, line));
  return y + size * 1.5;
}

export function exportDocument(plot, legend, payload, config, includeLegend, date = new Date()) {
  const size = dimensions(plot);
  const key = includeLegend ? dimensions(legend) : {width: 0, height: 0};
  const width = size.width + (includeLegend ? key.width + 24 : 0) + 48;
  const svg = element('svg', {xmlns: ns, width, 'font-family': 'sans-serif', fill: '#303030'});
  svg.append(element('title', {}, config.tools.title),
    element('desc', {}, `${config.treeName} | ${localDate(date)} | ${CITATION} ${DOI}`));
  const background = element('rect', {width, height: 1, fill: '#ffffff'});
  svg.append(background);
  let top = lines(svg, config.tools.title + ' — ' + config.treeName, 24, 28, 100, 18);
  top = lines(svg, localDate(date), 24, top, 100, 13) + 12;
  svg.append(copy(plot, 'plot', 24, top));
  let legendBottom = top;
  if (includeLegend) {
    const x = size.width + 48;
    svg.append(copy(legend, 'legend', x, top));
    legendBottom = lines(svg, config.tools.lifespan, x, top + key.height + 20, 72);
    legendBottom = lines(svg, config.tools.conventions, x, legendBottom, 72);
  }
  let bottom = Math.max(top + size.height, legendBottom) + 28;
  bottom = lines(svg, CITATION, 24, bottom, 110, 13);
  bottom = lines(svg, DOI, 24, bottom, 110, 13) + 12;
  svg.setAttribute('height', bottom);
  svg.setAttribute('viewBox', `0 0 ${width} ${bottom}`);
  background.setAttribute('height', bottom);
  return {svg, width, height: bottom, name: filename(payload.request.family, date)};
}
