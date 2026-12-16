export const runtimePhases = new Set(['worker', 'wasm', 'pyodide-import', 'pyodide-load',
  'sources', 'python-init', 'python-draw']);

const pythonPhase = phase => phase === 'python-init' || phase === 'python-draw';
const safeName = name => typeof name === 'string' && /^[A-Za-z][A-Za-z0-9_.]{0,79}$/.test(name) ? name : 'Error';

// Diagnostic text is only accepted before genealogy enters Python. Strip URL queries/fragments.
export function runtimeFailure(value, fallback = 'worker') {
  const phase = runtimePhases.has(value?.phase) ? value.phase : fallback;
  const name = safeName(value?.name);
  const detail = pythonPhase(phase) ? '' : String(value?.detail || '').slice(0, 1200)
    .replace(/https?:\/\/[^\s'"<>]+/g, raw => {
      try { return new URL(raw).pathname.split('/').pop() || 'runtime'; } catch { return 'runtime'; }
    }).replace(/\p{Cc}+/gu, ' ');
  return {phase, name, detail};
}

export function logRuntimeFailure(value, fallback = 'worker') {
  const error = runtimeFailure(value, fallback);
  console.error('[CFT]', error.phase, error.name, error.detail);
  return error;
}

export function workerFailure(event, phase = 'worker') {
  let filename = '';
  try { filename = new URL(event.filename, location.href).pathname.split('/').pop(); } catch { /* No filename. */ }
  return runtimeFailure({phase, name: event.error?.name || 'Error',
    detail: [event.message || '', filename, Number.isInteger(event.lineno) ? `line ${event.lineno}` : '']
      .filter(Boolean).join('; ')});
}
