// Transient technical diagnostics only; never record names, XREFs, URLs or response bodies.
export function loadDiagnostics(status, getConfig) {
  let began = 0;
  let elapsed = 0;
  let clock;
  let phase = 'data';
  let fields = {};
  let line;
  const seconds = ms => `${(ms / 1000).toFixed(1)}s`;
  const now = () => performance.now() - began;
  const draw = () => {
    if (!line || !status.contains(line)) {
      line = document.createElement('small');
      line.className = 'd-block text-break';
      status.append(line);
    }
    const config = getConfig();
    line.textContent = [`CFT ${config.moduleVersion || '?'}`, `g=${config.generations ?? '?'}`,
      `phase=${phase}`, `t=${seconds(clock ? now() : elapsed)}`, 'limit=30s',
      ...Object.entries(fields).map(([key, value]) => `${key}=${value}`)].join(' | ');
  };
  const freeze = () => { elapsed = now(); clearInterval(clock); clock = null; };
  return {
    start(request = 'data') {
      freeze(); began = performance.now(); elapsed = 0; phase = 'data';
      fields = {request, HTTP: 'pending'};
      clock = setInterval(draw, 1000);
    },
    freeze,
    report(code) {
      if (['data', 'runtime', 'drawing'].includes(code)) phase = code;
      if (['ready', 'cancelled', 'network', 'timeout', 'runtimeError', 'invalid', 'noRoot', 'unavailable'].includes(code)) {
        freeze();
      }
      draw();
    },
    response(response) {
      fields.HTTP = response.status;
      fields.headers = seconds(now());
      // Only accept our fixed numeric Server-Timing entries, never reflect arbitrary header text.
      const timing = response.headers.get('Server-Timing') || '';
      for (const match of timing.matchAll(/(?:^|,\s*)(read|details|json|total);dur=(\d+(?:\.\d+)?)(?=,|$)/g)) {
        fields[`server-${match[1]}`] = `${match[2]}ms`;
      }
    },
    payload(payload, bytes) {
      fields.data = seconds(now()); fields.KiB = (bytes / 1024).toFixed(1);
      fields.people = Object.keys(payload.people_map?.people || {}).length;
      fields.families = Object.keys(payload.families || {}).length;
    },
    worker(reused) { fields.worker = reused ? 'warm' : 'cold'; },
  };
}
