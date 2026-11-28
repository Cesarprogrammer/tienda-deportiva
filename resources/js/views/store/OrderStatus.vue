<template>
  <div class="store-container pt-8" style="max-width: 1100px">
    <div v-if="loading" class="d-flex justify-center py-16"><v-progress-circular indeterminate color="primary" size="48" /></div>

    <div v-else-if="!order" class="text-center py-16">
      <div class="text-h6 font-weight-bold mb-2">No encontramos este pedido</div>
      <div class="text-body-2 text-medium-emphasis mb-6">Revisa que el enlace esté completo.</div>
      <v-btn color="primary" variant="flat" to="/">Ir al inicio</v-btn>
    </div>

    <template v-else>
      <div v-if="isNew" class="thanks mb-6">
        <v-avatar color="success" size="64" class="mb-3"><v-icon icon="mdi-check-bold" size="36" color="white" /></v-avatar>
        <h1 class="display" style="font-size: clamp(2rem, 5vw, 2.8rem)">¡Gracias por tu compra, {{ order.customer_name.split(' ')[0] }}!</h1>
        <p class="text-body-1 text-medium-emphasis mt-2">
          Recibimos tu pedido <strong>{{ order.folio }}</strong>. Te enviaremos la confirmación a <strong>{{ order.email }}</strong>.
        </p>
        <v-alert type="info" variant="tonal" density="compact" class="mt-4 text-left mx-auto" style="max-width: 640px" icon="mdi-bookmark-outline">
          Guarda esta página para consultar el estado de tu pedido en cualquier momento.
          <v-btn size="small" variant="text" prepend-icon="mdi-content-copy" class="ml-1" @click="copyLink">Copiar enlace</v-btn>
        </v-alert>
      </div>
      <h1 v-else class="display mb-6" style="font-size: 2.4rem">Seguimiento de pedido</h1>

      <OrderView :order="order" />

      <div class="d-flex flex-wrap justify-center gap-3 mt-8">
        <v-btn color="primary" variant="flat" size="large" :to="{ name: 'catalog' }">Seguir comprando</v-btn>
        <v-btn v-if="auth.user" variant="outlined" size="large" :to="{ name: 'account' }">Ver mis pedidos</v-btn>
      </div>
    </template>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api, { toast } from '@/api';
import { useAuthStore } from '@/stores/auth';
import OrderView from '@/components/store/OrderView.vue';

const route = useRoute();
const auth = useAuthStore();
const order = ref(null);
const loading = ref(true);
const isNew = !!route.query.nuevo;

async function copyLink() {
  try {
    await navigator.clipboard.writeText(location.origin + route.path);
    toast('Enlace copiado');
  } catch { toast('No se pudo copiar', 'error'); }
}

onMounted(async () => {
  try { order.value = (await api.get(`/store/orders/${route.params.token}`)).data; } catch { order.value = null; } finally { loading.value = false; }
});
</script>

<style scoped>
.thanks { text-align: center; padding: 32px 16px; border-radius: 20px; background: radial-gradient(circle at 50% 0, rgba(var(--v-theme-success), .14), transparent 70%); }
</style>
