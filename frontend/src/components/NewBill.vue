<script setup>
import { ref, computed } from 'vue'
import { api } from '../api'
import { money, split } from '../money'

const emit = defineEmits(['created'])
const title = ref('')
const total = ref('')
const draft = ref('')
const names = ref([])
const error = ref('')
const saving = ref(false)
const shares = computed(() => split(total.value, names.value.length))

function addNames() {
  const found = draft.value.split(',').map((n) => n.trim().slice(0, 50)).filter(Boolean)
  names.value.push(...found)
  draft.value = ''
}

async function create() {
  addNames()
  error.value = ''
  if (!title.value.trim()) error.value = 'Say what the bill is for.'
  else if (!(Number(total.value) >= 0.01 && Number(total.value) <= 100000)) error.value = 'Enter a total between RM 0.01 and RM 100,000.'
  else if (names.value.length < 2 || names.value.length > 20) error.value = 'Add between 2 and 20 people.'
  if (error.value) return
  saving.value = true
  try {
    await api('/api/bills', { method: 'POST', body: { title: title.value.trim(), total: Number(total.value), names: names.value } })
    emit('created', title.value.trim())
    title.value = ''
    total.value = ''
    names.value = []
  } catch (e) {
    error.value = e.data?.errors ? Object.values(e.data.errors).flat().join(' ') : e.message
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <form class="panel" novalidate @submit.prevent="create">
    <h2>Split a new bill</h2>
    <label>What was it for?
      <input v-model="title" maxlength="100" placeholder="Mamak supper" />
    </label>
    <label>Total (RM)
      <input v-model="total" type="number" inputmode="decimal" step="0.01" min="0.01" placeholder="0.00" />
    </label>
    <label>Who is sharing? Include yourself.
      <span class="add">
        <input v-model="draft" placeholder="Type a name, press Enter" @keydown.enter.prevent="addNames" @input="draft.includes(',') && addNames()" />
        <button type="button" class="link" @click="addNames">Add</button>
      </span>
    </label>
    <ul v-if="names.length">
      <li v-for="(n, i) in names" :key="i">
        <span>{{ n }}</span>
        <span>{{ shares[i] === undefined ? '' : money(shares[i]) }}</span>
        <button type="button" :aria-label="`Remove ${n}`" @click="names.splice(i, 1)">×</button>
      </li>
    </ul>
    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <button class="btn" :disabled="saving">{{ saving ? 'Splitting…' : 'Split bill' }}</button>
  </form>
</template>

<style scoped>
form { display: grid; gap: 14px; }
h2 { font-size: 1.25rem; }
label { display: grid; gap: 5px; font-weight: 600; font-size: 0.92rem; }
input { width: 100%; min-width: 0; padding: 10px 12px; border: 1px solid #aebdb7; border-radius: 8px; background: #fff; font-weight: 400; font-size: 1rem; }
.add { display: flex; gap: 12px; }
ul { list-style: none; margin: 0; padding: 0; }
li { display: grid; grid-template-columns: 1fr auto 28px; gap: 10px; align-items: center; padding: 6px 0; border-top: 1px dashed var(--line); overflow-wrap: anywhere; }
li button { border: 0; background: none; font-size: 1.3rem; color: var(--muted); }
</style>
