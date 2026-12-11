// SVG fragment identifiers are document-wide, even when two separate SVG roots are inserted.
const idPattern = /^[a-zA-Z0-9_-]+$/;
const clipPattern = /^url\(#([a-zA-Z0-9_-]+)\)$/;

export function svgReferences(svg) {
  const nodes = [svg, ...svg.querySelectorAll('*')];
  const ids = new Map();
  for (const node of nodes) {
    if (!node.hasAttribute('id')) continue;
    const id = node.getAttribute('id');
    if (!idPattern.test(id) || ids.has(id)) throw new Error('invalid');
    ids.set(id, node);
  }
  for (const node of nodes) {
    if (!node.hasAttribute('clip-path')) continue;
    const match = clipPattern.exec(node.getAttribute('clip-path'));
    const target = match && ids.get(match[1]);
    if (!target || target.localName !== 'clipPath' || target.namespaceURI !== 'http://www.w3.org/2000/svg'
        || node.closest('clipPath')) throw new Error('invalid');
  }
  return {nodes, ids};
}

export function prefixSvgIds(svg, prefix) {
  if (typeof prefix !== 'string' || !idPattern.test(prefix)) throw new Error('invalid');
  const clone = svg.cloneNode(true);
  const {nodes, ids} = svgReferences(clone);
  for (const [id, node] of ids) node.id = prefix + '-' + id;
  for (const node of nodes) {
    const clip = node.getAttribute('clip-path');
    if (clip) node.setAttribute('clip-path', `url(#${prefix}-${clipPattern.exec(clip)[1]})`);
  }
  return clone;
}
