<script setup>
defineProps({ demo: Boolean })
const sample = [
  { name: 'Aina', amount: 'RM 21.50', paid: true },
  { name: 'Haziq', amount: 'RM 21.50', paid: true },
  { name: 'Mei Ling', amount: 'RM 21.50', paid: false },
  { name: 'Ravi', amount: 'RM 21.50', paid: false },
]
</script>

<template>
  <section class="signin">
    <div class="pitch">
      <p class="brand">KongsiBill</p>
      <h1>You paid the bill. See who still owes you.</h1>
      <p class="lead">Split it in seconds, give each person their own payment reference, and watch payments tick off as they arrive.</p>
      <div class="actions">
        <a class="btn light" href="/auth/redirect">Sign in with Microsoft</a>
        <a v-if="demo" class="demo" href="/auth/demo">Try the demo account</a>
      </div>
    </div>
    <figure class="receipt">
      <figcaption><strong>Mamak supper</strong><span>RM 86.00</span></figcaption>
      <ul>
        <li v-for="p in sample" :key="p.name">
          <span>{{ p.name }}</span><span>{{ p.amount }}</span>
          <b :class="{ paid: p.paid }">{{ p.paid ? 'Paid' : 'Owes' }}</b>
        </li>
      </ul>
      <p>Example bill</p>
    </figure>
  </section>
</template>

<style scoped>
.signin {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  align-items: center;
  gap: 56px;
  padding: 40px max(20px, calc((100vw - 1040px) / 2));
  background: var(--pine);
  color: #fff;
}
.brand { font: 700 1.25rem var(--display); color: var(--mint); margin-bottom: 28px; }
h1 { font-size: clamp(2.2rem, 5vw, 3.6rem); letter-spacing: -0.02em; }
.lead { margin: 20px 0 32px; max-width: 46ch; font-size: 1.1rem; color: #d5e8e1; }
.actions { display: flex; flex-wrap: wrap; gap: 20px; align-items: center; }
.light { background: #fff; border-color: #fff; color: var(--pine-dark); }
.light:hover { background: var(--mist); }
.demo { color: #fff; font-weight: 600; text-underline-offset: 3px; }
.receipt {
  margin: 0;
  padding: 24px 24px 34px;
  background: var(--paper);
  color: var(--ink);
  /* torn receipt edge */
  -webkit-mask: conic-gradient(from -45deg at bottom, #0000, #000 1deg 89deg, #0000 90deg) 50% / 16px 100%;
  mask: conic-gradient(from -45deg at bottom, #0000, #000 1deg 89deg, #0000 90deg) 50% / 16px 100%;
}
figcaption { display: flex; justify-content: space-between; font: 700 1.2rem var(--display); }
ul { list-style: none; margin: 14px 0; padding: 0; }
li { display: grid; grid-template-columns: 1fr auto 48px; gap: 14px; padding: 11px 0; border-top: 1px dashed var(--line); }
li b { text-align: right; color: var(--owe); }
li b.paid { color: var(--paid); }
figure p { color: var(--muted); font-size: 0.85rem; }
@media (max-width: 760px) {
  .signin { grid-template-columns: 1fr; gap: 36px; }
}
</style>
