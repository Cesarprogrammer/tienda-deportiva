const mxn = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
const mxn0 = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });

/** $1,234.50 — sin decimales si son ,00 y `compact` es true. */
export function money(v, compact = false) {
    const n = Number(v || 0);
    return compact && Number.isInteger(n) ? mxn0.format(n) : mxn.format(n);
}

export function date(v, opts = { day: 'numeric', month: 'short', year: 'numeric' }) {
    if (!v) return '';
    return new Date(v).toLocaleDateString('es-MX', opts);
}

export function dateTime(v) {
    if (!v) return '';
    return new Date(v).toLocaleString('es-MX', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

export function discountPct(p) {
    return p?.compare_price > p?.price ? Math.round((1 - p.price / p.compare_price) * 100) : 0;
}

export const ORDER_STATUS = {
    pendiente: { label: 'Pendiente de pago', short: 'Pendiente', color: 'warning', icon: 'mdi-clock-outline' },
    pagado: { label: 'Pagado', short: 'Pagado', color: 'info', icon: 'mdi-credit-card-check-outline' },
    enviado: { label: 'Enviado', short: 'Enviado', color: 'primary', icon: 'mdi-truck-fast-outline' },
    entregado: { label: 'Entregado', short: 'Entregado', color: 'success', icon: 'mdi-package-variant-closed-check' },
    cancelado: { label: 'Cancelado', short: 'Cancelado', color: 'error', icon: 'mdi-close-circle-outline' },
};

export const PAYMENT = {
    tarjeta: { label: 'Tarjeta', icon: 'mdi-credit-card-outline' },
    transferencia: { label: 'Transferencia', icon: 'mdi-bank-transfer' },
    contra_entrega: { label: 'Pago contra entrega', icon: 'mdi-cash' },
};

export const GENDERS = {
    hombre: 'Hombre',
    mujer: 'Mujer',
    unisex: 'Unisex',
    ninos: 'Niños',
};

export function folio(id) {
    return 'TD-' + String(id).padStart(6, '0');
}
