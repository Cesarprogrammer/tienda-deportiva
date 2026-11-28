<template>
  <!-- Barra de anuncio -->
  <v-system-bar v-if="shop.settings.announcement" height="32" class="announce justify-center">
    <v-icon icon="mdi-lightning-bolt" size="16" class="mr-1" color="accent" /><span class="text-truncate">{{ shop.settings.announcement }}</span>
  </v-system-bar>

  <v-app-bar :elevation="scrolled ? 2 : 0" border="b" height="68" class="store-bar">
    <div class="store-container d-flex align-center gap-2" style="flex: 1 1 100%; width: 100%">
      <v-app-bar-nav-icon class="d-md-none" @click="menu = true" />
      <router-link to="/" class="logo d-flex align-center text-decoration-none">
        <span class="logo-mark"><v-icon icon="mdi-lightning-bolt" color="white" /></span>
        <span class="logo-text d-none d-sm-inline">{{ shop.storeName }}</span>
      </router-link>

      <div class="search-wrap d-none d-md-flex">
        <v-text-field v-model="q" class="search" placeholder="Buscar tenis, balones, ropa…" prepend-inner-icon="mdi-magnify"
          density="compact" variant="solo-filled" flat rounded="pill" hide-details clearable @keyup.enter="search" @click:clear="q = ''" />
      </div>
      <v-spacer class="d-md-none" />

      <v-btn icon variant="text" class="d-md-none" title="Buscar" @click="searchOpen = !searchOpen"><v-icon icon="mdi-magnify" /></v-btn>
      <v-btn icon variant="text" :to="{ name: 'favorites' }" title="Favoritos">
        <v-badge :content="favs.count" :model-value="favs.count > 0" color="primary"><v-icon icon="mdi-heart-outline" /></v-badge>
      </v-btn>

      <v-menu v-if="auth.user">
        <template #activator="{ props }">
          <v-btn v-bind="props" variant="text" class="px-2" title="Mi cuenta">
            <v-avatar color="secondary" size="30"><span class="text-caption font-weight-bold">{{ auth.initials }}</span></v-avatar>
            <span class="d-none d-lg-inline ml-2">{{ auth.firstName }}</span>
          </v-btn>
        </template>
        <v-list density="compact" min-width="220">
          <v-list-item :title="auth.user.name" :subtitle="auth.user.email" />
          <v-divider class="my-1" />
          <v-list-item v-if="auth.isStaff" prepend-icon="mdi-view-dashboard-outline" title="Panel de control" to="/admin" />
          <v-list-item prepend-icon="mdi-package-variant" title="Mis pedidos" :to="{ name: 'account' }" />
          <v-list-item prepend-icon="mdi-heart-outline" title="Favoritos" :to="{ name: 'favorites' }" />
          <v-list-item :prepend-icon="isDark ? 'mdi-weather-sunny' : 'mdi-weather-night'" :title="isDark ? 'Tema claro' : 'Tema oscuro'" @click="toggleTheme" />
          <v-divider class="my-1" />
          <v-list-item prepend-icon="mdi-logout" title="Cerrar sesión" @click="logout" />
        </v-list>
      </v-menu>
      <v-btn v-else variant="text" :to="{ name: 'login' }" class="px-2" title="Entrar">
        <v-icon icon="mdi-account-outline" /><span class="d-none d-lg-inline ml-1">Entrar</span>
      </v-btn>

      <v-btn color="primary" variant="flat" rounded="pill" class="ml-1 px-3" title="Carrito" @click="cart.drawer = true">
        <v-icon icon="mdi-shopping-outline" /><span class="ml-1 font-weight-bold">{{ cart.count }}</span>
      </v-btn>
    </div>

    <!-- Búsqueda en móvil -->
    <template v-if="searchOpen" #extension>
      <div class="store-container w-100 pb-2">
        <v-text-field v-model="q" placeholder="¿Qué estás buscando?" prepend-inner-icon="mdi-magnify" density="compact" variant="solo-filled"
          flat rounded="pill" hide-details autofocus clearable @keyup.enter="search" />
      </div>
    </template>
  </v-app-bar>

  <!-- Menú de categorías en escritorio -->
  <v-main>
    <nav class="catnav d-none d-md-block">
      <div class="store-container d-flex align-center gap-1 overflow-x-auto no-scrollbar">
        <v-btn variant="text" size="small" :to="{ name: 'catalog' }" exact :active="route.name === 'catalog' && !route.query.sale">Todo</v-btn>
        <v-btn v-for="c in shop.categories" :key="c.id" variant="text" size="small" :prepend-icon="c.icon" :to="{ name: 'category', params: { slug: c.slug } }">{{ c.name }}</v-btn>
        <v-spacer />
        <v-btn variant="text" size="small" color="primary" prepend-icon="mdi-fire" :to="{ name: 'catalog', query: { sale: 1 } }">Ofertas</v-btn>
      </div>
    </nav>

    <router-view v-slot="{ Component }">
      <component :is="Component" :key="route.path" />
    </router-view>

    <!-- Pie de página -->
    <footer class="footer mt-16">
      <div class="store-container py-12">
        <v-row>
          <v-col cols="12" md="4">
            <div class="d-flex align-center mb-3">
              <span class="logo-mark"><v-icon icon="mdi-lightning-bolt" color="white" /></span>
              <span class="logo-text text-white">{{ shop.storeName }}</span>
            </div>
            <p class="text-body-2 footer-muted mb-4" style="max-width: 340px">{{ shop.settings.tagline }}. Calzado, ropa y equipo deportivo con envío a todo México.</p>
            <div class="d-flex gap-2">
              <v-btn v-for="s in ['mdi-instagram', 'mdi-facebook', 'mdi-youtube', 'mdi-music-note']" :key="s" :icon="s" size="small" variant="tonal" color="white" />
            </div>
          </v-col>
          <v-col cols="6" md="2">
            <div class="footer-title">Tienda</div>
            <router-link v-for="c in shop.categories.slice(0, 6)" :key="c.id" class="footer-link" :to="{ name: 'category', params: { slug: c.slug } }">{{ c.name }}</router-link>
          </v-col>
          <v-col cols="6" md="3">
            <div class="footer-title">Ayuda</div>
            <router-link class="footer-link" :to="{ name: 'account' }">Mis pedidos</router-link>
            <span class="footer-link">Envíos: 2 a 5 días hábiles</span>
            <span class="footer-link">Cambios gratis en 30 días</span>
            <span class="footer-link">Pago seguro</span>
          </v-col>
          <v-col cols="12" md="3">
            <div class="footer-title">Contacto</div>
            <div v-if="shop.settings.phone" class="footer-link"><v-icon icon="mdi-phone" size="16" class="mr-2" />{{ shop.settings.phone }}</div>
            <div v-if="shop.settings.email" class="footer-link"><v-icon icon="mdi-email-outline" size="16" class="mr-2" />{{ shop.settings.email }}</div>
            <div v-if="shop.settings.address" class="footer-link"><v-icon icon="mdi-map-marker-outline" size="16" class="mr-2" />{{ shop.settings.address }}</div>
          </v-col>
        </v-row>
        <v-divider class="my-6" color="white" />
        <div class="d-flex flex-wrap align-center gap-3 text-caption footer-muted">
          <span>© {{ new Date().getFullYear() }} {{ shop.storeName }}. Todos los derechos reservados.</span>
          <v-spacer />
          <span class="d-flex align-center gap-2">
            <v-icon icon="mdi-credit-card-outline" /><v-icon icon="mdi-bank-transfer" /><v-icon icon="mdi-cash" /><v-icon icon="mdi-shield-check-outline" />
          </span>
        </div>
      </div>
    </footer>
  </v-main>

  <!-- Menú móvil -->
  <v-navigation-drawer v-model="menu" temporary width="300">
    <div class="d-flex align-center px-4 py-4">
      <span class="logo-mark"><v-icon icon="mdi-lightning-bolt" color="white" /></span>
      <span class="logo-text">{{ shop.storeName }}</span>
    </div>
    <v-divider />
    <v-list nav color="primary">
      <v-list-item prepend-icon="mdi-home-outline" title="Inicio" to="/" exact @click="menu = false" />
      <v-list-item prepend-icon="mdi-storefront-outline" title="Toda la tienda" :to="{ name: 'catalog' }" exact @click="menu = false" />
      <v-list-item prepend-icon="mdi-fire" title="Ofertas" base-color="primary" :to="{ name: 'catalog', query: { sale: 1 } }" @click="menu = false" />
      <v-list-subheader>Categorías</v-list-subheader>
      <v-list-item v-for="c in shop.categories" :key="c.id" :title="c.name" :to="{ name: 'category', params: { slug: c.slug } }" @click="menu = false">
        <template #prepend><v-avatar :color="c.color" size="30" class="mr-1"><v-icon :icon="c.icon" size="18" color="white" /></v-avatar></template>
      </v-list-item>
      <v-divider class="my-2" />
      <v-list-item :prepend-icon="isDark ? 'mdi-weather-sunny' : 'mdi-weather-night'" :title="isDark ? 'Tema claro' : 'Tema oscuro'" @click="toggleTheme" />
    </v-list>
  </v-navigation-drawer>

  <CartDrawer />
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useTheme } from 'vuetify';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useFavoritesStore } from '@/stores/favorites';
import { useShopStore } from '@/stores/shop';
import CartDrawer from '@/components/store/CartDrawer.vue';
import { toast } from '@/api';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const cart = useCartStore();
const favs = useFavoritesStore();
const shop = useShopStore();
const theme = useTheme();

