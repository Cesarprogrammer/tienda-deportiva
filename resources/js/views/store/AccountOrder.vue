<template>
  <div class="store-container pt-8" style="max-width: 1100px">
    <v-btn variant="text" prepend-icon="mdi-arrow-left" class="mb-4 ml-n3" :to="{ name: 'account' }">Mis pedidos</v-btn>
    <div v-if="loading" class="d-flex justify-center py-16"><v-progress-circular indeterminate color="primary" size="48" /></div>
    <div v-else-if="!order" class="text-center py-16 text-h6">No encontramos este pedido.</div>
    <OrderView v-else :order="order" />
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api from '@/api';
import OrderView from '@/components/store/OrderView.vue';

const route = useRoute();
const order = ref(null);
const loading = ref(true);

onMounted(async () => {
  try { order.value = (await api.get(`/account/orders/${route.params.id}`)).data; } catch { order.value = null; } finally { loading.value = false; }
});
</script>
