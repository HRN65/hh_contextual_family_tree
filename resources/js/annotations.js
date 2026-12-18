// View-local only: no URL, profile, history, sessionStorage or localStorage persistence.
export const annotationDefaults = Object.freeze({annotation: '', annotation_anchor_x: 1.5,
  annotation_anchor_y: 25, annotation_width: 30, annotation_font_factor: 1});

export function annotationOptions(values) {
  const result = {...annotationDefaults};
  result.annotation = typeof values.annotation === 'string'
    ? [...values.annotation.replace(/\r\n?/g, '\n')].slice(0, 2000).join('') : '';
  for (const [key, min, max] of [['annotation_anchor_x', 0, 100], ['annotation_anchor_y', 0, 100],
    ['annotation_width', 10, 50], ['annotation_font_factor', 0.5, 2]]) {
    const raw = values[key];
    const number = typeof raw === 'number' || (typeof raw === 'string' && raw.trim() !== '') ? Number(raw) : NaN;
    if (Number.isFinite(number)) result[key] = Math.max(min, Math.min(max, number));
  }
  result.annotation_width = Math.round(result.annotation_width);
  return result;
}

export function attachAnnotations(redraw) {
  let current = {...annotationDefaults};
  const controller = new AbortController();
  const read = section => Object.fromEntries([...section.querySelectorAll('[data-cft-annotation-key]')]
    .map(input => [input.dataset.cftAnnotationKey, input.value]));
  const fill = () => {
    for (const input of document.querySelectorAll('[data-cft-annotation-key]')) {
      input.value = current[input.dataset.cftAnnotationKey];
    }
  };
  document.addEventListener('show.bs.modal', event => {
    if (event.target.id === 'cft-settings') fill();
  }, {signal: controller.signal});
  document.addEventListener('submit', event => {
    if (!event.target.matches('[data-cft-settings-form]') || event.submitter?.matches('[data-cft-settings-reset]')) return;
    const section = event.target.closest('#cft-settings')?.querySelector('[data-cft-annotation-controls]');
    // Applying the complete dialog also applies its annotation draft, in memory only.
    // The following navigation redraws; do not start a second drawing here.
    if (section) current = annotationOptions(read(section));
  }, {signal: controller.signal});
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-cft-annotation-action]');
    if (!button) return;
    const values = read(button.closest('[data-cft-annotation-controls]'));
    const clearing = button.dataset.cftAnnotationAction === 'clear';
    current = annotationOptions(clearing ? {...values, annotation: ''} : values);
    fill();
    if (!clearing) window.bootstrap?.Modal.getInstance(document.getElementById('cft-settings'))?.hide();
    redraw();
  }, {signal: controller.signal});
  return {options: () => ({...current,
    // The form uses distance from the top; the original renderer uses bottom-up coordinates.
    annotation_anchor_y: 100 - current.annotation_anchor_y}), dispose: () => controller.abort()};
}
