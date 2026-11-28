import { defineStore } from 'pinia';
import api, { getToken, setToken } from '@/api';

export const useAuthStore = defineStore('auth', {
    state: () => ({ user: null, token: getToken(), loaded: false }),
    getters: {
        isAuthenticated: (s) => !!s.token,
        isStaff: (s) => ['admin', 'empleado'].includes(s.user?.role),
        isAdmin: (s) => s.user?.role === 'admin',
        firstName: (s) => (s.user?.name || '').split(' ')[0],
        initials: (s) => (s.user?.name || '?').split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase(),
    },
    actions: {
        setSession(data) {
            this.user = data.user;
            this.token = data.token;
            this.loaded = true;
            setToken(data.token);
        },
        async login(credentials) {
            const { data } = await api.post('/login', credentials);
            this.setSession(data);
            return data.user;
        },
        async register(payload) {
            const { data } = await api.post('/register', payload);
            this.setSession(data);
            return data.user;
        },
        /** Carga el usuario una sola vez (si hay token). */
        async ensureUser() {
            if (!this.token || this.loaded) return this.user;
            try {
                this.user = (await api.get('/me')).data;
            } catch {
                this.token = null;
                this.user = null;
                setToken(null);
            }
            this.loaded = true;
            return this.user;
        },
        async logout() {
            try { await api.post('/logout'); } catch { /* sesión ya inválida */ }
            this.token = null;
            this.user = null;
            setToken(null);
        },
    },
});
