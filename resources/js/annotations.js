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
  const fill = () => {
    for (const input of document.querySelectorAll('[data-cft-annotation-key]')) {
      input.value = current[input.dataset.cftAnnotationKey];
    }
  };
  document.addEventListener('show.bs.modal', event => {
    if (event.target.id === 'cft-settings') fill();
  }, {signal: controller.signal});
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-cft-annotation-action]');
    if (!button) return;
    const values = {};
    for (const input of button.closest('[data-cft-annotation-controls]').querySelectorAll('[data-cft-annotation-key]')) {
      values[input.dataset.cftAnnotationKey] = input.value;
    }
    current = annotationOptions(button.dataset.cftAnnotationAction === 'clear' ? {} : values);
    fill();
    window.bootstrap?.Modal.getInstance(document.getElementById('cft-settings'))?.hide();
    redraw();
  }, {signal: controller.signal});
  return {options: () => ({...current}), dispose: () => controller.abort()};
}
