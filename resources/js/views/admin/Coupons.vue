<template>
  <div>
    <div class="page-header">
      <h1>Cupones</h1>
      <v-btn color="primary" prepend-icon="mdi-plus" size="large" @click="openDialog()">Nuevo cupón</v-btn>
    </div>

    <v-card>
      <v-data-table :headers="headers" :items="items" :loading="loading" items-per-page="25">
        <template #item.code="{ item }">
          <div class="d-flex align-center py-2">
            <div class="coupon-code mr-2">{{ item.code }}</div>
            <v-btn icon="mdi-content-copy" size="x-small" variant="text" title="Copiar código" @click="copy(item.code)" />
          </div>
        </template>
        <template #item.value="{ item }">
          <span class="font-weight-bold">{{ item.type === 'percent' ? `${Number(item.value)}%` : money(item.value, true) }}</span>
          <span class="text-medium-emphasis text-caption"> de descuento</span>
        </template>
        <template #item.min_total="{ item }">{{ Number(item.min_total) ? `Desde ${money(item.min_total, true)}` : 'Sin mínimo' }}</template>
        <template #item.expires_at="{ item }">{{ item.expires_at ? date(item.expires_at + 'T12:00') : 'Sin vencimiento' }}</template>
        <template #item.used_count="{ item }">
          {{ item.used_count }}<span v-if="item.usage_limit" class="text-medium-emphasis"> / {{ item.usage_limit }}</span>
        </template>
        <template #item.status="{ item }">
          <v-chip :color="status(item).color" variant="tonal" :prepend-icon="status(item).icon">{{ status(item).label }}</v-chip>
        </template>
        <template #item.actions="{ item }">
          <div class="d-flex justify-end">
            <v-btn icon="mdi-pencil-outline" variant="text" size="small" title="Editar" @click="openDialog(item)" />
            <v-btn icon="mdi-delete-outline" variant="text" size="small" color="error" title="Eliminar" @click="remove(item)" />
          </div>
        </template>
        <template #no-data><div class="pa-8 text-medium-emphasis">Aún no hay cupones.</div></template>
      </v-data-table>
    </v-card>

    <v-dialog v-model="dialog" max-width="520">
      <v-card>
        <v-card-title class="pt-5 px-6">{{ form.id ? 'Editar cupón' : 'Nuevo cupón' }}</v-card-title>
        <v-card-text class="px-6">
          <v-text-field v-model="form.code" label="Código *" :error-messages="errors.code" placeholder="Ej. VERANO15"
            hint="Sin espacios. Se guarda en mayúsculas." persistent-hint class="mb-3" style="text-transform: uppercase" autofocus>
            <template #append-inner><v-btn size="small" variant="text" @click="randomCode">Generar</v-btn></template>
          </v-text-field>
          <v-btn-toggle v-model="form.type" mandatory color="primary" variant="outlined" divided density="comfortable" class="mb-4 w-100" rounded="lg">
            <v-btn value="percent" class="flex-grow-1" prepend-icon="mdi-percent">Porcentaje</v-btn>
            <v-btn value="fixed" class="flex-grow-1" prepend-icon="mdi-cash">Monto fijo</v-btn>
          </v-btn-toggle>
          <v-row dense>
            <v-col cols="6">
              <v-text-field v-model="form.value" type="number" min="0" label="Valor *" :prefix="form.type === 'fixed' ? '$' : undefined"
                :suffix="form.type === 'percent' ? '%' : undefined" :error-messages="errors.value" />
            </v-col>
            <v-col cols="6">
              <v-text-field v-model="form.min_total" type="number" min="0" label="Compra mínima" prefix="$" :error-messages="errors.min_total" />
            </v-col>
            <v-col cols="6">
              <v-text-field v-model="form.expires_at" type="date" label="Vence el" clearable :error-messages="errors.expires_at" />
            </v-col>
            <v-col cols="6">
              <v-text-field v-model="form.usage_limit" type="number" min="1" label="Límite de usos" placeholder="Ilimitado" clearable :error-messages="errors.usage_limit" />
            </v-col>
          </v-row>
          <v-switch v-model="form.is_active" label="Cupón activo" color="success" />
        </v-card-text>
        <v-card-actions class="px-6 pb-4">
          <v-spacer />
          <v-btn variant="text" @click="dialog = false">Cancelar</v-btn>
          <v-btn color="primary" variant="flat" :loading="saving" @click="save">Guardar</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api, { errorMessage, fieldErrors, toast } from '@/api';
