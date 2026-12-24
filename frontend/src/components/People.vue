<script setup>
import { computed } from 'vue'
import { isLate, owed, owes, reminder, whatsapp } from '../bills'
import { money } from '../money'

const props = defineProps({ bills: Array })
defineEmits(['open'])
const people = computed(() => {
  const found = new Map()
  for (const bill of props.bills) for (const p of bill.participants.filter(owes)) {
    const key = p.name.toLowerCase()
    if (!found.has(key)) found.set(key, { name: p.name, shares: [] })
    found.get(key).shares.push({ bill, p })
  }
  return [...found.values()].map((x) => ({ ...x, total: owed(x.shares.map((s) => s.p)) })).sort((a, b) => b.total - a.total)
})
const message = ({ name, total, shares }) => shares.length === 1 ? reminder(shares[0].bill, shares[0].p)
  : `Hi ${name}, you owe ${money(total)} in total:\n` + shares.map(({ bill, p }) => `- ${bill.title}: ${money(p.amount)}, reference ${p.reference}`).join('\n')
</script>

<template>
  <div v-if="!people.length" class="panel empty"><h2>Nobody owes you anything</h2><p>People appear here when they have a share to pay.</p></div>
  <ul v-else>
    <li v-for="x in people" :key="x.name" class="panel">
      <div class="head"><h3>{{ x.name }}</h3><strong>{{ money(x.total) }}</strong></div>
      <div class="meter" aria-hidden="true"><span :style="{ width: (x.total / people[0].total) * 100 + '%' }" /></div>
      <button v-for="s in x.shares" :key="s.p.id" class="share" @click="$emit('open', s.bill.id)">
        <span>{{ s.bill.title }} <small v-if="isLate(s.bill)">Late</small></span><span>{{ money(s.p.amount) }}</span>
      </button>
      <a class="link" :href="whatsapp(message(x))" target="_blank" rel="noopener">Remind {{ x.name }} on WhatsApp</a>
    </li>
  </ul>
</template>

<style scoped>
ul { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 16px; align-items: start; }
.head { display: flex; justify-content: space-between; gap: 12px; font-size: 1.25rem; overflow-wrap: anywhere; }
.head strong { font-family: var(--display); white-space: nowrap; }
.meter { height: 8px; border-radius: 4px; background: var(--mist); margin: 10px 0; }
.meter span { display: block; height: 100%; border-radius: 4px; background: #c96a1b; }
.share { display: flex; justify-content: space-between; gap: 12px; width: 100%; border: 0; border-top: 1px solid var(--line); background: none; padding: 10px 0; text-align: left; overflow-wrap: anywhere; }
.share:hover { color: var(--pine); }
.share span:last-child { white-space: nowrap; }
small { color: var(--owe); font-weight: 700; margin-left: 4px; }
</style>
