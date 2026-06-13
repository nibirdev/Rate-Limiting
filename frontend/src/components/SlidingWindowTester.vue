<template>
  <div class="max-w-xl mx-auto mt-10 p-6 font-sans">
    <h2 class="text-xl font-semibold mb-1">Sliding Window Log</h2>
    <p class="text-sm text-gray-500 mb-4">
      Limit: 10 requests / rolling 60 seconds
    </p>

    <!-- Stats -->
    <div class="grid grid-cols-3 gap-3 mb-4">
      <div class="border rounded-lg p-3 text-center">
        <span class="block text-xs text-gray-400">Limit</span>
        <span class="block text-2xl font-bold">{{ limit ?? '—' }}</span>
      </div>
      <div
        class="border rounded-lg p-3 text-center"
        :class="remaining <= 2 ? 'border-amber-400 bg-amber-50' : ''"
      >
        <span class="block text-xs text-gray-400">Remaining</span>
        <span class="block text-2xl font-bold">{{ remaining ?? '—' }}</span>
      </div>
      <div class="border rounded-lg p-3 text-center">
        <span class="block text-xs text-gray-400">In window</span>
        <span class="block text-2xl font-bold">{{ windowCount ?? '—' }}</span>
      </div>
    </div>

    <!-- Timeline visualization -->
    <div class="mb-4">
      <p class="text-xs text-gray-400 mb-1">Last 60 seconds (each bar = 1 request)</p>
      <div class="flex items-end gap-1 h-16 border rounded-lg p-2 bg-gray-50 overflow-x-auto">
        <div
          v-for="(req, i) in visibleRequests"
          :key="i"
          class="w-2 rounded-sm flex-shrink-0"
          :class="req.status === 429 ? 'bg-red-400 h-4' : 'bg-emerald-400 h-10'"
          :title="req.time"
        ></div>
        <span v-if="visibleRequests.length === 0" class="text-xs text-gray-300">
          No requests yet
        </span>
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
        {{ bursting ? 'Bursting...' : 'Burst 15 (fast)' }}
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

const limit = ref(null)
const remaining = ref(null)
const windowCount = ref(null)
const log = ref([])
const bursting = ref(false)

// timeline এর জন্য, requests last 60s এর মধ্যে রাখো
const requests = ref([])

const visibleRequests = computed(() => {
  const now = Date.now()
  return requests.value.filter(r => now - r.timestamp < 60000)
})

async function sendRequest() {
  try {
    const res = await fetch('http://localhost:8000/api/ping-sliding')
    const data = await res.json()

    limit.value = res.headers.get('X-RateLimit-Limit')
    remaining.value = res.headers.get('X-RateLimit-Remaining')
    windowCount.value = res.headers.get('X-RateLimit-Window-Count')

    const status = res.status
    const time = new Date().toLocaleTimeString()

    requests.value.push({ status, timestamp: Date.now() })

    if (status === 429) {
      windowCount.value = data.count_in_window
      log.value.unshift({
        status: 429,
        message: `Blocked! Retry after ${data.retry_after_seconds}s`,
        time
      })
    } else {
      log.value.unshift({ status: 200, message: data.message, time })
    }
  } catch (e) {
    log.value.unshift({ status: 'ERR', message: e.message, time: new Date().toLocaleTimeString() })
  }
}

// একসাথে অনেকগুলো পাঠিয়ে boundary বার্স্ট সিমুলেট করো
async function burstRequests() {
  bursting.value = true
  for (let i = 0; i < 15; i++) {
    await sendRequest()
    await new Promise(r => setTimeout(r, 150)) // 150ms gap
  }
  bursting.value = false
}
</script>