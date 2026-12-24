<script setup>
import { ref } from 'vue'
import { dueText, isLate, owes, paidBy, reminder, shareLink, whatsapp } from '../bills'
import { money } from '../money'
import ItemList from './ItemList.vue'
import RoundTable from './RoundTable.vue'

defineProps({ bill: Object, busy: Boolean })
const emit = defineEmits(['act', 'copy', 'remove', 'back'])
const confirm = ref(null)
</script>

<template>
  <article class="panel">
    <button class="link back" @click="emit('back')">All bills</button>
    <header>
      <div>
        <h2 tabindex="-1">{{ bill.title }}</h2>
        <p>{{ money(bill.total) }} <span v-if="dueText(bill)" :class="{ late: isLate(bill) }">{{ dueText(bill) }}</span></p>
      </div>
      <button class="btn quiet" @click="emit('copy', shareLink(bill), 'Link copied. Send it to your group.')">Copy link for friends</button>
    </header>
    <div class="cols">
      <RoundTable :bill="bill" />
      <ul class="people">
        <li v-for="p in bill.participants" :key="p.id">
          <div class="row"><strong>{{ p.name }}</strong><strong class="amount">{{ money(p.amount) }}</strong></div>
          <template v-if="owes(p)">
            <button class="ref" @click="emit('copy', p.reference, `Reference for ${p.name} copied`)"><span class="sr">Copy reference </span>{{ p.reference }} <small aria-hidden="true">Copy</small></button>
            <div class="actions">
              <a class="link" :href="whatsapp(reminder(bill, p))" target="_blank" rel="noopener">Remind on WhatsApp</a>
              <button class="link" :disabled="busy" @click="emit('act', p, 'cash', 'POST')">Paid in cash</button>
              <button class="link" :disabled="busy" @click="emit('act', p, 'simulate-payment', 'POST')">Simulate bank payment</button>
            </div>
          </template>
          <p v-else class="paid">{{ paidBy[p.method] }}
            <button v-if="p.method === 'CASH'" class="link" :disabled="busy" @click="emit('act', p, 'cash', 'DELETE')">Undo</button>
          </p>
        </li>
      </ul>
    </div>
    <ItemList :bill="bill" />
    <button class="link danger" @click="confirm.showModal()">Delete this bill</button>
    <dialog ref="confirm" class="small" aria-labelledby="del">
      <h2 id="del">Delete “{{ bill.title }}”?</h2>
      <p>The bill, its payment record and its link will be gone for good.</p>
      <div class="buttons">
        <button class="btn quiet" autofocus @click="confirm.close()">Keep it</button>
        <button class="btn red" @click="confirm.close(); emit('remove', bill)">Delete bill</button>
      </div>
    </dialog>
  </article>
</template>

<style scoped>
.back { display: none; }
header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px 20px; align-items: flex-start; }
h2 { font-size: 1.7rem; overflow-wrap: anywhere; outline: none; }
header p { color: var(--muted); }
header p span { margin-left: 10px; }
.late { color: var(--owe); font-weight: 600; }
.cols { display: grid; grid-template-columns: minmax(220px, 1fr) minmax(0, 1.25fr); gap: 28px; align-items: start; margin: 20px 0 12px; }
.people { list-style: none; margin: 0; padding: 0; }
.people li { padding: 12px 0; border-top: 1px solid var(--line); }
.people li:first-child { border: 0; padding-top: 0; }
.row { display: flex; justify-content: space-between; gap: 12px; overflow-wrap: anywhere; }
.amount { white-space: nowrap; }
.ref { margin: 6px 0 2px; border: 1px solid var(--line); border-radius: 6px; background: var(--mist); padding: 5px 10px; font: 0.88rem ui-monospace, Consolas, monospace; }
.ref small { margin-left: 8px; font: 600 0.8rem Figtree, sans-serif; color: var(--pine); }
.actions { display: flex; flex-wrap: wrap; gap: 0 18px; font-size: 0.94rem; }
.paid { color: var(--paid); font-weight: 600; }
.paid .link { margin-left: 10px; }
.danger { color: var(--error); margin-top: 10px; }
.buttons { display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; margin-top: 20px; }
@media (max-width: 1080px) { .cols { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 860px) { .back { display: inline-block; margin-bottom: 8px; } }
</style>
