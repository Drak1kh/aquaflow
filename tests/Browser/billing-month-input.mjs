import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const source = readFileSync(new URL('../../resources/views/provider/billing.blade.php', import.meta.url), 'utf8');
const expression = source.match(/x-model="monthStart" x-on:input="([^"]+)"/)?.[1];
assert.ok(expression, 'The billing month input must retain its date handler.');
const update = new Function('monthStart', 'dueDate', `const handle = () => { ${expression}; }; handle(); return dueDate;`);

assert.equal(update('2026-02', ''), '2026-02-28');
assert.equal(update('2028-02', ''), '2028-02-29');
assert.equal(update('2026-12', ''), '2026-12-31');
assert.equal(update('', '2026-11-30'), '2026-11-30');
console.log('Billing month input: month end dates, leap year and empty input passed.');
