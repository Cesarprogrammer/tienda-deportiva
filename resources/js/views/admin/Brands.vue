<template>
  <div>
    <div class="page-header">
      <h1>Marcas</h1>
      <v-btn color="primary" prepend-icon="mdi-plus" size="large" @click="openDialog()">Nueva marca</v-btn>
    </div>

    <v-card>
      <v-text-field v-model="search" prepend-inner-icon="mdi-magnify" label="Buscar marca" hide-details clearable class="pa-4 pb-2" style="max-width: 360px" />
      <v-data-table :headers="headers" :items="items" :search="search" :loading="loading" items-per-page="25">
        <template #item.name="{ item }">
          <div class="d-flex align-center py-2">
            <v-avatar color="secondary" variant="tonal" rounded="lg" class="mr-3 font-display">{{ item.name.slice(0, 2) }}</v-avatar>
            <span class="font-weight-medium">{{ item.name }}</span>
          </div>
        </template>
        <template #item.products_count="{ item }"><v-chip variant="tonal">{{ item.products_count }}</v-chip></template>
        <template #item.is_active="{ item }">
          <v-chip :color="item.is_active ? 'success' : undefined" variant="tonal">{{ item.is_active ? 'Activa' : 'Oculta' }}</v-chip>
        </template>
        <template #item.actions="{ item }">
          <div class="d-flex justify-end">
            <v-btn icon="mdi-pencil-outline" variant="text" size="small" title="Editar" @click="openDialog(item)" />
            <v-btn icon="mdi-delete-outline" variant="text" size="small" color="error" title="Eliminar" @click="remove(item)" />
          </div>
        </template>
      </v-data-table>
    </v-card>

    <v-dialog v-model="dialog" max-width="420">
      <v-card>
        <v-card-title class="pt-5 px-6">{{ form.id ? 'Editar marca' : 'Nueva marca' }}</v-card-title>
        <v-card-text class="px-6">
          <v-text-field v-model="form.name" label="Nombre *" :error-messages="errors.name || errors.slug" autofocus @keyup.enter="save" />
          <v-switch v-model="form.is_active" label="Visible en la tienda" color="success" />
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

const ui = useUiStore();
const items = ref([]);
const loading = ref(true);
const search = ref('');
const dialog = ref(false);
const saving = ref(false);
const errors = ref({});
const form = ref({});

const headers = [
  { title: 'Marca', key: 'name' },
  { title: 'Productos', key: 'products_count', align: 'center' },
  { title: 'Estado', key: 'is_active' },
  { title: '', key: 'actions', sortable: false, align: 'end' },
];

async function load() {
  try {
    items.value = (await api.get('/admin/brands')).data;
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    loading.value = false;
  }
}

function openDialog(b = null) {
  errors.value = {};
  form.value = b ? { id: b.id, name: b.name, is_active: b.is_active } : { name: '', is_active: true };
  dialog.value = true;
}

async function save() {
  saving.value = true;
  errors.value = {};
  try {
    if (form.value.id) await api.put(`/admin/brands/${form.value.id}`, form.value);
    else await api.post('/admin/brands', form.value);
    toast('Marca guardada');
    dialog.value = false;
    load();
  } catch (e) {
    errors.value = fieldErrors(e);
  } finally {
    saving.value = false;
  }
}

async function remove(b) {
  const text = b.products_count ? `Sus ${b.products_count} productos se quedarán sin marca.` : 'Esta acción no se puede deshacer.';
  if (!(await ui.ask(`¿Eliminar la marca «${b.name}»?`, text, 'error', 'Eliminar'))) return;
  try {
    await api.delete(`/admin/brands/${b.id}`);
    toast('Marca eliminada');
    load();
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

onMounted(load);
</script>
