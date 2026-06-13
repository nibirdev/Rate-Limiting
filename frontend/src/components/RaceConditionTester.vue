<template>
  <div class="max-w-2xl mx-auto mt-10 p-6 font-sans">
    <h2 class="text-xl font-semibold mb-1">Distributed Rate Limiting</h2>
    <p class="text-sm text-gray-500 mb-4">
      Limit: 10/min · Sending 15 concurrent requests (Promise.all)
    </p>

    <!-- Mode selector -->
    <div class="flex gap-2 mb-5">
      <button
        @click="mode = 'buggy'"
        class="flex-1 border rounded-lg py-2 text-sm font-medium transition"
        :class="mode === 'buggy' ? 'bg-rose-500 text-white border-rose-500' : 'hover:bg-gray-50'"
      >
        Buggy (get-then-put)
      </button>
      <button
        @click="mode = 'atomic'"
        class="flex-1 border rounded-lg py-2 text-sm font-medium transition"
        :class="mode === 'atomic' ? 'bg-emerald-500 text-white border-emerald-500' : 'hover:bg-gray-50'"
      >
        Atomic (increment)
      </button>
    </div>

    <button
      @click="runConcurrentTest"
      :disabled="running"
      class="w-full bg-indigo-600 text-white rounded-lg py-3 font-medium hover:bg-indigo-700 transition disabled:opacity-50 mb-4"
    >
      {{ running ? 'Sending 15 concurrent requests...' : 'Fire 15 Concurrent Requests' }}
    </button>

    <!-- Result summary -->
    <div v-if="result" class="border rounded-lg p-4 mb-4 bg-gray-50">
      <div class="grid grid-cols-3 gap-3 text-center">
        <div>
          <span class="block text-xs text-gray-400">Total sent</span>
          <span class="block text-2xl font-bold">{{ result.total }}</span>
        </div>
        <div>
          <span class="block text-xs text-gray-400">Passed (200)</span>
          <span class="block text-2xl font-bold text-emerald-600">{{ result.passed }}</span>
        </div>
        <div>
          <span class="block text-xs text-gray-400">Blocked (429)</span>
          <span class="block text-2xl font-bold text-rose-600">{{ result.blocked }}</span>
        </div>
      </div>
      <div class="mt-3 text-center text-sm" :class="result.passed > 10 ? 'text-rose-600 font-semibold' : 'text-emerald-600 font-semibold'">
        {{ result.passed > 10
          ? `⚠️ ${result.passed} passed but limit is 10 — counter "lost" increments!`
          : `✅ Exactly ${result.passed} passed — limit enforced correctly` }}
      </div>
    </div>

    <!-- Raw responses -->
    <div class="max-h-72 overflow-y-auto space-y-1">
      <div
        v-for="(entry, i) in log"
        :key="i"
        class="flex gap-3 px-3 py-2 rounded-md text-sm"
        :class="entry.status === 429 ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'"
      >
        <span class="font-semibold min-w-[36px]">{{ entry.status }}</span>
        <span class="flex-1">{{ entry.message }} (count seen: {{ entry.count }})</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const mode = ref('buggy')
const running = ref(false)
const result = ref(null)
const log = ref([])

async function runConcurrentTest() {
  running.value = true
  log.value = []
  result.value = null

  const endpoint = mode.value === 'buggy' ? '/ping-race' : '/ping-atomic'
  const total = 15

  // ✅ Promise.all — সবগুলো request একই সময়ে fire হবে
  const promises = Array.from({ length: total }, () =>
    fetch(`http://localhost:8000/api${endpoint}`).then(async (res) => {
      const data = await res.json()
      return {
        status: res.status,
        message: data.message,
        count: data.count_seen ?? res.headers.get('X-Count'),
      }
    })
  )

  const results = await Promise.all(promises)

  log.value = results
  result.value = {
    total,
    passed: results.filter(r => r.status === 200).length,
    blocked: results.filter(r => r.status === 429).length,
  }

  running.value = false
}
</script>