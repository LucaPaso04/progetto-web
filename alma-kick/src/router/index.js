import { createRouter, createWebHashHistory } from 'vue-router'

import Welcome from '../components/Welcome.vue'
import Home from '../components/Home.vue'
import Login from '../components/Login.vue'
import Register from '../components/Register.vue'
import UserProfile from '../components/UserProfile.vue'
import AdminProfile from '../components/AdminProfile.vue'
import CreateMatch from '../components/CreateMatch.vue'
import Matches from '../components/Matches.vue'
import Friends from '../components/Friends.vue'
import MatchDetail from '../components/MatchDetail.vue'
import NotFound from '../components/NotFound.vue'

const routes = [
    { path: '/', component: Welcome },
    { path: '/Home', component: Home, meta: { requiresAuth: true } },
    { path: '/Login', component: Login },
    { path: '/Register', component: Register },
    { path: '/User', component: UserProfile, meta: { requiresAuth: true } },
    { path: '/Admin', component: AdminProfile, meta: { requiresAuth: true, requiresAdmin: true } },
    { path: '/CreateMatch', component: CreateMatch, meta: { requiresAuth: true } },
    { path: '/Matches', component: Matches, meta: { requiresAuth: true } },
    { path: '/Friends', component: Friends, meta: { requiresAuth: true } },
    // props: true passa automaticamente :matchId come prop a MatchDetail.vue
    { path: '/Match/:matchId', component: MatchDetail, props: true },
    // Catch-all per pagine inesistenti
    { path: '/:pathMatch(.*)*', component: NotFound },
]

const router = createRouter({
    history: createWebHashHistory(),
    routes,
})

// Aggiungi meta fields per le rotte che richiedono autenticazione o privilegi di amministratore
router.beforeEach(async (to) => {
    if (!to.meta.requiresAuth) return true

    try {
        const res = await fetch('/progetto-web/alma-kick/backend/api/user/profile', {
            credentials: 'include',
        })
        if (!res.ok) return '/Login'

        if (to.meta.requiresAdmin) {
            const data = await res.json()
            if (data.user?.role !== 'admin') return '/'
        }

        return true
    } catch {
        return '/Login'
    }
})

export default router