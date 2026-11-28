<template>
  <v-navigation-drawer v-model="drawer" :rail="rail && !mobile" :permanent="!mobile" :temporary="mobile" width="252" class="admin-drawer">
    <div class="d-flex align-center px-4 py-4" style="gap: 10px">
      <v-avatar color="primary" size="38" rounded="lg"><v-icon icon="mdi-lightning-bolt" /></v-avatar>
      <div v-if="!rail || mobile" class="overflow-hidden">
        <div class="font-display text-h6 text-truncate" style="line-height: 1.1">{{ shop.storeName }}</div>
        <div class="text-caption text-medium-emphasis">Panel de control</div>
      </div>
    </div>
    <v-divider />
    <v-list nav density="comfortable" color="primary">
      <template v-for="item in menu" :key="item.title || item.header">
        <v-list-subheader v-if="item.header && (!rail || mobile)" class="text-uppercase font-weight-bold" style="font-size: .7rem">{{ item.header }}</v-list-subheader>
        <v-divider v-else-if="item.header" class="my-2" />
        <v-list-item v-else :to="item.to" :prepend-icon="item.icon" :title="item.title" :exact="item.exact" rounded="lg">
          <template v-if="item.badge" #append>
            <v-badge :content="item.badge" color="warning" inline />
          </template>
        </v-list-item>
      </template>
    </v-list>
  </v-navigation-drawer>

  <v-app-bar flat border="b" density="comfortable">
    <v-app-bar-nav-icon @click="mobile ? (drawer = !drawer) : (rail = !rail)" />
    <v-app-bar-title class="text-body-1 font-weight-bold">{{ route.meta.title }}</v-app-bar-title>
    <v-btn variant="text" prepend-icon="mdi-storefront-outline" href="/" target="_blank" class="d-none d-sm-flex">Ver tienda</v-btn>
    <v-btn icon="mdi-storefront-outline" variant="text" href="/" target="_blank" class="d-sm-none" title="Ver tienda" />
    <v-btn :icon="isDark ? 'mdi-weather-sunny' : 'mdi-weather-night'" variant="text" title="Cambiar tema" @click="toggleTheme" />
    <v-menu>
      <template #activator="{ props }">
        <v-btn v-bind="props" variant="text" class="mr-2">
          <v-avatar color="secondary" size="30" class="mr-sm-2"><span class="text-caption font-weight-bold">{{ auth.initials }}</span></v-avatar>
          <span class="d-none d-sm-inline">{{ auth.firstName }}</span>
          <v-icon icon="mdi-chevron-down" size="small" class="d-none d-sm-inline" />
        </v-btn>
      </template>
      <v-list density="compact" min-width="220">
        <v-list-item :title="auth.user?.name" :subtitle="auth.isAdmin ? 'Administrador' : 'Empleado'" />
        <v-divider />
        <v-list-item prepend-icon="mdi-logout" title="Cerrar sesión" @click="logout" />
      </v-list>
    </v-menu>
  </v-app-bar>

  <v-main>
    <v-container fluid class="pa-4 pa-md-6" style="max-width: 1440px">
      <router-view :key="route.path" @changed="loadCounts" />
    </v-container>
  </v-main>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useDisplay, useTheme } from 'vuetify';
import { useAuthStore } from '@/stores/auth';
import { useShopStore } from '@/stores/shop';
import api from '@/api';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const shop = useShopStore();
const theme = useTheme();
const { mobile } = useDisplay();

const drawer = ref(!mobile.value);
const rail = ref(false);
const pending = ref(0);

const menu = computed(() => [
  { title: 'Resumen', icon: 'mdi-view-dashboard-outline', to: '/admin', exact: true },
  { title: 'Pedidos', icon: 'mdi-receipt-text-outline', to: '/admin/pedidos', badge: pending.value || null },
  { header: 'Catálogo' },
  { title: 'Productos', icon: 'mdi-shoe-sneaker', to: '/admin/productos' },
  { title: 'Categorías', icon: 'mdi-shape-outline', to: '/admin/categorias' },
  { title: 'Marcas', icon: 'mdi-tag-outline', to: '/admin/marcas' },
  { header: 'Ventas' },
  { title: 'Clientes', icon: 'mdi-account-group-outline', to: '/admin/clientes' },
  { title: 'Cupones', icon: 'mdi-ticket-percent-outline', to: '/admin/cupones' },
  ...(auth.isAdmin ? [
    { header: 'Administración' },
    { title: 'Usuarios', icon: 'mdi-account-key-outline', to: '/admin/usuarios' },
    { title: 'Configuración', icon: 'mdi-cog-outline', to: '/admin/configuracion' },
  ] : []),
]);

const isDark = computed(() => theme.global.current.value.dark);
function toggleTheme() {
  theme.global.name.value = isDark.value ? 'light' : 'dark';
  try { localStorage.setItem('theme', theme.global.name.value); } catch { /* sin almacenamiento */ }
}

async function logout() {
  await auth.logout();
  router.push('/admin/login');
}

/** Pedidos pendientes (pendientes de pago + pagados por enviar) para la insignia del menú. */
async function loadCounts() {
  try {
    const { data } = await api.get('/admin/orders', { params: { per_page: 5 } });
    pending.value = Number(data.counts?.pendiente || 0) + Number(data.counts?.pagado || 0);
  } catch { /* no es crítico */ }
}
watch(() => route.fullPath, () => { if (mobile.value) drawer.value = false; loadCounts(); });

onMounted(() => {
  loadCounts();
  shop.load().catch(() => {});
});
</script>
