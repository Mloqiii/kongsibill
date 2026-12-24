<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import { api, DEMO } from './api'
import { dueText, isLate, isSettled, owed, owes } from './bills'
import { money } from './money'
import BillDetail from './components/BillDetail.vue'
import NewBill from './components/NewBill.vue'
import People from './components/People.vue'
import SharePage from './components/SharePage.vue'
import SignIn from './components/SignIn.vue'

const ready = ref(false)
const features = ref({ demo_login: false })
const user = ref(null)
const bills = ref([])
const dash = ref(null)
const loaded = ref(false)
const offline = ref(false)
const error = ref('')
const toast = ref('')
const busy = ref(false)
const tab = ref('Bills')
const filter = ref('All')
const search = ref('')
const openId = ref(null)
const newBill = ref(null)
const token = ref('')
let timer = null
let toastTimer = null

const filters = { All: () => true, Unpaid: (b) => !isSettled(b), Late: isLate, Settled: isSettled }
const shown = computed(() => bills.value.filter((b) => filters[filter.value](b) &&
  (b.title + ' ' + b.participants.map((p) => p.name).join(' ')).toLowerCase().includes(search.value.trim().toLowerCase())))
// On a wide screen something is always open; on a phone openId decides
const selected = computed(() => shown.value.find((b) => b.id === openId.value) ?? shown.value[0])
const percent = computed(() => (dash.value?.total ? Math.round((dash.value.collected / dash.value.total) * 100) : 0))
const late = computed(() => bills.value.filter(isLate).length)

function notify(message) {
  toast.value = message
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => (toast.value = ''), 3500)
}

const pending = (list) => new Set(list.flatMap((b) => b.participants).filter(owes).map((p) => p.id))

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

async function start() {
  user.value = await api('/api/me')
  await load()
}
async function openDemo() {
  await api('/auth/demo', { method: 'POST' })
  await start()
}

async function show(id) {
  if (!shown.value.some((b) => b.id === id)) { filter.value = 'All'; search.value = '' }
  tab.value = 'Bills'
  openId.value = id
  await nextTick()
  if (matchMedia('(max-width: 860px)').matches) scrollTo(0, 0)
  document.querySelector('article h2')?.focus({ preventScroll: true })
}

async function created(id, title) {
  await load()
  await show(id)
  notify(`“${title}” split`)
}

async function attempt(work, failed) {
  error.value = ''
  busy.value = true
  try {
    await work()
    await load()
  } catch (e) {
    error.value = `${failed}: ${e.message}`
  } finally {
    busy.value = false
  }
}
const act = (p, action, method) => attempt(() => api(`/api/participants/${p.id}/${action}`, { method }), 'That did not go through')
const remove = (bill) => attempt(async () => {
  await api(`/api/bills/${bill.id}`, { method: 'DELETE' })
  openId.value = null
  notify(`“${bill.title}” deleted`)
}, 'The bill was not deleted')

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
  openId.value = null
}

