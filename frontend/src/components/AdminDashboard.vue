<template>
  <div class="max-w-3xl mx-auto mt-10 p-6 font-sans">
    <h2 class="text-xl font-semibold mb-1">API Gateway — Admin Dashboard</h2>
    <p class="text-sm text-gray-500 mb-5">Live key usage, overrides, and abuse feed</p>

    <!-- Trigger traffic -->
    <div class="flex gap-2 mb-6">
      <select v-model="selectedKey" class="border rounded-lg px-3 py-2 text-sm flex-1">
        <option v-for="k in keys" :key="k.id" :value="k.key">{{ k.name }} ({{ k.rate_limit }}/hr)</option>
      </select>
      <button @click="sendRequest" class="bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm font-medium hover:bg-indigo-700">
        Send 1
      </button>
      <button @click="burstRequests" :disabled="bursting" class="bg-rose-500 text-white rounded-lg px-4 py-2 text-sm font-medium hover:bg-rose-600 disabled:opacity-50">
        {{ bursting ? 'Bursting...' : 'Burst 25' }}
      </button>
    </div>

    <!-- Key cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
      <div
        v-for="k in keys"
        :key="k.id"
        class="border rounded-lg p-4"
        :class="k.is_blocked ? 'bg-red-50 border-red-200' : 'bg-white'"
      >
        <div class="flex justify-between items-start mb-2">
          <div>
            <div class="font-semibold">{{ k.name }}</div>
            <div class="text-xs text-gray-400 font-mono">{{ k.key }}</div>
          </div>
          <span v-if="k.is_blocked" class="text-xs bg-red-200 text-red-700 px-2 py-0.5 rounded">BLOCKED</span>
        </div>

        <!-- Usage bar -->
        <div class="mb-2">
          <div class="flex justify-between text-xs text-gray-400 mb-1">
            <span>Used this hour</span>
            <span>{{ k.used_this_hour }} / {{ k.rate_limit }}</span>
          </div>
          <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
            <div
              class="h-full transition-all"
              :class="usageColor(k)"
              :style="{ width: Math.min(100, (k.used_this_hour / k.rate_limit) * 100) + '%' }"
            ></div>
          </div>
        </div>

        <div class="text-xs text-gray-400 mb-3">
          Blocked {{ k.blocked_count }} times (abuse signal)
        </div>

        <!-- Admin controls -->
        <div class="flex gap-2">
          <button
            @click="toggleBlock(k)"
            class="flex-1 text-xs border rounded-md py-1.5 font-medium transition"
            :class="k.is_blocked ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700' : 'bg-rose-50 hover:bg-rose-100 text-rose-700'"
          >
            {{ k.is_blocked ? 'Unblock' : 'Block' }}
          </button>
          <button
            @click="changeLimit(k)"
            class="flex-1 text-xs border rounded-md py-1.5 font-medium hover:bg-gray-50"
          >
            Set limit
          </button>
        </div>
      </div>
    </div>

    <!-- Live usage feed -->
    <h3 class="text-sm font-semibold text-gray-600 mb-2">Live Usage Feed</h3>
    <div class="border rounded-lg max-h-72 overflow-y-auto">
      <div
        v-for="entry in feed"
        :key="entry.id"
        class="flex gap-3 px-3 py-2 text-sm border-b last:border-b-0"
        :class="statusColor(entry.status_code)"
      >
        <span class="font-semibold min-w-[36px]">{{ entry.status_code }}</span>
        <span class="font-mono text-xs flex-1">{{ entry.api_key }} → {{ entry.endpoint }}</span>
        <span class="text-gray-400 text-xs">{{ formatTime(entry.created_at) }}</span>
      </div>
      <div v-if="feed.length === 0" class="p-4 text-center text-sm text-gray-400">No activity yet</div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'

const API = 'http://localhost:8000/api'

const keys = ref([])
const feed = ref([])
const selectedKey = ref(null)
const bursting = ref(false)
let pollTimer = null

function usageColor(k) {
  const pct = (k.used_this_hour / k.rate_limit) * 100
  if (pct >= 100) return 'bg-red-400'
  if (pct >= 70) return 'bg-amber-400'
  return 'bg-emerald-400'
}

function statusColor(status) {
  if (status === 200) return 'bg-emerald-50 text-emerald-700'
  if (status === 429) return 'bg-amber-50 text-amber-700'
  return 'bg-red-50 text-red-700' // 401, 403
}

function formatTime(t) {
  return new Date(t).toLocaleTimeString()
}

async function fetchKeys() {
  const res = await fetch(`${API}/admin/keys`)
  keys.value = await res.json()
  if (!selectedKey.value && keys.value.length) selectedKey.value = keys.value[0].key
}

async function fetchFeed() {
  const res = await fetch(`${API}/admin/usage-feed`)
  feed.value = await res.json()
}

async function sendRequest() {
  await fetch(`${API}/ping-gateway`, { headers: { 'X-API-Key': selectedKey.value } })
  await fetchKeys()
  await fetchFeed()
}

async function burstRequests() {
  bursting.value = true
  for (let i = 0; i < 25; i++) {
    await fetch(`${API}/ping-gateway`, { headers: { 'X-API-Key': selectedKey.value } })
    await new Promise(r => setTimeout(r, 50))
  }
  await fetchKeys()
  await fetchFeed()
  bursting.value = false
}

async function toggleBlock(k) {
  await fetch(`${API}/admin/keys/${k.id}/toggle-block`, { method: 'POST' })
  await fetchKeys()
}

async function changeLimit(k) {
  const newLimit = prompt(`New hourly limit for ${k.name}:`, k.rate_limit)
  if (newLimit === null) return
  await fetch(`${API}/admin/keys/${k.id}/set-limit`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ limit: parseInt(newLimit) }),
  })
  await fetchKeys()
}

onMounted(() => {
  fetchKeys()
  fetchFeed()
  pollTimer = setInterval(() => { fetchKeys(); fetchFeed() }, 3000)
})

onUnmounted(() => clearInterval(pollTimer))
</script>