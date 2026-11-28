import { defineStore } from 'pinia';

const KEY = 'favorites';
const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; } };

/** Favoritos guardados en el navegador (slugs). */
export const useFavoritesStore = defineStore('favorites', {
    state: () => ({ slugs: read() }),
    getters: {
        has: (s) => (slug) => s.slugs.includes(slug),
        count: (s) => s.slugs.length,
    },
    actions: {
        toggle(slug) {
            this.slugs = this.has(slug) ? this.slugs.filter((s) => s !== slug) : [slug, ...this.slugs];
            try { localStorage.setItem(KEY, JSON.stringify(this.slugs)); } catch { /* sin almacenamiento */ }
            return this.has(slug);
        },
    },
});
