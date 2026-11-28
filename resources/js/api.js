import axios from 'axios';
import { reactive } from 'vue';

const api = axios.create({
    baseURL: '/api',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

export function getToken() {
    try { return localStorage.getItem('token'); } catch { return null; }
}

export function setToken(token) {
    try {
        if (token) localStorage.setItem('token', token);
        else localStorage.removeItem('token');
    } catch { /* almacenamiento no disponible */ }
}

api.interceptors.request.use((config) => {
    const token = getToken();
    if (token) config.headers.Authorization = `Bearer ${token}`;
    return config;
});

api.interceptors.response.use(
    (r) => r,
    (error) => {
        // Sesión vencida: se borra el token. Si estaba en el panel se manda al login del panel;
        // en la tienda se sigue navegando como invitado.
        if (error.response?.status === 401 && !error.config.url.includes('/login')) {
            setToken(null);
            if (location.pathname.startsWith('/admin') && !location.pathname.startsWith('/admin/login')) location.href = '/admin/login';
            else if (location.pathname.startsWith('/cuenta')) location.href = '/entrar';
        }
        return Promise.reject(error);
    },
);

/** Notificación global (snackbar). */
export const notify = reactive({ show: false, text: '', color: 'success', actions: [], timeout: 3500 });

/** `toast('Guardado')` o con botones: `toast('Agregado', 'success', [{ label: 'Ver carrito', onClick: fn }])`. */
export function toast(text, color = 'success', actions = []) {
    Object.assign(notify, { show: false });
    setTimeout(() => Object.assign(notify, { show: true, text, color, actions, timeout: actions.length ? 6000 : 3500 }), 0);
}

/** Mensaje legible de un error de Axios. */
export function errorMessage(e) {
    const d = e?.response?.data;
    if (d?.errors) return Object.values(d.errors).flat()[0];
    return d?.message || e?.message || 'Ocurrió un error';
}

/** Errores de validación por campo para mostrar en los formularios: { campo: 'mensaje' }. */
export function fieldErrors(e) {
    const errs = e?.response?.data?.errors || {};
    return Object.fromEntries(Object.entries(errs).map(([k, v]) => [k, v[0]]));
}

export default api;
