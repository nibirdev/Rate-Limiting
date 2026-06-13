<template>
  <div class="min-h-screen flex">
    
    <!-- Sidebar -->
    <div class="w-64 bg-gray-100 p-4 border-r">
      <h2 class="text-xl font-bold mb-4">
        Rate Limiter Projects
      </h2>

      <div class="flex flex-col gap-3">
        <RouterLink
          to="/project-1"
          class="px-4 py-3 bg-indigo-600 text-white rounded-lg text-center hover:bg-indigo-700"
        >
          RateLimitTester
        </RouterLink>

        <RouterLink
          to="/project-2"
          class="px-4 py-3 bg-sky-600 text-white rounded-lg text-center hover:bg-green-700"
        >
          SlidingWindowTester
        </RouterLink>

        <RouterLink
          to="/project-3"
          class="px-4 py-3 bg-gray-600 text-white rounded-lg text-center hover:bg-green-700"
        >
          TokenBucketTester
        </RouterLink>

        <RouterLink
          to="/project-4"
          class="px-4 py-3 bg-purple-600 text-white rounded-lg text-center hover:bg-green-700"
        >
          TieredRateLimitTester
        </RouterLink>
        <RouterLink
          to="/project-5"
          class="px-4 py-3 bg-yellow-600 text-white rounded-lg text-center hover:bg-green-700"
        >
          ApiKeyTester
        </RouterLink>
        <RouterLink
          to="/project-6"
          class="px-4 py-3 bg-red-600 text-white rounded-lg text-center hover:bg-green-700"
        >
          RaceConditionTester
        </RouterLink>
        <RouterLink
          to="/project-7"
          class="px-4 py-3 bg-green-600 text-white rounded-lg text-center hover:bg-green-700"
        >
          AdminDashboard
        </RouterLink>
      </div>
    </div>

    <!-- Page Content -->
    <div class="flex-1 p-6">
      <RouterView />
    </div>

  </div>
</template>

<script setup>
import { RouterLink, RouterView } from 'vue-router'
</script>