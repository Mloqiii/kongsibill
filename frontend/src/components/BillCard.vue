<script setup>
import { computed } from 'vue'
import { money } from '../money'

const props = defineProps({ bill: Object, busy: Number })
const emit = defineEmits(['pay', 'copy'])
const paid = computed(() => props.bill.participants.filter((p) => p.status === 'PAID').length)
const settled = computed(() => paid.value === props.bill.participants.length)
const reminder = (p) =>
  `Hi ${p.name}, your share of "${props.bill.title}" is ${money(p.amount)}. Please use reference ${p.reference} when you pay.`
</script>

<template>
  <article class="panel">
    <header>
      <h3>{{ bill.title }}</h3>
      <strong>{{ money(bill.total) }}</strong>
    </header>
    <p class="state" :class="{ done: settled }">
      {{ settled ? 'Settled. Everyone has paid.' : `${paid} of ${bill.participants.length} paid` }}
    </p>
    <!-- one segment per person, sized by their share -->
    <div class="bar" aria-hidden="true">
      <span v-for="p in bill.participants" :key="p.id" :class="{ on: p.status === 'PAID' }" :style="{ flexGrow: Number(p.amount) }" />
    </div>
    <ul>
      <li v-for="p in bill.participants" :key="p.id">
        <span class="name">{{ p.name }}</span>
        <span class="amount">{{ money(p.amount) }}</span>
        <button class="ref" :title="`Copy reference ${p.reference}`" @click="emit('copy', p.reference, 'Reference copied')">
          {{ p.reference }} <small>Copy</small>
        </button>
        <span v-if="p.status === 'PAID'" class="actions paid">Paid</span>
        <span v-else class="actions">
          <button class="link" @click="emit('copy', reminder(p), `Reminder for ${p.name} copied`)">Copy reminder</button>
          <button class="link" :disabled="busy === p.id" @click="emit('pay', p.id)">Simulate payment</button>
        </span>
      </li>
    </ul>
  </article>
</template>

<style scoped>
header { display: flex; justify-content: space-between; gap: 16px; align-items: baseline; }
h3 { font-size: 1.2rem; overflow-wrap: anywhere; }
header strong { font: 700 1.2rem var(--display); white-space: nowrap; }
.state { margin: 4px 0 10px; color: var(--muted); }
.state.done { color: var(--paid); font-weight: 600; }
.bar { display: flex; gap: 3px; height: 10px; }
.bar span { flex-basis: 0; border-radius: 2px; background: #dde5e1; transition: background-color 0.4s; }
.bar span.on { background: var(--paid); }
ul { list-style: none; margin: 14px 0 0; padding: 0; }
li { display: grid; grid-template-columns: minmax(0, 1fr) 90px 150px; gap: 4px 14px; align-items: center; padding: 12px 0 8px; border-top: 1px dashed var(--line); }
.name { font-weight: 600; overflow-wrap: anywhere; }
.amount { text-align: right; }
.ref { display: flex; justify-content: space-between; align-items: center; border: 1px solid var(--line); border-radius: 6px; background: var(--mist); padding: 4px 8px; font: 0.85rem ui-monospace, Consolas, monospace; }
.ref small { font: 600 0.75rem Figtree, sans-serif; color: var(--pine); }
.actions { grid-column: 1 / -1; display: flex; flex-wrap: wrap; gap: 4px 18px; font-size: 0.9rem; }
.paid { color: var(--paid); font-weight: 600; }
@media (max-width: 460px) {
  li { grid-template-columns: 1fr auto; }
  .ref { grid-column: 1 / -1; }
}
</style>
