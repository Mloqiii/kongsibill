export const money = (v) =>
  'RM ' + Number(v || 0).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
export const sen = (v) => Math.round(Number(v) * 100) || 0
export const sum = (list) => list.reduce((a, b) => a + b, 0)

// Same rules as backend/app/Services/BillSplitter.php: whole sen only, so shares always add up.
export function splitEqual(total, people) {
  const base = Math.floor(total / people)
  const extra = total % people
  return Array.from({ length: people }, (_, i) => base + (i < extra ? 1 : 0))
}

// items: [{ price, people: [positions] }]. Service charge and tax follow what each person ordered.
export function splitItems(items, extras, people) {
  const shares = Array(people).fill(0)
  for (const item of items) splitEqual(item.price, item.people.length).forEach((s, i) => (shares[item.people[i]] += s))
  const subtotal = sum(shares)
  if (!subtotal) return shares
  const added = shares.map((s) => Math.floor((extras * s) / subtotal))
  const order = shares.map((s, i) => [(extras * s) % subtotal, i]).sort((a, b) => b[0] - a[0] || a[1] - b[1])
  order.slice(0, extras - sum(added)).forEach(([, i]) => added[i]++)
  return shares.map((s, i) => s + added[i])
}
