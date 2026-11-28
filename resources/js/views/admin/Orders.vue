<template>
  <div>
    <div class="page-header">
      <h1>Pedidos</h1>
    </div>

    <!-- Estados con contador -->
    <div class="d-flex flex-wrap gap-2 mb-4">
      <v-chip v-for="s in statusTabs" :key="s.value ?? 'all'" :color="filters.status === s.value ? (s.color || 'primary') : undefined"
        :variant="filters.status === s.value ? 'flat' : 'outlined'" size="default" class="font-weight-medium" @click="setStatus(s.value)">
        <v-icon v-if="s.icon" :icon="s.icon" start size="18" />
        {{ s.label }}
        <span class="ml-2 font-weight-bold" style="opacity: .8">{{ s.count }}</span>
      </v-chip>
    </div>

    <v-card>
      <div class="d-flex flex-wrap gap-3 pa-4 pb-0">
        <v-text-field v-model="filters.q" prepend-inner-icon="mdi-magnify" label="Buscar por folio, cliente o correo" clearable hide-details
          style="min-width: 240px; flex: 2" @update:model-value="debouncedReload" />
        <v-text-field v-model="filters.from" type="date" label="Desde" hide-details clearable style="min-width: 150px; flex: 1" @update:model-value="reload" />
        <v-text-field v-model="filters.to" type="date" label="Hasta" hide-details clearable style="min-width: 150px; flex: 1" @update:model-value="reload" />
      </div>

      <v-data-table-server
        v-model:items-per-page="perPage" v-model:page="page"
        :headers="headers" :items="items" :items-length="total" :loading="loading"
        :items-per-page-options="[10, 15, 25, 50]" class="mt-2" @update:options="load" @click:row="(_, { item }) => open(item)">
        <template #item.folio="{ item }"><span class="font-weight-bold">{{ item.folio }}</span></template>
        <template #item.customer_name="{ item }">
          <div class="py-2">
            <div class="font-weight-medium">{{ item.customer_name }}</div>
            <div class="text-caption text-medium-emphasis">{{ item.email }}</div>
          </div>
        </template>
        <template #item.created_at="{ item }"><span class="text-no-wrap">{{ dateTime(item.created_at) }}</span></template>
        <template #item.items_count="{ item }">{{ item.items_count }}</template>
        <template #item.payment_method="{ item }">
          <span class="text-no-wrap"><v-icon :icon="PAYMENT[item.payment_method]?.icon" size="18" class="mr-1" />{{ PAYMENT[item.payment_method]?.label }}</span>
        </template>
        <template #item.total="{ item }"><span class="money font-weight-bold">{{ money(item.total) }}</span></template>
        <template #item.status="{ item }">
          <v-chip :color="ORDER_STATUS[item.status]?.color" variant="tonal" :prepend-icon="ORDER_STATUS[item.status]?.icon">{{ ORDER_STATUS[item.status]?.short }}</v-chip>
        </template>
        <template #no-data><div class="pa-8 text-medium-emphasis">No hay pedidos con esos filtros.</div></template>
      </v-data-table-server>
    </v-card>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { errorMessage, toast } from '@/api';
import { money, dateTime, ORDER_STATUS, PAYMENT } from '@/utils/format';

const route = useRoute();
const router = useRouter();

const filters = reactive({ q: '', status: route.query.status || null, from: null, to: null });
const items = ref([]);
const total = ref(0);
const counts = ref({});
const loading = ref(false);
const page = ref(1);
const perPage = ref(15);

const headers = [
  { title: 'Folio', key: 'folio', sortable: false },
  { title: 'Cliente', key: 'customer_name', sortable: false },
  { title: 'Fecha', key: 'created_at', sortable: false },
  { title: 'Art.', key: 'items_count', sortable: false, align: 'center' },
  { title: 'Pago', key: 'payment_method', sortable: false },
  { title: 'Total', key: 'total', sortable: false, align: 'end' },
  { title: 'Estado', key: 'status', sortable: false },
];

const statusTabs = computed(() => {
  const all = Object.values(counts.value).reduce((a, b) => a + Number(b), 0);
  return [
    { value: null, label: 'Todos', count: all },
    ...Object.entries(ORDER_STATUS).map(([k, s]) => ({ value: k, label: s.short, color: s.color, icon: s.icon, count: Number(counts.value[k] || 0) })),
  ];
});

async function load() {
  loading.value = true;
  try {
    const { data } = await api.get('/admin/orders', {
      params: { page: page.value, per_page: perPage.value, q: filters.q || undefined, status: filters.status || undefined, from: filters.from || undefined, to: filters.to || undefined },
    });
    items.value = data.data;
    total.value = data.total;
    counts.value = data.counts || {};
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    loading.value = false;
  }
}

function reload() {
  if (page.value !== 1) page.value = 1; // dispara update:options → load
  else load();
}
let timer;
function debouncedReload() {
  clearTimeout(timer);
  timer = setTimeout(reload, 350);
}

function setStatus(s) {
  filters.status = s;
  router.replace({ query: s ? { status: s } : {} });
  reload();
}

function open(item) {
  router.push(`/admin/pedidos/${item.id}`);
}
</script>

<style scoped>
:deep(tbody tr) { cursor: pointer; }
</style>
