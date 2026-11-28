import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useShopStore } from '@/stores/shop';

// Cada pantalla se carga por separado (lazy) al visitarla
const storeViews = import.meta.glob('../views/store/*.vue');
const adminViews = import.meta.glob('../views/admin/*.vue');
const store = (name) => storeViews[`../views/store/${name}.vue`];
const admin = (name) => adminViews[`../views/admin/${name}.vue`];

const routes = [
    // ---------- Tienda ----------
    {
        path: '/',
        component: () => import('@/layouts/StoreLayout.vue'),
        children: [
            { path: '', name: 'home', component: store('Home') },
            { path: 'tienda', name: 'catalog', component: store('Catalog'), meta: { title: 'Tienda' } },
            { path: 'categoria/:slug', name: 'category', component: store('Catalog') },
            { path: 'producto/:slug', name: 'product', component: store('Product') },
            { path: 'carrito', name: 'cart', component: store('Cart'), meta: { title: 'Carrito' } },
            { path: 'checkout', name: 'checkout', component: store('Checkout'), meta: { title: 'Finalizar compra' } },
            { path: 'pedido/:token', name: 'order-status', component: store('OrderStatus'), meta: { title: 'Mi pedido' } },
            { path: 'favoritos', name: 'favorites', component: store('Favorites'), meta: { title: 'Favoritos' } },
            { path: 'entrar', name: 'login', component: store('Auth'), meta: { title: 'Entrar', guest: true } },
            { path: 'cuenta', name: 'account', component: store('Account'), meta: { title: 'Mi cuenta', auth: true } },
            { path: 'cuenta/pedidos/:id', name: 'account-order', component: store('AccountOrder'), meta: { title: 'Pedido', auth: true } },
        ],
    },

    // ---------- Panel de control ----------
    { path: '/admin/login', name: 'admin-login', component: admin('Login'), meta: { title: 'Panel · Entrar' } },
    {
        path: '/admin',
        component: () => import('@/layouts/AdminLayout.vue'),
        meta: { staff: true },
        children: [
            { path: '', name: 'admin-dashboard', component: admin('Dashboard'), meta: { title: 'Resumen' } },
            { path: 'pedidos', name: 'admin-orders', component: admin('Orders'), meta: { title: 'Pedidos' } },
            { path: 'pedidos/:id', name: 'admin-order', component: admin('OrderDetail'), meta: { title: 'Pedido' } },
            { path: 'productos', name: 'admin-products', component: admin('Products'), meta: { title: 'Productos' } },
            { path: 'productos/nuevo', name: 'admin-product-new', component: admin('ProductForm'), meta: { title: 'Nuevo producto' } },
            { path: 'productos/:id', name: 'admin-product', component: admin('ProductForm'), meta: { title: 'Editar producto' } },
            { path: 'categorias', name: 'admin-categories', component: admin('Categories'), meta: { title: 'Categorías' } },
            { path: 'marcas', name: 'admin-brands', component: admin('Brands'), meta: { title: 'Marcas' } },
            { path: 'clientes', name: 'admin-customers', component: admin('Customers'), meta: { title: 'Clientes' } },
            { path: 'cupones', name: 'admin-coupons', component: admin('Coupons'), meta: { title: 'Cupones' } },
            { path: 'usuarios', name: 'admin-users', component: admin('Users'), meta: { title: 'Usuarios', admin: true } },
            { path: 'configuracion', name: 'admin-settings', component: admin('Settings'), meta: { title: 'Configuración', admin: true } },
        ],
    },

    { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, saved) {
        if (saved) return saved;
        // Cambiar solo filtros/página del catálogo no debe brincar arriba de golpe
        if (to.name === from.name && to.path === from.path) return false;
        return { top: 0 };
    },
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();
    await auth.ensureUser();

    if (to.matched.some((r) => r.meta.staff)) {
        if (!auth.user) return { name: 'admin-login', query: { next: to.fullPath } };
        if (!auth.isStaff) return { name: 'home' };
        if (to.meta.admin && !auth.isAdmin) return { name: 'admin-dashboard' };
    }
    if (to.meta.auth && !auth.user) return { name: 'login', query: { next: to.fullPath } };
    if (to.meta.guest && auth.user) return { name: auth.isStaff ? 'admin-dashboard' : 'account' };
    if (to.name === 'admin-login' && auth.isStaff) return { name: 'admin-dashboard' };
});

router.afterEach((to) => {
    const shop = useShopStore();
    const name = shop.storeName;
    // Producto y categoría ponen su propio título al cargar
    if (to.meta.title) document.title = `${to.meta.title} · ${name}`;
    else if (to.name === 'home') document.title = `${name} · ${shop.settings.tagline || ''}`;
});

/** Si la página quedó abierta con una versión anterior del build, se recarga una vez la ruta destino. */
const RELOAD_KEY = 'chunk-reload';
router.onError((err, to) => {
    if (!/dynamically imported module|Importing a module script|module script|Failed to fetch|Loading chunk/i.test(err?.message || '')) return;
    try {
        if (sessionStorage.getItem(RELOAD_KEY)) return;
        sessionStorage.setItem(RELOAD_KEY, '1');
    } catch { /* sin almacenamiento */ }
    window.location.assign(to?.fullPath || window.location.href);
});
router.isReady().then(() => { try { sessionStorage.removeItem(RELOAD_KEY); } catch { /* nada */ } });

export default router;
