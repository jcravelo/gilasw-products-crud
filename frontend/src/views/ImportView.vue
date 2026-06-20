<script setup>
import { ref } from 'vue'
import { runImport } from '../services/import'

const report = ref(null)
const loading = ref(false)
const error = ref('')

const STATS = [
  ['total', 'Total'], ['imported', 'Imported'], ['normalized', 'Normalized'],
  ['quarantined', 'Quarantined'], ['rejected', 'Rejected'],
  ['products_written', 'Written'], ['duplicates_collapsed', 'Dups collapsed'], ['conflicts', 'Conflicts'],
]

async function run() {
  loading.value = true
  error.value = ''
  try {
    report.value = await runImport()
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <h1 class="page-title">Import pipeline</h1>
  <p class="muted" style="margin-bottom:1rem;">
    Runs normalize → validate → de-duplicate → report over the malformed staging
    rows and lands clean, gated products in the catalog. Nothing is silently dropped.
  </p>

  <button :disabled="loading" @click="run">{{ loading ? 'Running…' : 'Run import' }}</button>

  <div v-if="error" class="notice error" style="margin-top:1rem;">{{ error }}</div>

  <div v-if="report" style="margin-top:1.5rem;">
    <div class="summary-grid">
      <div v-for="[key, label] in STATS" :key="key" class="stat">
        <div class="n">{{ report.summary[key] }}</div>
        <div class="l">{{ label }}</div>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>SKU</th><th>Name</th><th>Outcome</th><th>Status</th><th>Reasons</th><th>Changes</th></tr>
        </thead>
        <tbody>
          <tr v-for="row in report.rows" :key="row.staging_id">
            <td>{{ row.staging_id }}</td>
            <td>{{ row.sku }}</td>
            <td>{{ row.name }}</td>
            <td><span class="badge" :class="row.outcome">{{ row.outcome }}</span></td>
            <td>{{ row.status_id ?? '—' }}</td>
            <td>
              <ul style="margin:0;padding-left:1rem;">
                <li v-for="(r, i) in row.reasons" :key="i" class="muted">{{ r }}</li>
              </ul>
            </td>
            <td>
              <ul style="margin:0;padding-left:1rem;">
                <li v-for="(c, i) in row.changes" :key="i" class="muted">
                  {{ c.field }}: "{{ c.original }}" → "{{ c.normalized }}" ({{ c.rule }})
                </li>
              </ul>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
