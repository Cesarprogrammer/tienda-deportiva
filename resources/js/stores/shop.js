import { defineStore } from 'pinia';
import api from '@/api';

/** Datos generales de la tienda: configuración, categorías y marcas. */
export const useShopStore = defineStore('shop', {
    state: () => ({ settings: {}, categories: [], brands: [], loaded: false }),
    getters: {
        storeName: (s) => s.settings.store_name || 'Tienda Deportiva',
        freeShippingFrom: (s) => Number(s.settings.free_shipping_from || 0),
        shippingCost: (s) => Number(s.settings.shipping_cost || 0),
        categoryBySlug: (s) => (slug) => s.categories.find((c) => c.slug === slug),
    },
    actions: {
        async load(force = false) {
            if (this.loaded && !force) return;
            const { data } = await api.get('/store/meta');
            Object.assign(this, data, { loaded: true });
        },
    },
});
