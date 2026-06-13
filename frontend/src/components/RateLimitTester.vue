<template>
  <div class="max-w-xl mx-auto mt-10 font-sans p-4">
    <h2 class="text-2xl font-bold text-center mb-6">
      Fixed Window Rate Limiter
    </h2>

    <!-- Stats -->
    <div class="grid grid-cols-3 gap-3 mb-6">
      <div class="border rounded-lg p-4 text-center shadow-sm">
        <span class="block text-xs text-gray-500">Limit</span>
        <span class="block text-2xl font-semibold">
          {{ limit ?? '—' }}
        </span>
      </div>

      <div
        class="border rounded-lg p-4 text-center shadow-sm"
        :class="remaining <= 2
          ? 'border-amber-500 bg-amber-50'
          : 'border-gray-200'"
      >
        <span class="block text-xs text-gray-500">Remaining</span>
        <span class="block text-2xl font-semibold">
          {{ remaining ?? '—' }}
        </span>
      </div>

      <div class="border rounded-lg p-4 text-center shadow-sm">
        <span class="block text-xs text-gray-500">
          Window resets in
        </span>
        <span class="block text-2xl font-semibold">
          {{ countdown }}s
        </span>
      </div>
    </div>

    <!-- Button -->
    <button
      @click="sendRequest"
      :disabled="isBlocked"
      class="w-full py-3 rounded-lg text-white font-medium transition"
      :class="
        isBlocked
          ? 'bg-gray-400 cursor-not-allowed'
          : 'bg-indigo-600 hover:bg-indigo-700'
      "
    >
      Send Request
    </button>

    <!-- Logs -->
    <div class="mt-5 max-h-72 overflow-y-auto space-y-2">
      <div
        v-for="(entry, i) in log"
        :key="i"
        class="flex items-center gap-3 px-3 py-2 rounded-md text-sm"
        :class="
          entry.status === 429
            ? 'bg-red-50'
            : 'bg-green-50'
        "
      >
        <span class="font-semibold min-w-[40px]">
          {{ entry.status }}
        </span>

        <span class="flex-1">
          {{ entry.message }}
        </span>

        <span class="text-gray-500 text-xs">
          {{ entry.time }}
        </span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'

const limit = ref(null)
const remaining = ref(null)
const countdown = ref(0)
const isBlocked = ref(false)
const log = ref([])

let timer = null

function updateCountdown() {
  const now = Math.floor(Date.now() / 1000)
  countdown.value = 60 - (now % 60)
}

onMounted(() => {
  updateCountdown()

  timer = setInterval(() => {
    updateCountdown()

    if (countdown.value === 60) {
      isBlocked.value = false
    }
  }, 1000)
})

onUnmounted(() => {
  clearInterval(timer)
})

async function sendRequest() {
  try {
    const res = await fetch('http://localhost:8000/api/ping')
    const data = await res.json()

    limit.value = res.headers.get('X-RateLimit-Limit')
    remaining.value = res.headers.get('X-RateLimit-Remaining')

    if (res.status === 429) {
      isBlocked.value = true

      log.value.unshift({
        status: 429,
        message: `Blocked! Retry after ${data.retry_after_seconds}s`,
        time: new Date().toLocaleTimeString()
      })
    } else {
      log.value.unshift({
        status: 200,
        message: data.message,
        time: new Date().toLocaleTimeString()
      })
    }
  } catch (e) {
    log.value.unshift({
      status: 'ERR',
      message: e.message,
      time: new Date().toLocaleTimeString()
    })
  }
}
</script>