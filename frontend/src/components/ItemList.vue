<script setup>
import { money } from '../money'
defineProps({ bill: Object })
const who = (bill, item) => item.people.length === bill.participants.length ? 'Everyone' : item.people.map((i) => bill.participants[i].name).join(', ')
</script>

<template>
  <details v-if="bill.items">
    <summary>What was ordered</summary>
    <ul>
      <li v-for="(item, i) in bill.items" :key="i"><span>{{ item.name }}<small>{{ who(bill, item) }}</small></span><span>{{ money(item.price) }}</span></li>
      <li v-if="Number(bill.extras)"><span>Service charge and tax<small>Shared by how much each person ordered</small></span><span>{{ money(bill.extras) }}</span></li>
      <li class="total"><span>Total</span><span>{{ money(bill.total) }}</span></li>
    </ul>
  </details>
</template>

<style scoped>
summary { cursor: pointer; font-weight: 600; padding: 8px 0; width: max-content; }
ul { list-style: none; margin: 0; padding: 0; }
li { display: flex; justify-content: space-between; gap: 16px; padding: 8px 0; border-top: 1px dashed var(--line); overflow-wrap: anywhere; }
li span:last-child { white-space: nowrap; }
small { display: block; color: var(--muted); font-size: 0.88rem; }
.total { font-weight: 700; border-top: 2px solid var(--ink); }
</style>