const readLink = () => (token.value = location.hash.match(/^#\/s\/(.+)$/)?.[1] ?? '')

onMounted(async () => {
  addEventListener('hashchange', readLink)
  readLink()
  try { features.value = await api('/api/features') } catch { /* sign-in still works */ }
  try { await start() } catch { /* not signed in */ }
  ready.value = true
  // check every 5 seconds so a payment made at the "bank" appears by itself
  timer = setInterval(() => user.value && !token.value && !busy.value && load(), 5000)
})
onUnmounted(() => { clearInterval(timer); removeEventListener('hashchange', readLink) })
</script>

<template>
  <SharePage v-if="token" :key="token" :token="token" @copy="copy" />
  <p v-else-if="!ready" class="loading">Loading KongsiBill…</p>
  <SignIn v-else-if="!user" :demo="features.demo_login" @demo="openDemo" />
  <template v-else>
    <div class="top">
      <div class="wrap">
        <nav>
          <span class="brand">KongsiBill</span>
          <span class="user">{{ user.name }} <button @click="logout">Log out</button></span>
        </nav>
        <header v-if="dash">
          <div>
            <p>Friends still owe you</p>
            <h1>{{ money(dash.outstanding) }}</h1>
          </div>
          <div class="progress">
            <div class="meter" role="progressbar" aria-label="Share of money collected" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="percent"><span :style="{ width: percent + '%' }" /></div>
            <p>{{ money(dash.collected) }} of {{ money(dash.total) }} collected<template v-if="late">. {{ late }} {{ late === 1 ? 'bill is' : 'bills are' }} late</template></p>
          </div>
        </header>
        <div class="bar">
          <div class="views" role="group" aria-label="View">
            <button v-for="t in ['Bills', 'People']" :key="t" :aria-pressed="tab === t" @click="tab = t">{{ t }}</button>
          </div>
          <button class="btn new" @click="newBill.open()">Split a new bill</button>
        </div>
      </div>
    </div>

    <main class="wrap">
      <p v-if="offline" class="panel error" role="alert">Can't reach the server. Trying again every 5 seconds.</p>
      <p v-if="error" class="panel error" role="alert">{{ error }}</p>
      <People v-if="tab === 'People'" :bills="bills" @open="show" />
      <div v-else-if="loaded && !bills.length" class="panel empty">
        <h2>No bills yet</h2>
        <p>Add a bill and the people sharing it. You'll get one link to send to the group.</p>
        <button class="btn" @click="newBill.open()">Split your first bill</button>
      </div>
      <div v-else class="split" :class="{ open: openId && selected?.id === openId }">
        <section aria-label="Your bills">
          <input v-model="search" type="search" aria-label="Search bills or names" placeholder="Search bills or names" />
          <div class="tabs" role="group" aria-label="Filter bills">
            <button v-for="(_, f) in filters" :key="f" :aria-pressed="filter === f" @click="filter = f">{{ f }}</button>
          </div>
          <ul>
            <li v-for="b in shown" :key="b.id">
              <button class="bill" :aria-current="selected?.id === b.id" @click="show(b.id)">
                <strong>{{ b.title }}</strong>
                <strong class="sum">{{ isSettled(b) ? 'All paid' : money(owed(b.participants)) }}</strong>
                <span class="plates" aria-hidden="true"><i v-for="p in b.participants" :key="p.id" :class="{ paid: !owes(p) }" /></span>
                <span class="due" :class="{ late: isLate(b) }">{{ dueText(b) }}</span>
              </button>
            </li>
          </ul>
          <p v-if="!shown.length" class="panel empty">No bills match. Clear the search or choose All.</p>
        </section>
        <BillDetail v-if="selected" :key="selected.id" :bill="selected" :busy="busy" @act="act" @copy="copy" @remove="remove" @back="openId = null" />
      </div>
      <p class="note">Demo project: the bank is simulated and no real money moves.<template v-if="DEMO"> This online version keeps everything in your browser, so bill links only open here.</template></p>
    </main>
    <NewBill ref="newBill" :me="user.name" @created="created" />
  </template>
  <div class="toast" :class="{ show: toast }" role="status">{{ toast }}</div>
</template>

<style scoped>
.loading { text-align: center; padding: 80px 20px; }
.wrap { max-width: 1140px; margin: 0 auto; padding-left: 20px; padding-right: 20px; }
.top { background: var(--top); color: #fff; }
nav, header, .bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px 32px; }
nav { padding-top: 16px; }
.brand { font: 700 1.35rem var(--display); color: #7fd1ae; }
.user button { margin-left: 10px; min-height: 36px; border: 1px solid #ffffff66; border-radius: 8px; background: none; color: #fff; padding: 4px 12px; }
header { padding: 24px 0 22px; color: #d5e8e1; align-items: end; }
h1 { font-size: clamp(2.6rem, 7vw, 4rem); letter-spacing: -0.02em; color: #fff; }
.progress { flex: 0 1 420px; }
.meter { height: 12px; margin-bottom: 8px; border-radius: 6px; background: #ffffff2b; overflow: hidden; }
.meter span { display: block; height: 100%; border-radius: 6px; background: #7fd1ae; transition: width 0.5s; }
.bar { align-items: end; }
.views { display: flex; gap: 6px; }
.views button { border: 0; border-radius: 10px 10px 0 0; background: #ffffff1f; color: #fff; padding: 11px 24px; font-weight: 600; font-size: 1.05rem; }
.views button:hover { background: #ffffff33; }
.views button[aria-pressed='true'] { background: var(--mist); color: var(--ink); }
.new { background: #7fd1ae; border-color: #7fd1ae; color: #08332e; margin-bottom: 10px; }
.new:hover { background: #a0e2c5; }
main { display: grid; gap: 16px; padding-top: 24px; padding-bottom: 80px; }
.split { display: grid; grid-template-columns: 330px minmax(0, 1fr); gap: 24px; align-items: start; }
section { display: grid; gap: 12px; }
ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
.bill { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 6px 12px; width: 100%; text-align: left; padding: 14px 16px; border: 2px solid transparent; border-radius: 12px; background: var(--paper); }
.bill:hover { border-color: var(--line); }
.bill[aria-current='true'] { border-color: var(--pine); }
.bill strong { overflow-wrap: anywhere; }
.sum { white-space: nowrap; text-align: right; }
.plates { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; }
.plates i { width: 14px; height: 14px; border-radius: 50%; border: 2px solid #c96a1b; }
.plates i.paid { background: var(--paid); border-color: var(--paid); }
.due { color: var(--muted); font-size: 0.92rem; text-align: right; }
.due.late { color: var(--owe); font-weight: 600; }
.note { color: var(--muted); font-size: 0.9rem; text-align: center; margin-top: 12px; }
.toast { position: fixed; left: 50%; bottom: 24px; z-index: 5; transform: translate(-50%, 16px); width: max-content; max-width: calc(100vw - 32px); padding: 11px 18px; border-radius: 8px; background: var(--ink); color: var(--paper); font-weight: 600; opacity: 0; pointer-events: none; transition: opacity 0.2s, transform 0.2s; }
.toast.show { opacity: 1; transform: translate(-50%, 0); }
@media (max-width: 860px) {
  .split { grid-template-columns: minmax(0, 1fr); }
  .split:not(.open) > article, .split.open > section { display: none; }
}
@media (max-width: 480px) {
  .wrap { padding-left: 14px; padding-right: 14px; }
  .views button { padding: 11px 16px; }
  .bar { gap: 10px; }
  .new { padding: 10px 14px; }
}
</style>
