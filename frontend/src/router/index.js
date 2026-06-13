import { createRouter, createWebHistory } from 'vue-router'

import RateLimitTester from '@/components/RateLimitTester.vue'
import SlidingWindowTester from '@/components/SlidingWindowTester.vue'
import TokenBucketTester from '@/components/TokenBucketTester.vue'
import TieredRateLimitTester from '@/components/TieredRateLimitTester.vue'
import ApiKeyTester from '@/components/ApiKeyTester.vue'
import RaceConditionTester from '@/components/RaceConditionTester.vue'
import AdminDashboard from '@/components/AdminDashboard.vue'

const router = createRouter({
    history: createWebHistory(
        import.meta.env.BASE_URL),

    routes: [{
            path: '/',
            redirect: '/project-1'
        },
        {
            path: '/project-1',
            name: 'project1',
            component: RateLimitTester
        },
        {
            path: '/project-2',
            name: 'project2',
            component: SlidingWindowTester
        }, {
            path: '/project-3',
            name: 'TokenBucketTester',
            component: TokenBucketTester
        }, {
            path: '/project-4',
            name: 'TieredRateLimitTester',
            component: TieredRateLimitTester
        },
        {
            path: '/project-5',
            name: 'ApiKeyTester',
            component: ApiKeyTester
        },
        {
            path: '/project-6',
            name: 'RaceConditionTester',
            component: RaceConditionTester
        },
        {
            path: '/project-7',
            name: 'AdminDashboard',
            component: AdminDashboard
        },
    ]
})

export default router