<template>
  <div class="max-w-xl mx-auto mt-10 p-6 font-sans">
    <h2 class="text-xl font-semibold mb-1">Token Bucket</h2>
    <p class="text-sm text-gray-500 mb-4">
      Capacity: 10 tokens · Refill: 1 token / 6s (10/min)
    </p>

    <!-- Bucket visualization -->
    <div class="mb-5">
      <div class="flex justify-between text-xs text-gray-400 mb-1">
        <span>Bucket level</span>
        <span>{{ tokens !== null ? tokens.toFixed(2) : '—' }} / {{ capacity ?? 10 }}</span>
      </div>
      <div class="w-full h-8 border rounded-lg bg-gray-100 overflow-hidden relative">
        <div
          class="h-full transition-all duration-500 ease-out"
          :class="bucketColor"
          :style="{ width: bucketPercent + '%' }"
        ></div>
      </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 gap-3 mb-4">
      <div class="border rounded-lg p-3 text-center">
        <span class="block text-xs text-gray-400">Tokens left</span>
        <span class="block text-2xl font-bold">{{ tokens !== null ? tokens.toFixed(2) : '—' }}</span>
      </div>
      <div class="border rounded-lg p-3 text-center">
        <span class="block text-xs text-gray-400">Refill rate</span>
        <span class="block text-2xl font-bold">{{ refillRate ? (1/refillRate).toFixed(1) + 's' : '—' }}</span>
      </div>
    </div>

    <!-- Action buttons -->
    <div class="flex gap-2 mb-4">
      <button
        @click="sendRequest"
        class="flex-1 bg-indigo-600 text-white rounded-lg py-2 font-medium hover:bg-indigo-700 transition"
      >
        Send 1 Request
      </button>
      <button
        @click="burstRequests"
        :disabled="bursting"
        class="flex-1 bg-rose-500 text-white rounded-lg py-2 font-medium hover:bg-rose-600 transition disabled:opacity-50"
      >
        {{ bursting ? 'Bursting...' : 'Burst 15 (instant)' }}
      </button>
      <button
        @click="autoRefillView"
        class="flex-1 bg-emerald-500 text-white rounded-lg py-2 font-medium hover:bg-emerald-600 transition"
      >
        Watch Refill (30s)
      </button>
    </div>

    <!-- Log -->
    <div class="max-h-72 overflow-y-auto space-y-1">
      <div
        v-for="(entry, i) in log"
        :key="i"
        class="flex gap-3 px-3 py-2 rounded-md text-sm"
        :class="entry.status === 429 ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'"
      >
        <span class="font-semibold min-w-[36px]">{{ entry.status }}</span>
        <span class="flex-1">{{ entry.message }}</span>
        <span class="text-gray-400">{{ entry.time }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const capacity = ref(null)
const tokens = ref(null)
const refillRate = ref(null)
const log = ref([])
const bursting = ref(false)
let pollTimer = null

const bucketPercent = computed(() => {
  if (tokens.value === null || !capacity.value) return 0
  return Math.min(100, (tokens.value / capacity.value) * 100)
})

const bucketColor = computed(() => {
  const pct = bucketPercent.value
  if (pct > 50) return 'bg-emerald-400'
  if (pct > 20) return 'bg-amber-400'
  return 'bg-red-400'
})

async function sendRequest() {
  try {
    const res = await fetch('http://localhost:8000/api/ping-bucket')
    const data = await res.json()
    const time = new Date().toLocaleTimeString()

    capacity.value = Number(res.headers.get('X-RateLimit-Capacity'))
    refillRate.value = Number(res.headers.get('X-RateLimit-Refill-Rate'))

    if (res.status === 429) {
      tokens.value = data.tokens_remaining
      log.value.unshift({
        status: 429,
        message: `Blocked! Retry after ${data.retry_after_seconds}s`,
        time
      })
    } else {
      tokens.value = Number(res.headers.get('X-RateLimit-Tokens'))
      log.value.unshift({ status: 200, message: data.message, time })
    }
  } catch (e) {
    log.value.unshift({ status: 'ERR', message: e.message, time: new Date().toLocaleTimeString() })
  }
}

async function burstRequests() {
  bursting.value = true
  for (let i = 0; i < 15; i++) {
    await sendRequest()
    await new Promise(r => setTimeout(r, 50)) // খুব দ্রুত — almost instant
  }
  bursting.value = false
}

// 30 সেকেন্ড ধরে কোনো request না পাঠিয়ে bucket কীভাবে ভরে, সেটা poll করে দেখাও
function autoRefillView() {
  if (pollTimer) return
  let ticks = 0
  pollTimer = setInterval(async () => {
    await sendRequestSilent()
    ticks++
    if (ticks >= 6) { // 6 x 5s = 30s
      clearInterval(pollTimer)
      pollTimer = null
    }
  }, 5000)
}

// শুধু tokens দেখার জন্য — log এ যুক্ত করো একটু আলাদাভাবে
async function sendRequestSilent() {
  try {
    const res = await fetch('http://localhost:8000/api/ping-bucket')
    if (res.status === 200) {
      tokens.value = Number(res.headers.get('X-RateLimit-Tokens'))
      log.value.unshift({
        status: 200,
        message: `Bucket refilled to ${tokens.value.toFixed(2)}`,
        time: new Date().toLocaleTimeString()
      })
    }
  } catch (e) {}
}
</script>