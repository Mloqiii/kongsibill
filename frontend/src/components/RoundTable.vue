<script setup>
// A bill as a shared table: one plate per person, which turns green when they pay.
import { computed } from 'vue'
import { isSettled, owed, owes } from '../bills'
import { money } from '../money'

const props = defineProps({ bill: Object })
const plates = computed(() => {
  const list = props.bill.participants
  const r = Math.min(34, (Math.PI * 132) / list.length - 2)
  return list.map((p, i) => {
    const angle = (i / list.length) * 2 * Math.PI - Math.PI / 2
    const words = p.name.split(/\s+/)
    return {
      ...p, r, x: 180 + 132 * Math.cos(angle), y: 180 + 132 * Math.sin(angle),
      initials: (words.length > 1 ? words[0][0] + words.at(-1)[0] : p.name.slice(0, 2)).toUpperCase(),
    }
  })
})
const paid = computed(() => props.bill.participants.filter((p) => !owes(p)).length)
const label = computed(() => `${paid.value} of ${props.bill.participants.length} have paid. ${money(owed(props.bill.participants))} still owed.`)
</script>

<template>
  <svg viewBox="0 0 360 360" role="img" :aria-label="label">
    <circle cx="180" cy="180" r="176" class="top" />
    <circle cx="180" cy="180" r="84" class="tray" />
    <template v-if="isSettled(bill)">
      <text x="180" y="180" class="big">All paid</text>
      <text x="180" y="204">{{ money(bill.total) }}</text>
    </template>
    <template v-else>
      <text x="180" y="164">Still owed</text>
      <text x="180" y="192" class="big">{{ money(owed(bill.participants)) }}</text>
      <text x="180" y="215">{{ paid }} of {{ bill.participants.length }} paid</text>
    </template>
    <g v-for="p in plates" :key="p.id" :class="['plate', { paid: !owes(p) }]" :transform="`translate(${p.x} ${p.y})`">
      <title>{{ p.name }}: {{ money(p.amount) }}, {{ owes(p) ? 'owes' : 'paid' }}</title>
      <circle :r="p.r" class="rim" />
      <circle :r="p.r * 0.74" class="well" />
      <text :y="p.r * 0.2" :style="{ fontSize: p.r * 0.56 + 'px' }">{{ p.initials }}</text>
      <g v-if="!owes(p)" :transform="`translate(${p.r * 0.72} ${-p.r * 0.72}) scale(${p.r / 34})`">
        <circle r="11" class="badge" /><path d="M-5 0l3.5 4L5-4" />
      </g>
    </g>
  </svg>
</template>

<style scoped>
svg { display: block; width: 100%; max-width: 360px; margin: 0 auto; }
.top { fill: var(--table); stroke: var(--table-edge); stroke-width: 7; }
.tray { fill: var(--paper); stroke: var(--table-edge); stroke-width: 2; }
text { text-anchor: middle; fill: var(--muted); font-size: 14px; }
.big { font: 700 25px var(--display); fill: var(--ink); }
.rim { fill: #fff; stroke: #c96a1b; stroke-width: 3; stroke-dasharray: 5 4; }
.well { fill: #fdf0e3; }
.plate text { fill: #5c2f06; font-weight: 700; font-family: var(--display); }
.rim, .well { transition: fill 0.4s, stroke 0.4s; }
.paid .rim { stroke: #11724f; stroke-dasharray: none; }
.paid .well { fill: #11724f; }
.paid text { fill: #fff; }
.badge { fill: #11724f; stroke: #fff; stroke-width: 2; }
path { fill: none; stroke: #fff; stroke-width: 2.5; stroke-linecap: round; stroke-linejoin: round; }
</style>
