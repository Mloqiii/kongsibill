import { test } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { splitEqual, splitItems } from './money.js'
import { handle } from './demo.js'

const cases = JSON.parse(readFileSync(new URL('../../backend/tests/split-cases.json', import.meta.url)))

test('splits match the back end', () => {
  for (const c of cases.equal) assert.deepEqual(splitEqual(c.sen, c.people), c.shares)
  for (const c of cases.byItem) assert.deepEqual(splitItems(c.items, c.extras, c.people), c.shares)
})

test('the browser demo keeps totals right', async () => {
  const saved = {}
  globalThis.localStorage = { getItem: (k) => saved[k] ?? null, setItem: (k, v) => (saved[k] = v) }
  await handle('/auth/demo', 'POST')
  const before = await handle('/api/dashboard', 'GET')
  await handle('/api/bills', 'POST', { title: 'Tea', total: 10, names: ['Aina', 'Ravi', 'Mei'], payer: 0 })
  const [bill] = await handle('/api/bills', 'GET')
  assert.deepEqual(bill.participants.map((p) => p.amount), ['3.34', '3.33', '3.33'])
  assert.equal((await handle('/api/dashboard', 'GET')).total, Math.round((before.total + 6.66) * 100) / 100)

  const cash = `/api/participants/${bill.participants[1].id}/cash`
  await handle(cash, 'POST')
  assert.equal((await handle(`/api/shared/${bill.share_token}`, 'GET')).participants[1].method, 'CASH')
  await handle(cash, 'DELETE')
  await handle(`/api/bills/${bill.id}`, 'DELETE')
  assert.deepEqual(await handle('/api/dashboard', 'GET'), before)
})
