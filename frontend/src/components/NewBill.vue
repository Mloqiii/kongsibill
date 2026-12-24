<script setup>
import { computed, ref } from 'vue'
import { api } from '../api'
import { money, sen, splitEqual, splitItems, sum } from '../money'

const props = defineProps({ me: String })
const emit = defineEmits(['created'])
const dialog = ref(null)
const title = ref(''), dueOn = ref(''), byItem = ref(false), total = ref(''), extras = ref('')
const draft = ref(''), people = ref([]), items = ref([]), payer = ref(null)
const error = ref(''), saving = ref(false)
let next = 0

// "out" lists who did not have the item, so people added later are included by default
const newItem = () => ({ id: ++next, name: '', price: '', out: [] })
const sharers = (item) => people.value.map((p, i) => (item.out.includes(p.id) ? -1 : i)).filter((i) => i >= 0)
const shares = computed(() => {
  const n = people.value.length
  if (!n) return []
  if (!byItem.value) return splitEqual(sen(total.value), n)
  return splitItems(items.value.map((i) => ({ price: sen(i.price), people: sharers(i) })).filter((i) => i.people.length), sen(extras.value), n)
})

function open() {
  title.value = dueOn.value = total.value = extras.value = draft.value = error.value = ''
  byItem.value = false
  people.value = [{ id: ++next, name: props.me }]
  payer.value = people.value[0].id
  items.value = [newItem()]
  dialog.value.showModal()
}
defineExpose({ open })

function addNames() {
  error.value = ''
  for (const name of draft.value.split(',').map((n) => n.trim().slice(0, 50)).filter(Boolean)) {
    if (people.value.some((p) => p.name.toLowerCase() === name.toLowerCase())) error.value = `${name} is already on the bill. Add an initial to tell them apart.`
    else people.value.push({ id: ++next, name })
  }
  draft.value = ''
}
function removePerson(p) {
  people.value = people.value.filter((x) => x !== p)
  if (payer.value === p.id) payer.value = people.value[0]?.id ?? null
}
const toggle = (item, id) => (item.out = item.out.includes(id) ? item.out.filter((x) => x !== id) : [...item.out, id])

function problem() {
  if (!title.value.trim()) return 'Say what the bill is for.'
  if (people.value.length < 2 || people.value.length > 20) return 'Add between 2 and 20 people.'
  if (byItem.value) {
    if (!items.value.length) return 'Add at least one item.'
    if (items.value.some((i) => !i.name.trim() || sen(i.price) < 1)) return 'Give every item a name and a price.'
    const lonely = items.value.find((i) => !sharers(i).length)
    if (lonely) return `Choose who had ${lonely.name}.`
    if (Number(extras.value) < 0) return 'Service charge and tax cannot be negative.'
  } else if (!(sen(total.value) >= 1)) return 'Enter the total.'
  if (sum(shares.value) > 10_000_000) return 'The total cannot be more than RM 100,000.'
  const none = shares.value.findIndex((s) => s < 1)
  if (none >= 0) return byItem.value ? `${people.value[none].name} has no items. Add one or remove them.` : 'The total is too small to split between everyone.'
  return ''
}

