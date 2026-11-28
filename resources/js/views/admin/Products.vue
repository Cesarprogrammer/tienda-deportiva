<template>
  <div>
    <div class="page-header">
      <h1>Productos</h1>
      <v-btn color="primary" prepend-icon="mdi-plus" size="large" to="/admin/productos/nuevo">Nuevo producto</v-btn>
    </div>

    <v-card>
      <div class="d-flex flex-wrap gap-3 pa-4 pb-0">
        <v-text-field v-model="filters.q" prepend-inner-icon="mdi-magnify" label="Buscar por nombre o SKU" clearable hide-details
          style="min-width: 220px; flex: 2" @update:model-value="debouncedReload" />
        <v-select v-model="filters.category_id" :items="categories" item-title="name" item-value="id" label="Categoría" clearable hide-details
          style="min-width: 160px; flex: 1" @update:model-value="reload" />
        <v-select v-model="filters.brand_id" :items="brands" item-title="name" item-value="id" label="Marca" clearable hide-details
          style="min-width: 140px; flex: 1" @update:model-value="reload" />
        <v-select v-model="filters.status" :items="statusOptions" label="Mostrar" clearable hide-details
          style="min-width: 170px; flex: 1" @update:model-value="reload" />
      </div>

      <v-data-table-server
        v-model:items-per-page="perPage" v-model:page="page" v-model:sort-by="sortBy"
        :headers="headers" :items="items" :items-length="total" :loading="loading"
        :items-per-page-options="[10, 15, 25, 50]" class="mt-2" @update:options="load">
        <template #item.name="{ item }">
          <div class="d-flex align-center py-2 clickable" style="min-width: 260px" @click="edit(item)">
            <div style="width: 52px; flex: none" class="mr-3">
              <ProductImage :product="item" :icon-size="24" :show-brand="false" rounded="8px" />
            </div>
            <div class="min-w-0">
              <div class="font-weight-medium text-truncate">{{ item.name }}</div>
              <div class="text-caption text-medium-emphasis">
                {{ item.brand?.name || 'Sin marca' }} · <span :style="{ color: item.category?.color }">{{ item.category?.name }}</span>
                <span v-if="item.sku"> · {{ item.sku }}</span>
              </div>
            </div>
          </div>
        </template>
        <template #item.price="{ item }">
          <div class="money font-weight-bold">{{ money(item.price) }}</div>
          <div v-if="item.compare_price" class="text-caption text-medium-emphasis text-decoration-line-through money">{{ money(item.compare_price) }}</div>
        </template>
        <template #item.stock="{ item }">
          <v-chip :color="stockColor(item)" variant="tonal" class="font-weight-bold">
            {{ Number(item.stock || 0) === 0 ? 'Agotado' : `${Number(item.stock)} pzas` }}
          </v-chip>
          <div class="text-caption text-medium-emphasis mt-1">{{ item.variants_count }} variante{{ item.variants_count === 1 ? '' : 's' }}</div>
        </template>
        <template #item.sold_count="{ item }">{{ item.sold_count }}</template>
        <template #item.is_featured="{ item }">
          <v-btn :icon="item.is_featured ? 'mdi-star' : 'mdi-star-outline'" :color="item.is_featured ? 'warning' : undefined" variant="text" size="small"
            :title="item.is_featured ? 'Quitar de destacados' : 'Destacar en la portada'" @click="toggle(item, 'is_featured')" />
        </template>
        <template #item.is_active="{ item }">
          <v-switch :model-value="item.is_active" density="compact" hide-details :title="item.is_active ? 'Visible en la tienda' : 'Oculto'"
            @update:model-value="toggle(item, 'is_active')" />
        </template>
        <template #item.actions="{ item }">
          <div class="d-flex justify-end">
            <v-btn icon="mdi-open-in-new" variant="text" size="small" :href="`/producto/${item.slug}`" target="_blank" title="Ver en la tienda" :disabled="!item.is_active" />
            <v-btn icon="mdi-pencil-outline" variant="text" size="small" title="Editar" @click="edit(item)" />
            <v-btn icon="mdi-delete-outline" variant="text" size="small" color="error" title="Eliminar" @click="remove(item)" />
          </div>
        </template>
        <template #no-data>
          <div class="pa-8 text-medium-emphasis">No hay productos con esos filtros.</div>
        </template>
      </v-data-table-server>
    </v-card>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { errorMessage, toast } from '@/api';
import { useUiStore } from '@/stores/ui';
import { money } from '@/utils/format';
import ProductImage from '@/components/ProductImage.vue';

const route = useRoute();
const router = useRouter();
const ui = useUiStore();

const filters = reactive({ q: '', category_id: null, brand_id: null, status: route.query.status || null });
const items = ref([]);
const total = ref(0);
const loading = ref(false);
const page = ref(1);
const perPage = ref(15);
const sortBy = ref([]);
const categories = ref([]);
const brands = ref([]);

const statusOptions = [
  { title: 'Activos', value: 'active' },
  { title: 'Ocultos', value: 'inactive' },
  { title: 'Destacados', value: 'featured' },
  { title: 'Poco inventario (1–3)', value: 'low' },
  { title: 'Agotados', value: 'out' },
];

const headers = [
  { title: 'Producto', key: 'name' },
  { title: 'Precio', key: 'price', align: 'end' },
  { title: 'Inventario', key: 'stock' },
  { title: 'Vendidos', key: 'sold_count', align: 'center' },
  { title: 'Destacado', key: 'is_featured', sortable: false, align: 'center' },
  { title: 'Activo', key: 'is_active', sortable: false },
  { title: '', key: 'actions', sortable: false, align: 'end' },
];

async function load() {
  loading.value = true;
  try {
    const s = sortBy.value[0];
    const { data } = await api.get('/admin/products', {
      params: {
        page: page.value, per_page: perPage.value,
        q: filters.q || undefined, category_id: filters.category_id || undefined, brand_id: filters.brand_id || undefined, status: filters.status || undefined,
        sort: s?.key, desc: s ? (s.order === 'desc' ? 1 : 0) : undefined,
      },
    });
    items.value = data.data;
    total.value = data.total;
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    loading.value = false;
  }
}

function reload() {
  if (page.value !== 1) page.value = 1;
  else load();
}
let timer;
function debouncedReload() {
  clearTimeout(timer);
  timer = setTimeout(reload, 350);
}

function stockColor(item) {
  const s = Number(item.stock || 0);
  return s === 0 ? 'error' : s <= 5 ? 'warning' : 'success';
}

function edit(item) {
  router.push(`/admin/productos/${item.id}`);
}

async function toggle(item, field) {
  try {
    const { data } = await api.patch(`/admin/products/${item.id}/toggle`, { field });
    item[field] = data[field];
    toast(field === 'is_active' ? (data.is_active ? 'Producto visible en la tienda' : 'Producto oculto') : (data.is_featured ? 'Destacado en la portada' : 'Ya no está destacado'));
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

async function remove(item) {
  if (!(await ui.ask(`¿Eliminar «${item.name}»?`, 'Dejará de aparecer en la tienda y en el panel. Los pedidos anteriores lo conservan.', 'error', 'Eliminar'))) return;
  try {
    await api.delete(`/admin/products/${item.id}`);
    toast('Producto eliminado');
    load();
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

onMounted(async () => {
  const [c, b] = await Promise.all([api.get('/admin/categories'), api.get('/admin/brands')]);
  categories.value = c.data;
  brands.value = b.data;
});
</script>
