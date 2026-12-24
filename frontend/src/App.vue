<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { api } from './api'
import { money } from './money'
import SignIn from './components/SignIn.vue'
import NewBill from './components/NewBill.vue'
import BillCard from './components/BillCard.vue'

const ready = ref(false)
const features = ref({ demo_login: false })
const user = ref(null)
const bills = ref([])
const dash = ref(null)
const loaded = ref(false)
const offline = ref(false)
const error = ref('')
const toast = ref('')
const busy = ref(null)
const filter = ref('All')
const search = ref('')
let timer = null
let toastTimer = null

const isSettled = (b) => b.participants.every((p) => p.status === 'PAID')
const shown = computed(() =>
  bills.value.filter((b) =>
    (filter.value === 'All' || (filter.value === 'Settled') === isSettled(b)) &&
    (b.title + ' ' + b.participants.map((p) => p.name).join(' ')).toLowerCase().includes(search.value.trim().toLowerCase())))
const percent = computed(() => (dash.value?.total ? Math.round((dash.value.collected / dash.value.total) * 100) : 0))

function notify(message) {
  toast.value = message
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => (toast.value = ''), 3500)
}

const pending = (list) => new Set(list.flatMap((b) => b.participants).filter((p) => p.status === 'PENDING').map((p) => p.id))

async function load() {
  try {
    const [list, totals] = await Promise.all([api('/api/bills'), api('/api/dashboard')])
    // announce payments that arrived since the last check
    const waiting = pending(bills.value)
    const arrived = list.flatMap((b) => b.participants).filter((p) => p.status === 'PAID' && waiting.has(p.id))
    if (arrived.length === 1) notify(`${arrived[0].name} paid ${money(arrived[0].amount)}`)
    else if (arrived.length > 1) notify(`${arrived.length} payments received`)
    bills.value = list
    dash.value = totals
    loaded.value = true
    offline.value = false
  } catch (e) {
    if (e.status === 401) user.value = null
    else offline.value = true
  }
}

async function created(title) {
  filter.value = 'All'
  search.value = ''
  await load()
  notify(`"${title}" split`)
}

async function pay(id) {
  error.value = ''
  busy.value = id
  try {
    await api(`/api/participants/${id}/simulate-payment`, { method: 'POST' })
    await load()
  } catch (e) {
    error.value = `The payment did not go through: ${e.message}`
  } finally {
    busy.value = null
  }
}

async function copy(text, message) {
  try {
    await navigator.clipboard.writeText(text)
    notify(message)
  } catch {
    window.prompt('Copy this text', text)
  }
}

async function logout() {
  await api('/auth/logout', { method: 'POST' })
  user.value = null
  bills.value = []
  dash.value = null
  loaded.value = false
}

onMounted(async () => {
  try { features.value = await api('/api/features') } catch { /* sign-in still works */ }
  try {
    user.value = await api('/api/me')
    await load()
  } catch { /* not signed in */ }
  ready.value = true
  // check every 5 seconds so a payment made at the "bank" appears by itself
  timer = setInterval(() => user.value && load(), 5000)
})
onUnmounted(() => clearInterval(timer))
</script>

<template>
  <p v-if="!ready" class="loading">Loading KongsiBill…</p>
  <SignIn v-else-if="!user" :demo="features.demo_login" />
  <template v-else>
    <div class="top">
      <nav class="wrap">
        <span class="brand">KongsiBill</span>
        <span>{{ user.name }} <button class="logout" @click="logout">Log out</button></span>
      </nav>
      <header v-if="dash" class="wrap summary">
        <p>Still to collect</p>
        <h1>{{ money(dash.outstanding) }}</h1>
        <div class="meter" role="progressbar" aria-label="Share of money collected" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="percent">
          <span :style="{ width: percent + '%' }" />
        </div>
        <p>{{ money(dash.collected) }} collected of {{ money(dash.total) }}. {{ dash.paid_count }} of {{ dash.people }} shares paid.</p>
      </header>
    </div>

    <main class="wrap">
      <aside><NewBill @created="created" /></aside>
      <section aria-label="Your bills">
        <p v-if="offline" class="panel error" role="alert">Can't reach the server. Trying again every 5 seconds.</p>
        <p v-if="error" class="panel error" role="alert">{{ error }}</p>
        <div v-if="bills.length" class="tools">
          <div class="tabs">
            <button v-for="f in ['All', 'Unpaid', 'Settled']" :key="f" :aria-pressed="filter === f" @click="filter = f">{{ f }}</button>
          </div>
          <input v-model="search" type="search" aria-label="Search bills or names" placeholder="Search bills or names" />
        </div>
        <BillCard v-for="b in shown" :key="b.id" :bill="b" :busy="busy" @pay="pay" @copy="copy" />
        <div v-if="loaded && !bills.length" class="panel empty">
          <h2>No bills yet</h2>
          <p>Add a bill and the people sharing it. Each person gets a reference you can send them.</p>
        </div>
        <p v-else-if="bills.length && !shown.length" class="panel empty">No bills match. Clear the search or choose All.</p>
        <p class="note">Demo project: the bank is simulated and no real money moves.</p>
      </section>
    </main>
  </template>
  <div class="toast" :class="{ show: toast }" role="status">{{ toast }}</div>
</template>

<style scoped>
.loading { text-align: center; padding: 80px 20px; }
.wrap { max-width: 1040px; margin: 0 auto; padding-left: 20px; padding-right: 20px; }
.top { background: var(--pine); color: #fff; }
nav { display: flex; justify-content: space-between; align-items: center; padding-top: 16px; }
.brand { font: 700 1.25rem var(--display); color: var(--mint); }
.logout { margin-left: 12px; border: 1px solid #ffffff66; border-radius: 6px; background: none; color: #fff; padding: 4px 10px; }
.summary { padding-top: 28px; padding-bottom: 32px; color: #d5e8e1; }
.summary h1 { font-size: clamp(2.6rem, 8vw, 4.2rem); letter-spacing: -0.02em; color: #fff; }
.meter { height: 12px; margin: 14px 0 10px; border-radius: 3px; background: #ffffff2b; overflow: hidden; }
.meter span { display: block; height: 100%; background: var(--mint); transition: width 0.5s; }
main { display: grid; grid-template-columns: 320px minmax(0, 1fr); gap: 24px; align-items: start; padding-top: 24px; padding-bottom: 80px; }
aside { position: sticky; top: 16px; max-height: calc(100vh - 32px); overflow-y: auto; }
section { display: grid; gap: 16px; }
.tools { display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; }
.tabs { display: flex; gap: 4px; }
.tabs button { border: 1px solid var(--line); border-radius: 8px; background: #fff; padding: 7px 14px; font-weight: 600; }
.tabs button[aria-pressed='true'] { background: var(--ink); border-color: var(--ink); color: #fff; }
input[type='search'] { border: 1px solid var(--line); border-radius: 8px; padding: 7px 12px; }
.empty { text-align: center; padding: 40px 20px; color: var(--muted); }
.note { color: var(--muted); font-size: 0.85rem; text-align: center; }
.toast { position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 16px); width: max-content; max-width: calc(100vw - 32px); padding: 11px 18px; border-radius: 8px; background: var(--ink); color: #fff; font-weight: 500; opacity: 0; pointer-events: none; transition: opacity 0.2s, transform 0.2s; }
.toast.show { opacity: 1; transform: translate(-50%, 0); }
@media (max-width: 780px) {
  main { grid-template-columns: minmax(0, 1fr); }
  aside { position: static; max-height: none; }
}
</style>
