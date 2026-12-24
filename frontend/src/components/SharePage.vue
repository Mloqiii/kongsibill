<script setup>
// What a friend sees when they open the link. No login needed.
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { api } from '../api'
import { dueText, isLate, owes, paidBy } from '../bills'
import { money } from '../money'
import ItemList from './ItemList.vue'
import RoundTable from './RoundTable.vue'

const props = defineProps({ token: String })
const emit = defineEmits(['copy'])
const bill = ref(null), problem = ref(''), chosen = ref(null), busy = ref(false)
const me = computed(() => bill.value?.participants.find((p) => p.id === chosen.value))
let timer

async function load() {
  try {
    bill.value = await api(`/api/shared/${encodeURIComponent(props.token)}`)
    problem.value = ''
  } catch (e) {
    problem.value = e.status === 404 ? 'This bill does not exist, or it was deleted.' : "Can't reach the server. Trying again."
    if (e.status === 404) { bill.value = null; clearInterval(timer) }
  }
}
async function pay() {
  busy.value = true
  try {
    await api(`/api/shared/${encodeURIComponent(props.token)}/participants/${me.value.id}/simulate-payment`, { method: 'POST' })
    await load()
  } catch (e) { problem.value = `The payment did not go through: ${e.message}` } finally { busy.value = false }
}
onMounted(() => { load(); timer = setInterval(load, 5000) })
onUnmounted(() => clearInterval(timer))
</script>

<template>
  <main>
    <p class="brand">KongsiBill</p>
    <p v-if="problem" class="panel error" role="alert">{{ problem }}</p>
    <p v-else-if="!bill">Loading the bill…</p>
    <article v-if="bill" class="panel">
      <h1>{{ bill.title }}</h1>
      <p class="from">{{ bill.owner }} is splitting {{ money(bill.total) }}. <strong v-if="dueText(bill)" :class="{ late: isLate(bill) }">{{ dueText(bill) }}.</strong></p>
      <RoundTable :bill="bill" />
      <h2>Which one is you?</h2>
      <div class="names" role="group" aria-label="Choose your name">
        <button v-for="p in bill.participants" :key="p.id" :aria-pressed="chosen === p.id" @click="chosen = p.id">{{ p.name }}</button>
      </div>
      <section v-if="me" class="mine" aria-live="polite">
        <template v-if="owes(me)">
          <p>Your share</p><p class="amount">{{ money(me.amount) }}</p>
          <p>Put this reference on your transfer so it can be matched to you:</p>
          <button class="ref" @click="emit('copy', me.reference, 'Reference copied')"><span class="sr">Copy reference </span>{{ me.reference }} <small aria-hidden="true">Copy</small></button>
          <button v-if="bill.can_simulate" class="btn" :disabled="busy" @click="pay">Simulate my bank payment</button>
        </template>
        <p v-else class="done">{{ paidBy[me.method] }}. You owe nothing, {{ me.name }}.</p>
      </section>
      <ItemList :bill="bill" />
    </article>
    <p class="note">Demo project: the bank is simulated and no real money moves.</p>
  </main>
</template>

<style scoped>
main { max-width: 520px; margin: 0 auto; padding: 24px 16px 60px; display: grid; gap: 16px; }
.brand { font: 700 1.3rem var(--display); color: var(--pine); }
h1 { font-size: 2rem; overflow-wrap: anywhere; }
h2 { font-size: 1.25rem; margin: 22px 0 10px; }
.from { margin: 4px 0 18px; color: var(--muted); }
.late { color: var(--owe); }
.names { display: flex; flex-wrap: wrap; gap: 8px; }
.names button { border: 1px solid var(--line); border-radius: 99px; background: none; padding: 8px 18px; min-height: 44px; font-weight: 600; }
.names button[aria-pressed='true'] { background: var(--pine); border-color: var(--pine); color: var(--on); }
.mine { background: var(--soft); border-radius: 12px; padding: 18px; margin: 18px 0 10px; display: grid; gap: 8px; }
.amount { font: 700 2.3rem/1 var(--display); }
.ref { display: flex; justify-content: space-between; align-items: center; border: 1px solid var(--pine); border-radius: 8px; background: var(--paper); padding: 11px 14px; font: 600 1.15rem ui-monospace, Consolas, monospace; }
.ref small { font: 600 0.95rem Figtree, sans-serif; color: var(--pine); }
.done { color: var(--paid); font-weight: 600; }
.note { color: var(--muted); font-size: 0.9rem; text-align: center; }
</style>