async function create() {
  if (draft.value.trim()) { addNames(); if (error.value) return }
  error.value = problem()
  if (error.value) return
  saving.value = true
  try {
    const body = {
      title: title.value.trim(), due_on: dueOn.value || null, names: people.value.map((p) => p.name),
      payer: payer.value === null ? null : people.value.findIndex((p) => p.id === payer.value),
      ...(byItem.value
        ? { items: items.value.map((i) => ({ name: i.name.trim(), price: Number(i.price), people: sharers(i) })), extras: Number(extras.value) || 0 }
        : { total: Number(total.value) }),
    }
    const { id } = await api('/api/bills', { method: 'POST', body })
    dialog.value.close()
    emit('created', id, body.title)
  } catch (e) {
    error.value = e.data?.errors ? Object.values(e.data.errors).flat().join(' ') : e.message
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <dialog ref="dialog" aria-labelledby="new-bill">
    <form novalidate @submit.prevent="create">
      <div class="head"><h2 id="new-bill">Split a new bill</h2><button type="button" class="x" aria-label="Close" @click="dialog.close()">×</button></div>
      <div class="pair">
        <label>What was it for?<input v-model="title" maxlength="100" placeholder="Mamak supper" autofocus /></label>
        <label>Pay by (optional)<input v-model="dueOn" type="date" /></label>
      </div>

      <fieldset>
        <legend>Who is sharing?</legend>
        <span class="add">
          <input v-model="draft" aria-label="Add a person" placeholder="Type a name, press Enter" @keydown.enter.prevent="addNames" @input="draft.includes(',') && addNames()" />
          <button type="button" class="btn quiet" @click="addNames">Add</button>
        </span>
        <ul class="people">
          <li v-for="(p, i) in people" :key="p.id">
            <label class="payer"><input v-model="payer" type="radio" name="payer" :value="p.id" /><span>{{ p.name }} <small v-if="payer === p.id">paid the shop</small></span></label>
            <span class="share">{{ shares[i] ? money(shares[i] / 100) : '' }}</span>
            <button type="button" class="x" :aria-label="`Remove ${p.name}`" @click="removePerson(p)">×</button>
          </li>
        </ul>
        <p class="hint">Select the person who paid the shop. They won't be asked to pay.</p>
      </fieldset>

      <div class="tabs" role="group" aria-label="How to split">
        <button type="button" :aria-pressed="!byItem" @click="byItem = false">Split equally</button>
        <button type="button" :aria-pressed="byItem" @click="byItem = true">Split by item</button>
      </div>

      <label v-if="!byItem">Total (RM)<input v-model="total" type="number" inputmode="decimal" step="0.01" min="0.01" placeholder="0.00" /></label>
      <template v-else>
        <div v-for="(item, i) in items" :key="item.id" class="item">
          <div class="line">
            <input v-model="item.name" :aria-label="`Item ${i + 1} name`" maxlength="60" placeholder="Nasi lemak" />
            <input v-model="item.price" :aria-label="`Item ${i + 1} price in RM`" type="number" inputmode="decimal" step="0.01" min="0.01" placeholder="0.00" />
            <button type="button" class="x" :aria-label="`Remove item ${i + 1}`" @click="items.splice(i, 1)">×</button>
          </div>
          <div class="who" role="group" :aria-label="`Who had ${item.name || 'item ' + (i + 1)}`">
            <button v-for="p in people" :key="p.id" type="button" :aria-pressed="!item.out.includes(p.id)" @click="toggle(item, p.id)">{{ p.name }}</button>
          </div>
        </div>
        <button type="button" class="link more" @click="items.length < 50 && items.push(newItem())">Add another item</button>
        <label>Service charge and tax (RM)<input v-model="extras" type="number" inputmode="decimal" step="0.01" min="0" placeholder="0.00" /><small class="hint">Copy these from the receipt. People who ordered more pay more of it.</small></label>
      </template>

      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <div class="foot">
        <strong>{{ money(sum(shares) / 100) }}</strong>
        <button class="btn" :disabled="saving">{{ saving ? 'Splitting…' : 'Split bill' }}</button>
      </div>
    </form>
  </dialog>
</template>

<style scoped>
form { display: grid; gap: 18px; }
.head, .foot { display: flex; justify-content: space-between; align-items: center; gap: 16px; }
.foot { position: sticky; bottom: -24px; margin: 0 -24px -24px; padding: 14px 24px; background: var(--paper); border-top: 1px solid var(--line); }
.foot strong { font: 700 1.5rem var(--display); }
h2 { font-size: 1.5rem; }
.pair { display: grid; grid-template-columns: 1.6fr 1fr; gap: 14px; }
label, legend { font-weight: 600; }
label { display: grid; gap: 5px; align-content: start; }
fieldset { border: 0; padding: 0; margin: 0; min-width: 0; }
legend { padding: 0 0 5px; }
.add { display: flex; gap: 10px; }
.people { list-style: none; margin: 8px 0 0; padding: 0; }
.people li { display: grid; grid-template-columns: minmax(0, 1fr) auto 40px; gap: 8px; align-items: center; border-bottom: 1px solid var(--line); }
.payer { display: flex; align-items: center; gap: 10px; min-height: 44px; font-weight: 500; overflow-wrap: anywhere; cursor: pointer; }
.payer input { width: 20px; height: 20px; min-height: 0; flex: none; accent-color: var(--pine); }
.payer small { color: var(--paid); font-weight: 600; font-size: 0.88rem; }
.share { font-weight: 600; }
.hint { color: var(--muted); font-size: 0.9rem; font-weight: 400; margin-top: 6px; }
.x { border: 0; background: none; width: 40px; height: 40px; font-size: 1.5rem; line-height: 1; color: var(--muted); border-radius: 8px; }
.x:hover { background: var(--mist); color: var(--ink); }
.item { border: 1px solid var(--line); border-radius: 10px; padding: 12px; }
.line { display: grid; grid-template-columns: minmax(0, 1fr) 100px 40px; gap: 8px; }
.more { justify-self: start; }
.who { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
.who button { border: 1px solid var(--line); border-radius: 99px; background: none; padding: 5px 13px; min-height: 36px; color: var(--muted); }
.who button[aria-pressed='true'] { background: var(--soft); border-color: var(--pine); color: var(--ink); font-weight: 600; }
@media (max-width: 520px) {
  .pair { grid-template-columns: minmax(0, 1fr); }
  .foot { bottom: -18px; margin: 0 -16px -18px; padding: 12px 16px; }
}
</style>
