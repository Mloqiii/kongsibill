<script setup>
import { DEMO } from '../api'
import RoundTable from './RoundTable.vue'

defineProps({ demo: Boolean })
defineEmits(['demo'])
const person = (id, name, paid) => ({ id, name, amount: '21.50', status: paid ? 'PAID' : 'PENDING' })
const bill = { total: '86.00', participants: [person(1, 'Aina', true), person(2, 'Haziq', true), person(3, 'Mei Ling', false), person(4, 'Ravi', false)] }
</script>

<template>
  <main class="signin">
    <div>
      <p class="brand">KongsiBill</p>
      <h1>You paid the bill. See who still owes you.</h1>
      <p class="lead">Split it equally or by what everyone ordered. Send one link to the group, then watch each plate turn green as people pay.</p>
      <div v-if="DEMO" class="actions">
        <button class="btn light" @click="$emit('demo')">Open the demo</button>
        <p>No account needed. The people are made up, and anything you add stays in this browser.</p>
      </div>
      <div v-else class="actions">
        <a class="btn light" href="/auth/redirect">Sign in with Microsoft</a>
        <a v-if="demo" class="demo" href="/auth/demo">Try the demo account</a>
      </div>
    </div>
    <figure><RoundTable :bill="bill" /><figcaption>An example bill for four</figcaption></figure>
  </main>
</template>

<style scoped>
.signin { min-height: 100vh; display: grid; grid-template-columns: 1.15fr 1fr; align-items: center; gap: 56px; padding: 40px max(20px, calc((100vw - 1100px) / 2)); background: var(--top); color: #fff; }
.brand { font: 700 1.35rem var(--display); color: #7fd1ae; margin-bottom: 28px; }
h1 { font-size: clamp(2.3rem, 5vw, 3.8rem); letter-spacing: -0.02em; }
.lead { margin: 20px 0 32px; max-width: 46ch; font-size: 1.15rem; color: #d5e8e1; }
.actions { display: flex; flex-wrap: wrap; gap: 14px 20px; align-items: center; }
.actions p { color: #d5e8e1; max-width: 44ch; }
.light { background: #fff; border-color: #fff; color: #08332e; font-size: 1.05rem; }
.light:hover { background: #dcefe7; }
.demo { color: #fff; font-weight: 600; text-underline-offset: 3px; }
figure { margin: 0; }
figure svg { max-width: 420px; }
figcaption { text-align: center; margin-top: 10px; color: #d5e8e1; }
@media (max-width: 760px) { .signin { grid-template-columns: 1fr; gap: 36px; } }
</style>
