<template>
  <div class="max-w-2xl mx-auto mt-10 p-6 font-sans">
    <h2 class="text-xl font-semibold mb-1">Tiered Rate Limits</h2>
    <p class="text-sm text-gray-500 mb-4">
      Guest: 20/hr · Free: 100/hr · Pro: 1000/hr
    </p>

    <!-- Login as -->
    <div class="flex gap-2 mb-5">
      <button
        v-for="user in users"
        :key="user.email"
        @click="loginAs(user)"
        class="flex-1 border rounded-lg py-2 text-sm font-medium transition"
        :class="activeUser?.email === user.email
          ? 'bg-indigo-600 text-white border-indigo-600'
          : 'hover:bg-gray-50'"
      >
        {{ user.label }}
      </button>
    </div>

    <!-- Current identity -->
    <div class="border rounded-lg p-4 mb-4 bg-gray-50">
      <div class="flex justify-between items-center mb-2">
        <span class="text-sm text-gray-500">Acting as</span>
        <span class="text-sm font-semibold px-2 py-0.5 rounded"
              :class="planBadgeColor">
          {{ currentPlan ?? '—' }}
        </span>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div class="text-center">
          <span class="block text-xs text-gray-400">Capacity</span>
          <span class="block text-xl font-bold">{{ capacity ?? '—' }}</span>
        </div>
        <div class="text-center">
          <span class="block text-xs text-gray-400">Remaining</span>
          <span class="block text-xl font-bold">{{ remaining ?? '—' }}</span>
        </div>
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
        {{ bursting ? 'Bursting...' : 'Burst 25' }}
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
        <span class="font-medium min-w-[50px]">{{ entry.plan }}</span>
        <span class="flex-1">{{ entry.message }}</span>
        <span class="text-gray-400">{{ entry.time }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const users = [
  { label: 'Guest (no login)', email: null },
  { label: 'Free User', email: 'free@test.com', password: 'password' },
  { label: 'Pro User', email: 'pro@test.com', password: 'password' },
]

const activeUser = ref(null)
const token = ref(null)
const currentPlan = ref(null)
const capacity = ref(null)
const remaining = ref(null)
const log = ref([])
const bursting = ref(false)

const planBadgeColor = computed(() => {
  switch (currentPlan.value) {
    case 'pro': return 'bg-purple-100 text-purple-700'
    case 'free': return 'bg-blue-100 text-blue-700'
    default: return 'bg-gray-200 text-gray-600'
  }
})

async function loginAs(user) {
  if (!user.email) {
    // guest mode
    activeUser.value = user
    token.value = null
    currentPlan.value = 'guest'
    capacity.value = null
    remaining.value = null
    return
  }

  const res = await fetch('http://localhost:8000/api/login', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email: user.email, password: user.password }),
  })
  const data = await res.json()
  activeUser.value = user
  token.value = data.token
  currentPlan.value = data.plan
  capacity.value = null
  remaining.value = null
}

async function sendRequest() {
  if (!activeUser.value) {
    log.value.unshift({ status: 'ERR', plan: '-', message: 'Select a user first', time: new Date().toLocaleTimeString() })
    return
  }

  try {
    const headers = {}
    if (token.value) headers['Authorization'] = `Bearer ${token.value}`

    const res = await fetch('http://localhost:8000/api/ping-tiered', { headers })
    const data = await res.json()
    const time = new Date().toLocaleTimeString()

    currentPlan.value = res.headers.get('X-RateLimit-Plan') || currentPlan.value
    capacity.value = res.headers.get('X-RateLimit-Capacity')
    remaining.value = res.headers.get('X-RateLimit-RemainingFour')

    if (res.status === 429) {
      remaining.value = data.tokens_remaining
      log.value.unshift({
        status: 429, plan: data.plan,
        message: `Blocked! Retry after ${data.retry_after_seconds}s`,
        time
      })
    } else {
      log.value.unshift({ status: 200, plan: data.plan, message: data.message, time })
    }
  } catch (e) {
    log.value.unshift({ status: 'ERR', plan: '-', message: e.message, time: new Date().toLocaleTimeString() })
  }
}

async function burstRequests() {
  bursting.value = true
  for (let i = 0; i < 25; i++) {
    await sendRequest()
    await new Promise(r => setTimeout(r, 50))
  }
  bursting.value = false
}
</script>