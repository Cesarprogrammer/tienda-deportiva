<template>
  <div>
    <!-- Encabezado -->
    <section class="cat-head" :style="category ? { '--c': category.color } : {}">
      <div class="store-container py-8">
        <v-breadcrumbs :items="crumbs" class="pa-0 mb-2 text-body-2" density="compact" />
        <div class="d-flex align-center gap-3">
          <v-avatar v-if="category" :color="category.color" size="52" rounded="lg"><v-icon :icon="category.icon" color="white" size="30" /></v-avatar>
          <div>
            <h1 class="display" style="font-size: clamp(2rem, 5vw, 3rem)">{{ heading }}</h1>
            <div class="text-body-2 text-medium-emphasis mt-1">{{ category?.description || (f.q ? 'Resultados de tu búsqueda' : 'Todo lo que necesitas para entrenar y competir') }}</div>
          </div>
        </div>
      </div>
    </section>

    <div class="store-container mt-6">
      <v-row>
        <!-- Filtros escritorio -->
        <v-col cols="12" md="3" class="d-none d-md-block">
          <div class="sticky">
            <div class="d-flex align-center mb-1">
              <div class="font-weight-bold">Filtros</div>
              <v-spacer />
              <v-btn v-if="activeChips.length" size="small" variant="text" color="primary" @click="clearAll">Limpiar</v-btn>
            </div>
            <CatalogFilters :f="f" :facets="facets" :show-categories="!category" @change="apply" />
          </div>
        </v-col>

        <v-col cols="12" md="9">
          <!-- Barra superior -->
          <div class="d-flex align-center flex-wrap gap-2 mb-3">
            <v-btn class="d-md-none" variant="outlined" prepend-icon="mdi-tune-variant" @click="filtersOpen = true">
              Filtros<v-badge v-if="activeChips.length" :content="activeChips.length" color="primary" inline />
            </v-btn>
            <div class="text-body-2 text-medium-emphasis">
              <template v-if="!loading || page.total">{{ page.total }} {{ page.total === 1 ? 'producto' : 'productos' }}</template>
            </div>
            <v-spacer />
            <v-select :model-value="f.sort || 'relevance'" :items="sorts" density="compact" hide-details style="max-width: 230px" prepend-inner-icon="mdi-sort"
              @update:model-value="apply({ sort: $event === 'relevance' ? null : $event })" />
          </div>

          <!-- Filtros activos -->
          <div v-if="activeChips.length" class="d-flex flex-wrap gap-2 mb-4">
            <v-chip v-for="c in activeChips" :key="c.key + c.value" closable variant="tonal" color="primary" @click:close="removeChip(c)">{{ c.label }}</v-chip>
            <v-btn size="small" variant="text" @click="clearAll">Limpiar todo</v-btn>
          </div>

          <!-- Resultados -->
          <div v-if="loading && !page.data.length" class="grid">
            <v-skeleton-loader v-for="i in 9" :key="i" type="image, list-item-two-line" />
          </div>
          <div v-else-if="page.data.length" class="grid" :class="{ 'is-loading': loading }">
            <ProductCard v-for="p in page.data" :key="p.id" :product="p" />
          </div>
          <div v-else class="text-center py-16">
            <v-avatar size="96" color="primary" variant="tonal" class="mb-4"><v-icon icon="mdi-magnify-close" size="48" /></v-avatar>
            <div class="text-h6 font-weight-bold">No encontramos productos</div>
            <div class="text-body-2 text-medium-emphasis mb-6">Prueba con otros filtros o con otra búsqueda.</div>
            <v-btn color="primary" variant="flat" @click="clearAll">Quitar filtros</v-btn>
          </div>

          <div v-if="page.last_page > 1" class="d-flex justify-center mt-10">
            <v-pagination :model-value="page.current_page" :length="page.last_page" :total-visible="6" rounded="circle" active-color="primary"
              @update:model-value="goPage" />
          </div>
        </v-col>
      </v-row>
    </div>

    <!-- Filtros móvil -->
    <v-navigation-drawer v-model="filtersOpen" location="left" temporary width="320">
      <div class="d-flex align-center px-4 py-3">
        <div class="font-display text-h6">Filtros</div>
        <v-spacer />
        <v-btn icon="mdi-close" variant="text" @click="filtersOpen = false" />
      </div>
      <v-divider />
      <div class="px-4 pb-4"><CatalogFilters :f="f" :facets="facets" :show-categories="!category" @change="apply" /></div>
      <template #append>
        <div class="pa-4 d-flex gap-2">
          <v-btn variant="outlined" class="flex-grow-1" @click="clearAll">Limpiar</v-btn>
          <v-btn color="primary" variant="flat" class="flex-grow-1" @click="filtersOpen = false">Ver {{ page.total }}</v-btn>
        </div>
      </template>
    </v-navigation-drawer>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api';
