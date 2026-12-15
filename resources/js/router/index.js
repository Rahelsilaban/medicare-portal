import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import Home from '../pages/Home.vue';
import Login from '../pages/Login.vue';
import Booking from '../pages/Booking.vue';
import Appointments from '../pages/Appointments.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: Home },
        { path: '/login', name: 'login', component: Login, meta: { guestOnly: true } },
        { path: '/booking', name: 'booking', component: Booking, meta: { auth: true, role: 'patient' } },
        { path: '/appointments', name: 'appointments', component: Appointments, meta: { auth: true, role: 'patient' } },
        { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (!auth.loaded) {
        await auth.fetchUser();
    }

    if (to.meta.auth && !auth.isLoggedIn) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.role && auth.user?.role !== to.meta.role) {
        return { name: 'home' };
    }

    if (to.meta.guestOnly && auth.isLoggedIn) {
        return { name: 'home' };
    }

    return true;
});

export default router;