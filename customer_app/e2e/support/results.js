// Summarise test-results/results.json: totals, unexpected results, expected failures with their messages.
const r = require('../test-results/results.json');
const out = [];
(function walk(s, file) {
  for (const spec of s.specs || []) for (const t of spec.tests) {
    const last = t.results.at(-1) || {};
    out.push({ file: spec.file || file, title: spec.title, status: t.status, expected: t.expectedStatus, error: (last.error?.message || '').replace(/\x1b\[[0-9;]*m/g, '').split('\n').filter(Boolean).slice(0, 4).join(' | ') });
  }
  for (const c of s.suites || []) walk(c, c.file || file);
})({ suites: r.suites });
const count = (f) => out.filter(f).length;
console.log('total', out.length, 'passed', count((t) => t.status === 'expected' && t.expected === 'passed'), 'known-bug (expected fail)', count((t) => t.status === 'expected' && t.expected === 'failed'), 'unexpected', count((t) => t.status === 'unexpected'), 'flaky', count((t) => t.status === 'flaky'), 'skipped', count((t) => t.status === 'skipped'), 'duration_s', Math.round(r.stats.duration / 1000));
if (process.argv[2] !== '--short') {
  for (const t of out.filter((x) => x.status !== 'expected')) console.log('!!', t.status, t.file, '>', t.title, '::', t.error);
  for (const t of out.filter((x) => x.status === 'expected' && x.expected === 'failed')) console.log('xfail', t.file, '>', t.title, '::', t.error.slice(0, 220));
}