const menu = ref(false);
const searchOpen = ref(false);
const q = ref(route.query.q || '');
const scrolled = ref(false);

watch(() => route.query.q, (v) => { q.value = v || ''; });

function search() {
  const term = (q.value || '').trim();
  searchOpen.value = false;
  router.push({ name: 'catalog', query: term ? { q: term } : {} });
}

const isDark = computed(() => theme.global.current.value.dark);
function toggleTheme() {
  theme.global.name.value = isDark.value ? 'light' : 'dark';
  try { localStorage.setItem('theme', theme.global.name.value); } catch { /* sin almacenamiento */ }
}

async function logout() {
  await auth.logout();
  toast('Cerraste sesión');
  if (route.meta.auth) router.push('/');
}

const onScroll = () => { scrolled.value = window.scrollY > 8; };
onMounted(() => {
  window.addEventListener('scroll', onScroll, { passive: true });
  // Al volver a la tienda se revisan precios y existencias del carrito guardado
  cart.refresh().then((notes) => notes.forEach((n) => toast(n, 'warning'))).catch(() => {});
});
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));
</script>

<style scoped>
.announce { background: rgb(var(--v-theme-ink)) !important; color: #fff !important; font-size: .8rem; font-weight: 600; letter-spacing: .02em; }
.store-bar :deep(.v-toolbar__content) { padding: 0; }
.logo { gap: 10px; color: inherit; }
.logo-mark {
  width: 38px; height: 38px; border-radius: 10px; background: rgb(var(--v-theme-primary)); display: inline-flex; align-items: center; justify-content: center;
  transform: skewX(-8deg); margin-right: 10px; flex: 0 0 auto;
}
.logo-text { font-family: 'Barlow Condensed', sans-serif; font-weight: 800; font-size: 1.45rem; text-transform: uppercase; letter-spacing: .02em; color: rgb(var(--v-theme-on-surface)); white-space: nowrap; }
.search-wrap { flex: 1 1 auto; justify-content: center; padding: 0 24px; min-width: 0; }
.search { max-width: 560px; width: 100%; }
.catnav { border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity)); background: rgb(var(--v-theme-surface)); }
.catnav .v-btn { font-weight: 600; }
.footer { background: rgb(var(--v-theme-ink)); color: #fff; }
.footer-title { font-weight: 700; text-transform: uppercase; letter-spacing: .08em; font-size: .78rem; margin-bottom: 12px; color: rgb(var(--v-theme-accent)); }
.footer-link { display: flex; align-items: center; color: rgba(255, 255, 255, .72); text-decoration: none; font-size: .9rem; padding: 4px 0; }
a.footer-link:hover { color: #fff; }
.footer-muted { color: rgba(255, 255, 255, .6); }
</style>
