import { defineStore } from 'pinia';
import { api, csrf } from '../lib/api';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        loaded: false,
    }),

    getters: {
        isLoggedIn: (state) => state.user !== null,
        isPatient: (state) => state.user?.role === 'patient',
        isVerified: (state) => Boolean(state.user?.email_verified_at),
    },

    actions: {
        async fetchUser() {
            try {
                const { data } = await api.get('/user', { baseURL: '/api' });
                this.user = data.data ?? data;
            } catch {
                this.user = null; // 401 = belum login
            } finally {
                this.loaded = true;
            }
        },

        async login(email, password) {
            await csrf();
            await api.post('/auth/login', { email, password });
            await this.fetchUser();
        },

        async logout() {
            try {
                await api.post('/auth/logout');
            } finally {
                this.user = null;
            }
        },
    },
});