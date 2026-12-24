import { money, sen, sum } from './money'

export const owes = (p) => p.status === 'PENDING'
export const isSettled = (b) => !b.participants.some(owes)
export const owed = (list) => sum(list.filter(owes).map((p) => sen(p.amount))) / 100
export const paidBy = { BANK: 'Paid by transfer', CASH: 'Paid in cash', PAYER: 'Paid the bill' }

const today = () => new Date().toLocaleDateString('en-CA') // YYYY-MM-DD in local time
export const isLate = (b) => Boolean(b.due_on) && b.due_on < today() && !isSettled(b)
export const dueText = (b) => {
  if (!b.due_on || isSettled(b)) return ''
  const date = new Date(b.due_on + 'T00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })
  return b.due_on === today() ? 'Due today' : isLate(b) ? `Was due ${date}` : `Due ${date}`
}

// After the # so it works on any host, and the token never reaches a server log
export const shareLink = (b) => `${location.origin}${location.pathname}#/s/${b.share_token}`
export const whatsapp = (text) => `https://wa.me/?text=${encodeURIComponent(text)}`
export const reminder = (b, p) =>
  `Hi ${p.name}, your share of "${b.title}" is ${money(p.amount)}. Please use reference ${p.reference} when you pay. Details: ${shareLink(b)}`