import { useShopStore } from '@/stores/shop';
import ProductCard from '@/components/store/ProductCard.vue';
import CatalogFilters from '@/components/store/CatalogFilters.vue';
import { GENDERS, money } from '@/utils/format';

const route = useRoute();
const router = useRouter();
const shop = useShopStore();

const page = ref({ data: [], total: 0, current_page: 1, last_page: 1 });
const facets = ref({});
const loading = ref(true);
const filtersOpen = ref(false);

const f = computed(() => route.query);
const category = computed(() => (route.params.slug ? shop.categoryBySlug(route.params.slug) : null));
const heading = computed(() => {
  if (category.value) return category.value.name;
  if (f.value.q) return `«${f.value.q}»`;
  if (f.value.sale) return 'Ofertas';
  return 'Tienda';
});
const crumbs = computed(() => [
  { title: 'Inicio', to: '/' },
  { title: 'Tienda', to: { name: 'catalog' }, disabled: !category.value && !f.value.q },
  ...(category.value ? [{ title: category.value.name, disabled: true }] : []),
]);

const sorts = [
  { title: 'Recomendados', value: 'relevance' },
  { title: 'Más vendidos', value: 'popular' },
  { title: 'Lo más nuevo', value: 'newest' },
  { title: 'Precio: menor a mayor', value: 'price_asc' },
  { title: 'Precio: mayor a menor', value: 'price_desc' },
];

const activeChips = computed(() => {
  const q = f.value;
  const chips = [];
  const split = (k) => (q[k] ? String(q[k]).split(',') : []);
  if (q.q) chips.push({ key: 'q', label: `Búsqueda: ${q.q}` });
  if (q.sale) chips.push({ key: 'sale', label: 'Solo ofertas' });
  split('gender').forEach((v) => chips.push({ key: 'gender', value: v, label: GENDERS[v] || v }));
  split('sport').forEach((v) => chips.push({ key: 'sport', value: v, label: v }));
  split('brands').forEach((v) => chips.push({ key: 'brands', value: v, label: shop.brands.find((b) => b.slug === v)?.name || v }));
  if (q.size) chips.push({ key: 'size', label: `Talla ${q.size}` });
  if (q.min || q.max) chips.push({ key: 'price', label: `${money(q.min || 0, true)} – ${q.max ? money(q.max, true) : 'más'}` });
  return chips;
});

function apply(changes) {
  const query = { ...route.query, ...changes };
  delete query.page;
  Object.keys(query).forEach((k) => (query[k] === null || query[k] === '' || query[k] === undefined) && delete query[k]);
  router.replace({ query });
}
function removeChip(c) {
  if (c.key === 'price') return apply({ min: null, max: null });
  if (c.value) {
    const rest = String(route.query[c.key]).split(',').filter((v) => v !== c.value);
    return apply({ [c.key]: rest.length ? rest.join(',') : null });
  }
  apply({ [c.key]: null });
}
function clearAll() {
  router.replace({ query: {} });
}
function goPage(p) {
  router.push({ query: { ...route.query, page: p } });
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

let seq = 0;
async function load() {
  const my = ++seq;
  loading.value = true;
  try {
    const params = { ...route.query, category: route.params.slug || undefined, per_page: 12 };
    const { data } = await api.get('/store/products', { params });
    if (my !== seq) return; // llegó una respuesta vieja
    facets.value = data.facets;
    page.value = data;
  } finally {
    if (my === seq) loading.value = false;
  }
  if (category.value) document.title = `${category.value.name} · ${shop.storeName}`;
}
watch(() => [route.query, route.params.slug], load, { immediate: true, deep: true });
watch(category, (c) => { if (c) document.title = `${c.name} · ${shop.storeName}`; });
</script>

<style scoped>
.cat-head { background: linear-gradient(90deg, color-mix(in srgb, var(--c, #FF5A1F) 14%, transparent), transparent 70%); border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity)); }
.sticky { position: sticky; top: 90px; max-height: calc(100vh - 110px); overflow-y: auto; padding-right: 8px; }
.grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px 16px; transition: opacity .2s; }
.grid.is-loading { opacity: .5; }
@media (min-width: 960px) { .grid { grid-template-columns: repeat(3, 1fr); gap: 28px 20px; } }
</style>
