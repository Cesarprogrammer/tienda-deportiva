import { defineStore } from 'pinia';
import api from '@/api';
import { useShopStore } from './shop';

const KEY = 'cart';
const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; } };
const write = (items) => { try { localStorage.setItem(KEY, JSON.stringify(items)); } catch { /* sin almacenamiento */ } };

/** Toma de un producto + variante lo que el carrito necesita mostrar. */
function lineFrom(product, variant, qty) {
    return {
        variant_id: variant.id,
        product_id: product.id,
        slug: product.slug,
        name: product.name,
        brand: product.brand?.name || '',
        image: product.images?.[0]?.url || null,
        icon: product.category?.icon || 'mdi-tag',
        color: product.category?.color || '#FF5A1F',
        label: variant.label,
        price: Number(product.price),
        compare_price: product.compare_price ? Number(product.compare_price) : null,
        stock: variant.stock,
        qty,
    };
}

export const useCartStore = defineStore('cart', {
    state: () => ({ items: read(), drawer: false, coupon: '' }),
    getters: {
        count: (s) => s.items.reduce((a, i) => a + i.qty, 0),
        subtotal: (s) => s.items.reduce((a, i) => a + i.price * i.qty, 0),
        savings: (s) => s.items.reduce((a, i) => a + (i.compare_price ? (i.compare_price - i.price) * i.qty : 0), 0),
        /** Cuánto falta para el envío gratis (0 si ya aplica). */
        missingForFree() {
            const shop = useShopStore();
            return Math.max(0, shop.freeShippingFrom - this.subtotal);
        },
        freeProgress() {
            const shop = useShopStore();
            return shop.freeShippingFrom ? Math.min(100, (this.subtotal / shop.freeShippingFrom) * 100) : 100;
        },
    },
    actions: {
        save() { write(this.items); },
        add(product, variant, qty = 1) {
            const line = this.items.find((i) => i.variant_id === variant.id);
            if (line) {
                line.qty = Math.min(line.qty + qty, variant.stock);
                Object.assign(line, { stock: variant.stock, price: Number(product.price) });
            } else {
                this.items.unshift(lineFrom(product, variant, Math.min(qty, variant.stock)));
            }
            this.save();
        },
        setQty(variantId, qty) {
            const line = this.items.find((i) => i.variant_id === variantId);
            if (!line) return;
            line.qty = Math.max(1, Math.min(qty, line.stock || 99));
            this.save();
        },
        remove(variantId) {
            this.items = this.items.filter((i) => i.variant_id !== variantId);
            this.save();
        },
        clear() {
            this.items = [];
            this.coupon = '';
            this.save();
        },
        /** Actualiza precios y existencias con los datos del servidor; quita lo que ya no existe. */
        async refresh() {
            if (!this.items.length) return [];
            const ids = this.items.map((i) => i.variant_id).join(',');
            const { data } = await api.get('/store/variants', { params: { ids } });
            const byId = Object.fromEntries(data.map((v) => [v.id, v]));
            const notes = [];
            this.items = this.items.flatMap((i) => {
                const v = byId[i.variant_id];
                if (!v || v.stock <= 0) { notes.push(`«${i.name}» (${i.label}) ya no está disponible y se quitó del carrito.`); return []; }
                const line = lineFrom(v.product, v, Math.min(i.qty, v.stock));
                if (line.qty < i.qty) notes.push(`Solo quedan ${v.stock} de «${i.name}» (${i.label}).`);
                if (line.price !== i.price) notes.push(`El precio de «${i.name}» cambió.`);
                return [line];
            });
            this.save();
            return notes;
        },
    },
});