import { useUiStore } from '@/stores/ui';
import { money, date } from '@/utils/format';

const ui = useUiStore();
const items = ref([]);
const loading = ref(true);
const dialog = ref(false);
const saving = ref(false);
const errors = ref({});
const form = ref({});

const headers = [
  { title: 'Código', key: 'code' },
  { title: 'Descuento', key: 'value' },
  { title: 'Condición', key: 'min_total', sortable: false },
  { title: 'Vigencia', key: 'expires_at' },
  { title: 'Usos', key: 'used_count', align: 'center' },
  { title: 'Estado', key: 'status', sortable: false },
  { title: '', key: 'actions', sortable: false, align: 'end' },
];

function status(c) {
  const today = new Date().toISOString().slice(0, 10);
  if (!c.is_active) return { label: 'Inactivo', color: 'grey', icon: 'mdi-pause-circle-outline' };
  if (c.expires_at && c.expires_at < today) return { label: 'Vencido', color: 'error', icon: 'mdi-calendar-remove' };
  if (c.usage_limit && c.used_count >= c.usage_limit) return { label: 'Agotado', color: 'warning', icon: 'mdi-ticket-outline' };
  return { label: 'Vigente', color: 'success', icon: 'mdi-check-circle-outline' };
}

async function load() {
  try {
    items.value = (await api.get('/admin/coupons')).data;
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    loading.value = false;
  }
}

function openDialog(c = null) {
  errors.value = {};
  form.value = c
    ? { id: c.id, code: c.code, type: c.type, value: c.value, min_total: c.min_total, expires_at: c.expires_at, usage_limit: c.usage_limit, is_active: c.is_active }
    : { code: '', type: 'percent', value: 10, min_total: 0, expires_at: null, usage_limit: null, is_active: true };
  dialog.value = true;
}

function randomCode() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  form.value.code = 'TD' + Array.from({ length: 6 }, () => chars[Math.floor(Math.random() * chars.length)]).join('');
}

async function save() {
  saving.value = true;
  errors.value = {};
  try {
    const body = { ...form.value, usage_limit: form.value.usage_limit || null, expires_at: form.value.expires_at || null, min_total: form.value.min_total || 0 };
    if (form.value.id) await api.put(`/admin/coupons/${form.value.id}`, body);
    else await api.post('/admin/coupons', body);
    toast('Cupón guardado');
    dialog.value = false;
    load();
  } catch (e) {
    errors.value = fieldErrors(e);
  } finally {
    saving.value = false;
  }
}

async function remove(c) {
  if (!(await ui.ask(`¿Eliminar el cupón ${c.code}?`, 'Los pedidos que ya lo usaron no se modifican.', 'error', 'Eliminar'))) return;
  try {
    await api.delete(`/admin/coupons/${c.id}`);
    toast('Cupón eliminado');
    load();
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

async function copy(text) {
  try { await navigator.clipboard.writeText(text); toast('Código copiado'); } catch { /* sin portapapeles */ }
}

onMounted(load);
</script>

<style scoped>
.coupon-code {
  font-family: ui-monospace, Consolas, monospace; font-weight: 700; letter-spacing: .06em; padding: 4px 10px; border-radius: 6px;
  border: 1.5px dashed rgb(var(--v-theme-primary)); color: rgb(var(--v-theme-primary)); background: rgba(var(--v-theme-primary), .06);
}
</style>
