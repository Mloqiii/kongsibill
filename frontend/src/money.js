export const money = (v) =>
  'RM ' + Number(v || 0).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

// Same rule as the backend: split in whole sen, leftover sen go to the first people.
export function split(total, count) {
  const cents = Math.round(Number(total) * 100)
  if (!(cents > 0) || count < 1) return []
  const base = Math.floor(cents / count)
  const extra = cents % count
  return Array.from({ length: count }, (_, i) => (base + (i < extra ? 1 : 0)) / 100)
}
