// Server-provided details stay outside the Worker and are inserted as text, never HTML.
export function localUrl(value) {
  if (typeof value !== 'string' || value === '') return null;
  try {
    const url = new URL(value, location.href);
    return url.origin === location.origin && ['http:', 'https:'].includes(url.protocol) ? url.href : null;
  } catch { return null; }
}

const node = (tag, text, className = '') => {
  const element = document.createElement(tag);
  element.textContent = text;
  element.className = className;
  return element;
};

function link(text, value) {
  const href = localUrl(value);
  const element = node(href ? 'a' : 'span', text);
  if (href) element.href = href;
  return element;
}

function events(container, facts, labels, family = null) {
  for (const fact of facts || []) {
    const row = node('p', '', 'mb-1');
    row.append(node('strong', fact.label + ': '), document.createTextNode(fact.date || ''));
    if (family) {
      row.append(document.createTextNode(fact.date ? ' — ' : ''), link(family.label, family.url));
    }
    for (const entry of fact.places ?? (fact.place ? [fact.place] : [])) {
      row.append(document.createTextNode(' — '));
      const place = link(entry.label, entry.url);
      place.dataset.cftPlace = '';
      place.title = entry.full_name || labels.place;
      row.append(place);
    }
    container.append(row);
  }
}

export function personContent(person, payload, labels, navigate) {
  const content = node('div', '', 'cft-person-details');
  for (const notice of person.notices || []) {
    content.append(node('p', notice, 'alert alert-warning py-1 mb-2'));
  }
  const timeline = (person.events || []).map(fact => ({fact, family: null}));
  const familiesWithoutEvents = [];
  const families = (person.families || []).map(id => payload.families?.[id]).filter(Boolean);
  for (const family of families) {
    const names = family.partners.filter(partner => partner.xref !== person.xref).map(partner => partner.name);
    const context = {label: names.join(' + ') || family.xref, url: family.url};
    if (family.events?.length) {
      timeline.push(...family.events.map(fact => ({fact, family: context})));
    } else {
      familiesWithoutEvents.push(context);
    }
  }
  const sortValue = entry => Number.isFinite(entry.fact.sort_value) ? entry.fact.sort_value : Infinity;
  timeline.sort((a, b) => sortValue(a) === sortValue(b) ? 0 : sortValue(a) - sortValue(b));
  for (const entry of timeline) events(content, [entry.fact], labels, entry.family);
  for (const family of familiesWithoutEvents) {
    const row = node('p', '', 'mb-1');
    row.append(link(family.label, family.url));
    content.append(row);
  }
  const actions = node('div', '', 'd-flex flex-wrap gap-2 mt-2');
  let choice;
  const rootUrl = localUrl(person.root_url);
  if (rootUrl && families.length > 1) {
    const label = node('label', labels.partner, 'd-block mt-2');
    choice = document.createElement('select');
    choice.className = 'form-select form-select-sm';
    choice.dataset.cftRootFamily = '';
    for (const family of families) {
      const names = family.partners.filter(partner => partner.xref !== person.xref).map(partner => partner.name);
      choice.add(new Option(names.join(' + '), family.xref));
    }
    if (families.some(family => family.xref === payload.request.family)) choice.value = payload.request.family;
    label.append(choice);
    content.append(label);
  }
  if (rootUrl) {
    const isFocus = payload.people_map?.selection?.focus === person.xref;
    const button = node('button', isFocus ? labels.ownFamilyRoot : labels.root, 'btn btn-sm btn-primary');
    button.type = 'button';
    button.dataset.cftMakeRoot = '';
    button.addEventListener('click', () => {
      const url = new URL(rootUrl);
      if (choice) url.searchParams.set('family', choice.value);
      navigate(url.href);
    });
    actions.append(button);
  }
  // The core person page supplies its ordinary editing actions according to canEdit().
  // Do not add a duplicate button or expose a raw-editor link from older payloads.
  if (localUrl(person.url)) {
    const action = link(labels.person, person.url);
    action.className = 'btn btn-sm btn-outline-secondary';
    actions.append(action);
  }
  content.append(actions);
  return content;
}

export function showPerson(anchor, person, payload, labels, navigate) {
  const content = personContent(person, payload, labels, navigate);
  const title = document.createElement('span');
  title.append(link(person.name, person.url));
  const close = node('button', labels.close, 'btn btn-sm btn-outline-secondary mt-2');
  close.type = 'button';
  close.dataset.cftClose = '';
  const popover = new window.bootstrap.Popover(anchor, {
    html: true, trigger: 'manual', placement: 'auto', container: document.getElementById('cft-viewer'),
    customClass: 'cft-popover', title, content, animation: false,
  });
  let disposed = false;
  const dispose = () => {
    if (disposed) return;
    disposed = true;
    popover.dispose();
    anchor.setAttribute('aria-expanded', 'false');
    anchor.removeAttribute('aria-controls');
  };
  close.addEventListener('click', () => { dispose(); anchor.focus(); });
  content.append(close);
  popover.show();
  anchor.setAttribute('aria-expanded', 'true');
  const popup = document.getElementById(anchor.getAttribute('aria-describedby'));
  if (popup) {
    // Extension palettes may style body directly while leaving Bootstrap variables light.
    // Sample the actual page, not the intentionally white chart underneath the anchor.
    const bodyStyle = getComputedStyle(document.body);
    let background = null;
    for (let element = document.body; element; element = element.parentElement) {
      const color = getComputedStyle(element).backgroundColor;
      if (color !== 'transparent' && color !== 'rgba(0, 0, 0, 0)') { background = color; break; }
    }
    popup.style.setProperty('--cft-popover-color', bodyStyle.color);
    if (background) popup.style.setProperty('--cft-popover-bg', background);
    anchor.setAttribute('aria-controls', popup.id);
    popup.setAttribute('role', 'dialog');
    popup.setAttribute('aria-modal', 'false');
    popup.setAttribute('aria-label', person.name);
    popup.querySelector('a,button')?.focus();
  }
  return {dispose, popup};
}
