import { createRouter, createWebHistory } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/masuk',
      name: 'login',
      component: () => import('@/pages/AuthPage.vue'),
      props: { mode: 'login' },
      meta: { guest: true, title: 'Masuk' },
    },
    {
      path: '/daftar',
      name: 'register',
      component: () => import('@/pages/AuthPage.vue'),
      props: { mode: 'register' },
      meta: { guest: true, title: 'Daftar' },
    },
    {
      path: '/',
      component: AppLayout,
      meta: { auth: true },
      children: [
        {
          path: '',
          name: 'today',
          component: () => import('@/pages/TodayPage.vue'),
          meta: { title: 'Hari Ini' },
        },
        {
          path: 'kebiasaan',
          name: 'habits',
          component: () => import('@/pages/HabitsPage.vue'),
          meta: { title: 'Kebiasaan' },
        },
        {
          path: 'kebiasaan/:id(\\d+)',
          name: 'habit-detail',
          component: () => import('@/pages/HabitDetailPage.vue'),
          meta: { title: 'Detail Kebiasaan', nav: 'habits' },
        },
        {
          path: 'laporan',
          name: 'reports',
          component: () => import('@/pages/ReportPage.vue'),
          meta: { title: 'Laporan' },
        },
        {
          path: 'lingkaran',
          name: 'circles',
          component: () => import('@/pages/CirclesPage.vue'),
          meta: { title: 'Lingkaran' },
        },
        {
          path: 'lingkaran/:id(\\d+)',
          name: 'circle-detail',
          component: () => import('@/pages/CircleDetailPage.vue'),
          meta: { title: 'Detail Lingkaran', nav: 'circles' },
        },
        {
          path: 'profil',
          name: 'profile',
          component: () => import('@/pages/ProfilePage.vue'),
          meta: { title: 'Profil' },
        },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  const needsAuth = to.matched.some((record) => record.meta.auth)

  if (needsAuth && !auth.isLoggedIn) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guest && auth.isLoggedIn) {
    return { name: 'today' }
  }

  if (needsAuth) {
    try {
      await auth.fetchMe()
    } catch {
      // Token tidak berlaku: sesi sudah dibersihkan oleh interceptor.
      if (!auth.isLoggedIn) {
        return { name: 'login' }
      }
    }
  }
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} · Rutinku` : 'Rutinku'
})

export default router