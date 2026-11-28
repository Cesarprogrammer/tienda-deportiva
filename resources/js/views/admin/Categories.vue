<template>
  <div>
    <div class="page-header">
      <h1>Categorías</h1>
      <v-btn color="primary" prepend-icon="mdi-plus" size="large" @click="openDialog()">Nueva categoría</v-btn>
    </div>

    <div v-if="loading" class="d-flex justify-center pa-16"><v-progress-circular indeterminate color="primary" /></div>

    <v-row v-else dense>
      <v-col v-for="c in items" :key="c.id" cols="12" sm="6" md="4" xl="3">
        <v-card class="hover-lift h-100 d-flex flex-column" :class="{ 'opacity-60': !c.is_active }">
          <div class="cat-cover" :style="{ background: `linear-gradient(135deg, ${c.color}, ${c.color}AA)` }">
            <v-icon :icon="c.icon" size="56" color="white" class="cat-icon" />
            <v-chip v-if="!c.is_active" size="small" color="black" variant="flat" class="ma-3 position-absolute" style="top: 0; right: 0">Oculta</v-chip>
          </div>
          <div class="pa-4 flex-grow-1">
            <div class="d-flex align-center">
              <div class="text-h6 font-weight-bold mr-auto">{{ c.name }}</div>
              <v-chip variant="tonal">{{ c.products_count }} productos</v-chip>
            </div>
            <div class="text-body-2 text-medium-emphasis mt-1">{{ c.description || 'Sin descripción' }}</div>
          </div>
          <v-divider />
          <div class="d-flex align-center px-2 py-1">
            <span class="text-caption text-medium-emphasis ml-2">Orden {{ c.sort_order }}</span>
            <v-spacer />
            <v-btn icon="mdi-open-in-new" variant="text" size="small" :href="`/categoria/${c.slug}`" target="_blank" title="Ver en la tienda" />
            <v-btn icon="mdi-pencil-outline" variant="text" size="small" title="Editar" @click="openDialog(c)" />
            <v-btn icon="mdi-delete-outline" variant="text" size="small" color="error" title="Eliminar" @click="remove(c)" />
          </div>
        </v-card>
      </v-col>
    </v-row>

    <v-dialog v-model="dialog" max-width="560" scrollable>
      <v-card>
        <v-card-title class="pt-5 px-6">{{ form.id ? 'Editar categoría' : 'Nueva categoría' }}</v-card-title>
        <v-card-text class="px-6">
          <div class="d-flex align-center mb-5 pa-4 rounded-lg" :style="{ background: `linear-gradient(135deg, ${form.color}, ${form.color}AA)` }">
            <v-icon :icon="form.icon" size="40" color="white" class="mr-3" />
            <span class="text-h6 text-white font-weight-bold">{{ form.name || 'Nombre' }}</span>
          </div>
          <v-text-field v-model="form.name" label="Nombre *" :error-messages="errors.name || errors.slug" autofocus />
          <v-text-field v-model="form.description" label="Descripción corta" :error-messages="errors.description" counter="255" />

          <div class="stat-label mb-2">Ícono</div>
          <div class="icon-grid mb-4">
            <v-btn v-for="i in icons" :key="i" :icon="i" :variant="form.icon === i ? 'flat' : 'text'" :color="form.icon === i ? 'primary' : undefined"
              size="small" rounded="lg" @click="form.icon = i" />
          </div>

          <div class="stat-label mb-2">Color</div>
          <div class="d-flex flex-wrap gap-2 mb-4 align-center">
            <button v-for="c in colors" :key="c" type="button" class="swatch" :class="{ active: form.color === c }" :style="{ background: c }" :title="c" @click="form.color = c" />
            <input v-model="form.color" type="color" class="swatch-input" title="Otro color">
          </div>

          <v-row dense>
            <v-col cols="6"><v-text-field v-model.number="form.sort_order" type="number" min="0" label="Orden en el menú" /></v-col>
            <v-col cols="6" class="d-flex align-center"><v-switch v-model="form.is_active" label="Visible en la tienda" color="success" /></v-col>
          </v-row>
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
import { useShopStore } from '@/stores/shop';

const ui = useUiStore();
const shop = useShopStore();

const items = ref([]);
const loading = ref(true);
const dialog = ref(false);
const saving = ref(false);
const errors = ref({});
const form = ref({});

const icons = [
  'mdi-shoe-sneaker', 'mdi-shoe-cleat', 'mdi-tshirt-crew', 'mdi-hanger', 'mdi-soccer', 'mdi-basketball', 'mdi-volleyball', 'mdi-football',
  'mdi-baseball', 'mdi-tennis', 'mdi-badminton', 'mdi-table-tennis', 'mdi-golf', 'mdi-hockey-sticks', 'mdi-dumbbell', 'mdi-weight-lifter',
  'mdi-yoga', 'mdi-run', 'mdi-bike', 'mdi-swim', 'mdi-hiking', 'mdi-ski', 'mdi-skateboard', 'mdi-boxing-glove',
  'mdi-bag-personal', 'mdi-bottle-tonic-outline', 'mdi-watch', 'mdi-sunglasses', 'mdi-hat-fedora', 'mdi-medal', 'mdi-trophy', 'mdi-tag',
];
const colors = ['#FF5A1F', '#DC2626', '#DB2777', '#9333EA', '#4F46E5', '#2563EB', '#0EA5E9', '#0891B2', '#16A34A', '#65A30D', '#CA8A04', '#111827'];

async function load() {
  try {
    items.value = (await api.get('/admin/categories')).data;
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    loading.value = false;
  }
}

function openDialog(c = null) {
  errors.value = {};
  form.value = c ? { ...c } : { name: '', description: '', icon: 'mdi-tag', color: '#FF5A1F', sort_order: items.value.length, is_active: true };
  dialog.value = true;
}

async function save() {
  saving.value = true;
  errors.value = {};
  try {
    const body = { ...form.value, slug: undefined };
    if (form.value.id) await api.put(`/admin/categories/${form.value.id}`, body);
    else await api.post('/admin/categories', body);
    toast('Categoría guardada');
    dialog.value = false;
    load();
    shop.load(true).catch(() => {});
  } catch (e) {
    errors.value = fieldErrors(e);
    toast(errorMessage(e), 'error');
  } finally {
    saving.value = false;
  }
}

async function remove(c) {
  if (!(await ui.ask(`¿Eliminar la categoría «${c.name}»?`, 'Solo se puede eliminar si no tiene productos.', 'error', 'Eliminar'))) return;
  try {
    await api.delete(`/admin/categories/${c.id}`);
    toast('Categoría eliminada');
    load();
    shop.load(true).catch(() => {});
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

onMounted(load);
</script>

<style scoped>
.cat-cover { position: relative; height: 110px; display: flex; align-items: center; justify-content: center; border-radius: 8px 8px 0 0; }
.cat-icon { filter: drop-shadow(0 6px 14px rgba(0, 0, 0, .25)); transform: rotate(-8deg); }
.opacity-60 { opacity: .6; }
.icon-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(40px, 1fr)); gap: 4px; }
.swatch { width: 32px; height: 32px; border-radius: 50%; border: 3px solid transparent; outline: 1px solid rgba(128, 128, 128, .3); cursor: pointer; }
.swatch.active { border-color: rgb(var(--v-theme-surface)); outline: 2px solid rgb(var(--v-theme-on-surface)); }
.swatch-input { width: 36px; height: 36px; border: none; background: none; cursor: pointer; padding: 0; }
</style>
