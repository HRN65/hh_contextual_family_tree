import {svgReferences} from './svg-ids.js';

// Only the reviewed SVG vocabulary of the pinned Cairo replacement is accepted.
// Text remains text; external resources, scripts, event handlers and foreign markup are rejected.
const tags = new Set(['svg', 'defs', 'clipPath', 'g', 'path', 'rect', 'text', 'tspan', 'circle', 'line']);
const attributes = new Set(['xmlns', 'viewBox', 'width', 'height', 'x', 'y', 'x1', 'x2', 'y1', 'y2',
  'cx', 'cy', 'r', 'd', 'fill', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-dasharray',
  'stroke-dashoffset', 'stroke-opacity', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit',
  'font-family', 'font-size', 'font-weight', 'font-style', 'text-anchor', 'transform', 'clip-path',
  'id', 'style', 'data-gramplet-drawing', 'fill-rule', 'clip-rule', 'text-decoration']);

export function validateSvg(result, people) {
  if (typeof result.svg !== 'string' || result.svg.length > 8 * 1024 * 1024
      || !Array.isArray(result.regions) || result.regions.length > 20000
      || /<!DOCTYPE|<!ENTITY/i.test(result.svg)) throw new Error('invalid');
  const parsed = new DOMParser().parseFromString(result.svg, 'image/svg+xml');
  const svg = parsed.documentElement;
  if (svg.localName !== 'svg' || parsed.querySelector('parsererror')) throw new Error('invalid');
  const nodes = [svg, ...svg.querySelectorAll('*')];
  if (nodes.length > 100000) throw new Error('invalid');
  for (const node of nodes) {
    if (node.namespaceURI !== 'http://www.w3.org/2000/svg' || !tags.has(node.localName)) throw new Error('invalid');
    for (const attribute of node.attributes) {
      const value = attribute.value;
      if (attribute.name === 'xmlns' && attribute.namespaceURI === 'http://www.w3.org/2000/xmlns/'
          && node === svg && value === 'http://www.w3.org/2000/svg') continue;
      if (attribute.name === 'xml:space' && attribute.namespaceURI === 'http://www.w3.org/XML/1998/namespace'
          && ['preserve', 'default'].includes(value)) continue;
      if (attribute.namespaceURI !== null) throw new Error('invalid');
      if (['fill-rule', 'clip-rule'].includes(attribute.name)) {
        if (node.localName !== 'path' || !['nonzero', 'evenodd'].includes(value)
            || (attribute.name === 'clip-rule' && node.parentElement?.localName !== 'clipPath')) {
          throw new Error('invalid');
        }
      }
      if (attribute.name === 'text-decoration'
          && (!['text', 'tspan'].includes(node.localName) || value !== 'underline')) throw new Error('invalid');
      if (value.includes('\\')) throw new Error('invalid');
      if (!attributes.has(attribute.localName) || /[<>]|(?:javascript|data|https?|file):|@import|expression\s*\(/i.test(value)) {
        throw new Error('invalid');
      }
      // Only local clip references may use url(); font/style content cannot load resources.
      if (/url\s*\(/i.test(value) && (attribute.localName !== 'clip-path'
          || !/^url\(#[a-zA-Z0-9_-]+\)$/.test(value))) throw new Error('invalid');
      if (attribute.localName === 'style' && value !== 'max-width:100%;height:auto'
          && !/^(?:white-space\s*:\s*pre\s*;?\s*)?$/.test(value)) {
        throw new Error('invalid');
      }
    }
  }
  svgReferences(svg);
  const regions = result.regions.map(region => {
    if (!region || !people.has(region.person_id) || !['person', 'child', 'label'].includes(region.kind)
        || !['x', 'y', 'width', 'height'].every(key => Number.isFinite(region[key]) && Math.abs(region[key]) <= 100000)
        || region.width <= 0 || region.height <= 0) throw new Error('invalid');
    return {...region};
  });
  return {svg: document.importNode(svg, true), regions};
}
