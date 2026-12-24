// Stands in for the Laravel API in the online demo. Everything stays in this browser.
import { sen, splitEqual, splitItems, sum } from './money.js'

const KEY = 'kongsibill-demo'
const rm = (v) => (v / 100).toFixed(2)
const random = (n) => Array.from(crypto.getRandomValues(new Uint8Array(n)), (b) => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[b % 32]).join('')
const day = (offset) => {
  const d = new Date()
  d.setDate(d.getDate() + offset)
  return [d.getFullYear(), d.getMonth() + 1, d.getDate()].map((n) => String(n).padStart(2, '0')).join('-')
}
const pay = (p, method) => Object.assign(p, { status: method ? 'PAID' : 'PENDING', method, paid_at: method && new Date().toISOString() })
const fail = (status, message) => { throw Object.assign(new Error(message), { status, data: { message } }) }

function build(db, { title, total, names, payer = null, items = null, extras = 0, due_on = null }) {
  const shares = items
    ? splitItems(items.map((i) => ({ price: sen(i.price), people: i.people })), sen(extras), names.length)
    : splitEqual(sen(total), names.length)
  if (Math.min(...shares) < 1) fail(422, 'Everyone needs a share of at least RM 0.01.')
  const bill = {
    id: ++db.last, share_token: random(20), title, total: rm(sum(shares)), due_on, items, extras: rm(sen(items ? extras : 0)),
    participants: names.map((name, i) => pay({ id: ++db.last, name, amount: rm(shares[i]), reference: `KB-${random(8)}` }, i === payer ? 'PAYER' : null)),
  }
  db.bills.unshift(bill)
  return bill
}

function sample() {
  const db = { last: 0, signedIn: false, bills: [] }
  const settled = build(db, { title: 'Badminton court', total: 48, names: ['Aina', 'Haziq', 'Ravi', 'Mei Ling'], payer: 0 })
  pay(settled.participants[1], 'BANK'); pay(settled.participants[2], 'BANK'); pay(settled.participants[3], 'CASH')
  const trip = build(db, { title: 'Penang homestay', total: 540, names: ['Aina', 'Haziq', 'Mei Ling', 'Ravi', 'Siti', 'Daniel'], payer: 0, due_on: day(-3) })
  pay(trip.participants[1], 'BANK'); pay(trip.participants[4], 'BANK'); pay(trip.participants[5], 'CASH')
  const supper = build(db, {
    title: 'Mamak supper', names: ['Aina', 'Haziq', 'Mei Ling', 'Ravi'], payer: 0, extras: 4.36, due_on: day(4),
    items: [
      { name: 'Nasi kandar', price: 14.5, people: [1] },
      { name: 'Maggi goreng', price: 8.5, people: [0] },
      { name: 'Roti canai x3', price: 5.4, people: [2, 3] },
      { name: 'Tandoori chicken', price: 16, people: [1, 3] },
      { name: 'Teh tarik x4', price: 10, people: [0, 1, 2, 3] },
    ],
  })
  pay(supper.participants[1], 'BANK')
  return db
}

export async function handle(path, method, body) {
  let db = JSON.parse(localStorage.getItem(KEY) ?? 'null') ?? sample()
  const result = route(db, path, method, body)
  localStorage.setItem(KEY, JSON.stringify(db))
  return result
}

function route(db, path, method, body) {
  const [, area, kind, id, action, personId] = path.split('/')
  if (area === 'auth') { db.signedIn = kind === 'demo'; return null }
  if (kind === 'features') return { demo_login: true }
  if (kind === 'shared') {
    const bill = db.bills.find((b) => b.share_token === id) ?? fail(404, 'Not found')
    if (method === 'POST') {
      const p = bill.participants.find((x) => x.id === Number(personId))
      if (p.status === 'PENDING') pay(p, 'BANK')
      return { status: 'PAID' }
    }
    return { ...bill, owner: 'Aina', can_simulate: true }
  }
  if (!db.signedIn) fail(401, 'Unauthenticated.')
  if (kind === 'me') return { id: 1, name: 'Aina' }
  if (kind === 'bills') {
    if (method === 'POST') return { id: build(db, body).id }
    if (method === 'DELETE') { db.bills = db.bills.filter((b) => b.id !== Number(id)); return null }
    return db.bills
  }
  const people = db.bills.flatMap((b) => b.participants)
  if (kind === 'participants') {
    const p = people.find((x) => x.id === Number(id))
    if (method === 'DELETE') { if (p.method === 'CASH') pay(p, null) }
    else if (p.status === 'PENDING') pay(p, action === 'cash' ? 'CASH' : 'BANK')
    return { status: p.status }
  }
  const owing = people.filter((p) => p.method !== 'PAYER')
  const paid = owing.filter((p) => p.status === 'PAID')
  const total = sum(owing.map((p) => sen(p.amount)))
  const collected = sum(paid.map((p) => sen(p.amount)))
  return { total: total / 100, collected: collected / 100, outstanding: (total - collected) / 100, people: owing.length, paid_count: paid.length }
}
