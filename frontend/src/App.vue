<script setup>
import { ref, reactive, onMounted, onUnmounted } from 'vue'
import { api } from './api'
const ready = ref(false)
const features = ref({ demo_login: false })
const user = ref(null)
const bills = ref([])
const dash = ref(null)
const error = ref('')
const form = reactive({ title: '', total: '', names: '' })
let timer = null
const money = (v) => 'RM ' + Number(v).toFixed(2)
async function load() {
  try {
    bills.value = await api('/api/bills')
    dash.value = await api('/api/dashboard')
  } catch (e) {
    if (e.status === 401) user.value = null
  }
}
async function createBill() {
  error.value = ''
  const names = form.names.split(',').map((n) => n.trim()).filter(Boolean)
  try {
    await api('/api/bills', {
      method: 'POST',
      body: { title: form.title, total: Number(form.total), names },
    })
    form.title = ''
    form.total = ''
    form.names = ''
    await load()
  } catch (e) {
    error.value = e.data?.errors ? Object.values(e.data.errors).flat().join(' ') : e.message
  }
}
async function simulate(id) {
  try {
    await api(`/api/participants/${id}/simulate-payment`, { method: 'POST' })
    await load()
  } catch (e) {
    error.value = e.message
  }
}
async function logout() {
  await api('/auth/logout', { method: 'POST' })
  user.value = null
  bills.value = []
  dash.value = null
}
onMounted(async () => {
  try { features.value = await api('/api/features') } catch (e) { /* ignore */ }
  try { user.value = await api('/api/me'); await load() } catch (e) { /* not logged in */ }
  ready.value = true
  // Poll every 5 seconds so a payment made elsewhere (the "bank") appears by itself
  timer = setInterval(() => { if (user.value) load() }, 5000)
})
onUnmounted(() => clearInterval(timer))
</script>
<template>
  <main v-if="ready">
    <header>
      <h1>KongsiBill</h1>
      <div v-if="user">{{ user.name }} <button class="ghost" @click="logout">Log out</button></div>
    </header>
    <section v-if="!user" class="card center">
      <p>Split a bill, get a payment reference for everyone, see who has paid.</p>
      <a class="btn" href="/auth/redirect">Sign in with Microsoft</a>
      <p v-if="features.demo_login">
        <a href="/auth/demo">Demo login (local learning only)</a>
      </p>
    </section>
    <template v-else>
      <section v-if="dash" class="stats">
        <div class="card"><small>Total</small><b>{{ money(dash.total) }}</b></div>
        <div class="card"><small>Collected</small><b class="ok">{{ money(dash.collected) }}</b></div>
        <div class="card"><small>Outstanding</small>
          <b class="warn">{{ money(dash.outstanding) }}</b>
        </div>
        <div class="card"><small>People paid</small>
          <b>{{ dash.paid_count }} / {{ dash.people }}</b>
        </div>
        <p class="hint">Dashboard generated at {{ dash.generated_at }} (cached in Redis for 60 s)</p>
      </section>
      <section class="card">
        <h2>New bill</h2>
        <input v-model="form.title" placeholder="What is it for? e.g. Mamak dinner" />
        <input v-model="form.total" type="number" step="0.01" min="0" placeholder="Total (RM)" />
        <input v-model="form.names" placeholder="Names, separated by commas (include yourself)" />
        <button class="btn" @click="createBill">Split it</button>
        <p v-if="error" class="err">{{ error }}</p>
      </section>
      <section v-for="b in bills" :key="b.id" class="card">
        <h2>{{ b.title }} <small>{{ money(b.total) }}</small></h2>
        <table>
          <tr>
            <th>Name</th>
            <th>Share</th>
            <th>Payment reference</th>
            <th>Status</th>
            <th></th>
          </tr>
          <tr v-for="p in b.participants" :key="p.id">
            <td>{{ p.name }}</td>
            <td>{{ money(p.amount) }}</td>
            <td><code>{{ p.reference }}</code></td>
            <td><span :class="['badge', p.status]">{{ p.status }}</span></td>
            <td>
              <button v-if="p.status === 'PENDING'" class="ghost" @click="simulate(p.id)">
                Simulate bank payment
              </button>
            </td>
          </tr>
        </table>
      </section>
      <p v-if="!bills.length" class="hint">No bills yet. Create your first one above.</p>
    </template>
  </main>
</template>
<style>
body {
  font-family: system-ui, sans-serif;
  background: #f4f6fa;
  margin: 0;
  color: #1a2233;
}

main {
  max-width: 820px;
  margin: 0 auto;
  padding: 24px 16px 60px;
}

header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

h1 {
  color: #1d6fe0;
  margin: 0 0 12px;
}

h2 {
  margin: 0 0 10px;
  font-size: 1.05rem;
}

h2 small {
  color: #6b7280;
  font-weight: normal;
  margin-left: 8px;
}

.card {
  background: #fff;
  border-radius: 10px;
  padding: 14px 16px;
  margin-bottom: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
}

.center {
  text-align: center;
  padding: 30px;
}

.stats {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 10px;
}

.stats .card {
  display: flex;
  flex-direction: column;
  margin: 0;
}

.stats small {
  color: #6b7280;
}

.stats b {
  font-size: 1.2rem;
  margin-top: 4px;
}

.stats .hint {
  grid-column: 1 / -1;
  margin: 0 0 10px;
}

.ok {
  color: #1f9d55;
}

.warn {
  color: #d98a00;
}

input {
  display: block;
  width: 100%;
  box-sizing: border-box;
  padding: 9px;
  margin-bottom: 8px;
  border: 1px solid #cfd5df;
  border-radius: 6px;
  font-size: 1rem;
}

.btn {
  background: #1d6fe0;
  color: #fff;
  border: 0;
  padding: 10px 16px;
  border-radius: 6px;
  cursor: pointer;
  text-decoration: none;
  display: inline-block;
  font-size: 1rem;
}

.ghost {
  background: transparent;
  border: 1px solid #cfd5df;
  border-radius: 6px;
  padding: 5px 9px;
  cursor: pointer;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  text-align: left;
  padding: 6px 4px;
  border-bottom: 1px solid #eef0f4;
  font-size: .92rem;
}

code {
  background: #eef1f6;
  padding: 2px 5px;
  border-radius: 4px;
}

.badge {
  padding: 2px 8px;
  border-radius: 10px;
  font-size: .78rem;
  font-weight: 600;
}

.PENDING {
  background: #fff1d6;
  color: #9a6200;
}

.PAID {
  background: #dcf5e5;
  color: #17703f;
}

.hint {
  color: #6b7280;
  font-size: .85rem;
}

.err {
  color: #c0392b;
}
</style>