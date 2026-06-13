<template>
  <div class="max-w-2xl mx-auto mt-10 p-6 font-sans">
    <h2 class="text-xl font-semibold mb-1">API Key Rate Limiting</h2>
    <p class="text-sm text-gray-500 mb-4">Standard X-RateLimit-* headers, like Stripe/GitHub</p>

    <!-- Key selector -->
    <div class="flex gap-2 mb-5">
      <button
        v-for="k in apiKeys"
        :key="k.key"
        @click="selectKey(k)"
        class="flex-1 border rounded-lg py-2 text-sm font-medium transition"
        :class="activeKey?.key === k.key
          ? 'bg-indigo-600 text-white border-indigo-600'
          : 'hover:bg-gray-50'"
      >
        {{ k.label }} ({{ k.limit }}/hr)
      </button>
      <button
        @click="selectInvalidKey"
        class="flex-1 border rounded-lg py-2 text-sm font-medium hover:bg-gray-50 transition"
        :class="activeKey?.key === 'invalid' ? 'bg-rose-500 text-white border-rose-500' : ''"
      >
        Invalid Key
      </button>
    </div>

    <!-- Raw header inspector -->
    <div class="border rounded-lg p-4 mb-4 bg-gray-900 text-gray-100 font-mono text-sm">
      <div class="text-gray-400 mb-2"># Response Headers</div>
      <div v-if="!headers.limit" class="text-gray-500">Send a request to see headers...</div>
      <div v-else class="space-y-1">
        <div><span class="text-blue-400">X-RateLimit-Limit:</span> {{ headers.limit }}</div>
        <div>
          <span class="text-blue-400">X-RateLimit-Remaining:</span>
          <span :class="headers.remaining <= 3 ? 'text-amber-400' : ''">{{ headers.remaining }}</span>
        </div>
        <div><span class="text-blue-400">X-RateLimit-Reset:</span> {{ headers.reset }}
          <span class="text-gray-500">→ {{ resetReadable }}</span>
        </div>
        <div v-if="headers.retryAfter"><span class="text-rose-400">Retry-After:</span> {{ headers.retryAfter }}s</div>
      </div>
    </div>

    <!-- Actions -->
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
        {{ bursting ? 'Bursting...' : 'Burst to limit' }}
      </button>
    </div>

    <!-- Log -->
    <div class="max-h-72 overflow-y-auto space-y-1">
      <div
        v-for="(entry, i) in log"
        :key="i"
        class="flex gap-3 px-3 py-2 rounded-md text-sm"
        :class="entry.status === 429 ? 'bg-red-50 text-red-700' : entry.status === 401 ? 'bg-gray-100 text-gray-700' : 'bg-emerald-50 text-emerald-700'"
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

const apiKeys = [
  { label: 'Basic', key: 'key_basic_abc123', limit: 20 },
  { label: 'Premium', key: 'key_premium_xyz789', limit: 100 },
]

const activeKey = ref(null)
const headers = ref({ limit: null, remaining: null, reset: null, retryAfter: null })
const log = ref([])
const bursting = ref(false)

const resetReadable = computed(() => {
  if (!headers.value.reset) return ''
  return new Date(headers.value.reset * 1000).toLocaleTimeString()
})

function selectKey(k) {
  activeKey.value = k
  headers.value = { limit: null, remaining: null, reset: null, retryAfter: null }
}

function selectInvalidKey() {
  activeKey.value = { label: 'Invalid', key: 'invalid', limit: null }
  headers.value = { limit: null, remaining: null, reset: null, retryAfter: null }
}

async function sendRequest() {
  if (!activeKey.value) {
    log.value.unshift({ status: 'ERR', message: 'Select a key first', time: new Date().toLocaleTimeString() })
    return
  }

  try {
    const res = await fetch('http://localhost:8000/api/ping-apikey', {
      headers: { 'X-API-Key': activeKey.value.key }
    })
    const data = await res.json()
    const time = new Date().toLocaleTimeString()

    headers.value = {
      limit: res.headers.get('X-RateLimit-Limit'),
      remaining: res.headers.get('X-RateLimit-Remaining'),
      reset: res.headers.get('X-RateLimit-Reset'),
      retryAfter: res.headers.get('Retry-After'),
    }

    if (res.status === 401) {
      log.value.unshift({ status: 401, message: data.message, time })
    } else if (res.status === 429) {
      log.value.unshift({ status: 429, message: `Blocked! Retry after ${res.headers.get('Retry-After')}s`, time })
    } else {
      log.value.unshift({ status: 200, message: `${data.message} — client: ${data.client}`, time })
    }
  } catch (e) {
    log.value.unshift({ status: 'ERR', message: e.message, time: new Date().toLocaleTimeString() })
  }
}

async function burstRequests() {
  if (!activeKey.value?.limit) return
  bursting.value = true
  const total = activeKey.value.limit + 3 // limit ছাড়িয়ে যাবে
  for (let i = 0; i < total; i++) {
    await sendRequest()
    await new Promise(r => setTimeout(r, 50))
  }
  bursting.value = false
}
</script>