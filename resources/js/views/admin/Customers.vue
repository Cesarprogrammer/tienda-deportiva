<template>
  <div>
    <div class="page-header">
      <h1>Clientes</h1>
    </div>

    <v-card>
      <v-text-field v-model="q" prepend-inner-icon="mdi-magnify" label="Buscar por nombre, correo o teléfono" hide-details clearable
        class="pa-4 pb-2" style="max-width: 420px" @update:model-value="debouncedReload" />
      <v-data-table-server
        v-model:items-per-page="perPage" v-model:page="page"
        :headers="headers" :items="items" :items-length="total" :loading="loading"
        :items-per-page-options="[10, 15, 25, 50]" @update:options="load" @click:row="(_, { item }) => open(item)">
        <template #item.name="{ item }">
          <div class="d-flex align-center py-2">
            <v-avatar :color="item.is_active ? 'primary' : 'grey'" variant="tonal" class="mr-3 font-weight-bold">{{ initials(item.name) }}</v-avatar>
            <div>
              <div class="font-weight-medium">{{ item.name }} <v-chip v-if="!item.is_active" size="x-small" color="error" variant="tonal" class="ml-1">Bloqueado</v-chip></div>
              <div class="text-caption text-medium-emphasis">{{ item.email }}</div>
            </div>
          </div>
        </template>
        <template #item.phone="{ item }">{{ item.phone || '—' }}</template>
        <template #item.orders_count="{ item }"><v-chip variant="tonal">{{ item.orders_count }}</v-chip></template>
        <template #item.spent="{ item }"><span class="money font-weight-bold">{{ money(item.spent || 0) }}</span></template>
        <template #item.last_order_at="{ item }">{{ item.last_order_at ? date(item.last_order_at) : '—' }}</template>
        <template #item.created_at="{ item }">{{ date(item.created_at) }}</template>
        <template #no-data><div class="pa-8 text-medium-emphasis">No hay clientes.</div></template>
      </v-data-table-server>
    </v-card>

    <v-dialog v-model="dialog" max-width="720" scrollable>
      <v-card v-if="detail">
        <v-card-title class="d-flex align-center pt-5 px-6">
          <v-avatar color="primary" variant="tonal" class="mr-3 font-weight-bold">{{ initials(detail.customer.name) }}</v-avatar>
          <div class="mr-auto">
            <div>{{ detail.customer.name }}</div>
            <div class="text-caption text-medium-emphasis">Cliente desde {{ date(detail.customer.created_at) }}</div>
          </div>
          <v-btn icon="mdi-close" variant="text" @click="dialog = false" />
        </v-card-title>
        <v-card-text class="px-6">
          <v-row dense class="mb-3">
            <v-col cols="12" sm="6">
              <div class="d-flex align-center mb-1"><v-icon icon="mdi-email-outline" size="18" class="mr-2" /><a :href="`mailto:${detail.customer.email}`">{{ detail.customer.email }}</a></div>
              <div v-if="detail.customer.phone" class="d-flex align-center"><v-icon icon="mdi-phone-outline" size="18" class="mr-2" />{{ detail.customer.phone }}</div>
            </v-col>
            <v-col cols="6" sm="3">
              <div class="stat-label">Pedidos</div>
              <div class="text-h6 font-weight-bold">{{ detail.orders.length }}</div>
            </v-col>
            <v-col cols="6" sm="3">
              <div class="stat-label">Total comprado</div>
              <div class="text-h6 font-weight-bold money">{{ money(spent) }}</div>
            </v-col>
          </v-row>

          <div class="font-weight-bold mb-2">Historial de pedidos</div>
          <v-list v-if="detail.orders.length" density="comfortable" class="border rounded-lg py-0">
            <template v-for="(o, i) in detail.orders" :key="o.id">
              <v-divider v-if="i" />
              <v-list-item :to="`/admin/pedidos/${o.id}`" @click="dialog = false">
                <v-list-item-title class="font-weight-medium">{{ o.folio }}</v-list-item-title>
                <v-list-item-subtitle>{{ dateTime(o.created_at) }} · {{ o.items_count }} artículo{{ o.items_count === 1 ? '' : 's' }}</v-list-item-subtitle>
                <template #append>
                  <v-chip :color="ORDER_STATUS[o.status]?.color" variant="tonal" class="mr-3">{{ ORDER_STATUS[o.status]?.short }}</v-chip>
                  <span class="money font-weight-bold">{{ money(o.total) }}</span>
                </template>
              </v-list-item>
            </template>
          </v-list>
          <div v-else class="text-medium-emphasis text-body-2">Aún no ha hecho pedidos.</div>
        </v-card-text>
        <v-card-actions class="px-6 pb-4">
          <v-btn :color="detail.customer.is_active ? 'error' : 'success'" variant="tonal"
            :prepend-icon="detail.customer.is_active ? 'mdi-account-cancel-outline' : 'mdi-account-check-outline'" :loading="saving" @click="toggleActive">
            {{ detail.customer.is_active ? 'Bloquear cuenta' : 'Reactivar cuenta' }}
          </v-btn>
          <v-spacer />
          <v-btn variant="text" @click="dialog = false">Cerrar</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import api, { errorMessage, toast } from '@/api';
import { useUiStore } from '@/stores/ui';
import { money, date, dateTime, ORDER_STATUS } from '@/utils/format';

const ui = useUiStore();
const q = ref('');
const items = ref([]);
const total = ref(0);
const loading = ref(false);
const page = ref(1);
const perPage = ref(15);
const dialog = ref(false);
const detail = ref(null);
const saving = ref(false);

const headers = [
  { title: 'Cliente', key: 'name', sortable: false },
  { title: 'Teléfono', key: 'phone', sortable: false },
  { title: 'Pedidos', key: 'orders_count', sortable: false, align: 'center' },
  { title: 'Total comprado', key: 'spent', sortable: false, align: 'end' },
  { title: 'Último pedido', key: 'last_order_at', sortable: false },
  { title: 'Registro', key: 'created_at', sortable: false },
];

const spent = computed(() => detail.value.orders.filter((o) => ['pagado', 'enviado', 'entregado'].includes(o.status)).reduce((a, o) => a + Number(o.total), 0));
const initials = (n) => n.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase();

async function load() {
  loading.value = true;
  try {
    const { data } = await api.get('/admin/customers', { params: { page: page.value, per_page: perPage.value, q: q.value || undefined } });
    items.value = data.data;
    total.value = data.total;
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    loading.value = false;
  }
}

let timer;
function debouncedReload() {
  clearTimeout(timer);
  timer = setTimeout(() => { if (page.value !== 1) page.value = 1; else load(); }, 350);
}

async function open(item) {
  try {
    detail.value = (await api.get(`/admin/customers/${item.id}`)).data;
    dialog.value = true;
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

async function toggleActive() {
  const c = detail.value.customer;
  if (c.is_active && !(await ui.ask(`¿Bloquear la cuenta de ${c.name}?`, 'No podrá iniciar sesión hasta que la reactives. Sus pedidos no se modifican.', 'error', 'Bloquear'))) return;
  saving.value = true;
  try {
    const { data } = await api.put(`/admin/customers/${c.id}`, { is_active: !c.is_active });
    detail.value.customer = data;
    const row = items.value.find((i) => i.id === c.id);
    if (row) row.is_active = data.is_active;
    toast(data.is_active ? 'Cuenta reactivada' : 'Cuenta bloqueada');
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    saving.value = false;
  }
}
</script>

<style scoped>
:deep(tbody tr) { cursor: pointer; }
</style>
