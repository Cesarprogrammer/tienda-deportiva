<template>
  <div class="filters">
    <!-- Categorías (solo en la tienda general) -->
    <div v-if="showCategories" class="fgroup">
      <div class="ftitle">Categoría</div>
      <router-link v-for="c in shop.categories" :key="c.id" :to="{ name: 'category', params: { slug: c.slug }, query: keepQuery }" class="fcat">
        <v-icon :icon="c.icon" size="18" :color="c.color" class="mr-2" />{{ c.name }}
        <span class="ml-auto text-caption text-medium-emphasis">{{ c.products_count }}</span>
      </router-link>
    </div>

    <div class="fgroup">
      <v-switch :model-value="!!f.sale" label="Solo ofertas" color="primary" density="compact" hide-details @update:model-value="set('sale', $event ? 1 : null)" />
    </div>

    <div v-if="facets.genders?.length > 1" class="fgroup">
      <div class="ftitle">Para</div>
      <v-chip-group :model-value="list('gender')" multiple column selected-class="text-primary" @update:model-value="setList('gender', $event)">
        <v-chip v-for="g in facets.genders" :key="g" :value="g" filter variant="outlined">{{ GENDERS[g] || g }}</v-chip>
      </v-chip-group>
    </div>

    <div v-if="facets.sports?.length" class="fgroup">
      <div class="ftitle">Deporte</div>
      <v-checkbox v-for="s in facets.sports" :key="s" :model-value="list('sport').includes(s)" :label="s" density="compact" hide-details
        @update:model-value="toggleIn('sport', s, $event)" />
    </div>

    <div v-if="facets.brands?.length" class="fgroup">
      <div class="ftitle">Marca</div>
      <v-checkbox v-for="b in facets.brands" :key="b.id" :model-value="list('brands').includes(b.slug)" :label="b.name" density="compact" hide-details
        @update:model-value="toggleIn('brands', b.slug, $event)" />
    </div>

    <div v-if="facets.sizes?.length" class="fgroup">
      <div class="ftitle">Talla disponible</div>
      <div class="sizes">
        <button v-for="s in facets.sizes" :key="s" type="button" class="size" :class="{ on: f.size === s }" @click="set('size', f.size === s ? null : s)">{{ s }}</button>
      </div>
    </div>

    <div v-if="priceMax > priceMin" class="fgroup">
      <div class="ftitle">Precio</div>
      <v-range-slider v-model="price" :min="priceMin" :max="priceMax" :step="50" color="primary" hide-details strict class="mx-1"
        @end="applyPrice" />
      <div class="d-flex justify-space-between text-body-2 money">
        <span>{{ money(price[0], true) }}</span><span>{{ money(price[1], true) }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useShopStore } from '@/stores/shop';
import { GENDERS, money } from '@/utils/format';

const props = defineProps({
  f: { type: Object, required: true },           // filtros actuales (query)
  facets: { type: Object, default: () => ({}) },
  showCategories: Boolean,
});
const emit = defineEmits(['change']);
const shop = useShopStore();

const keepQuery = computed(() => (props.f.q ? { q: props.f.q } : {}));
const priceMin = computed(() => Math.floor((props.facets.price?.min || 0) / 50) * 50);
const priceMax = computed(() => Math.ceil((props.facets.price?.max || 0) / 50) * 50);
const price = ref([0, 0]);
watch([priceMin, priceMax, () => props.f.min, () => props.f.max], () => {
  price.value = [Number(props.f.min ?? priceMin.value), Number(props.f.max ?? priceMax.value)];
}, { immediate: true });

const list = (key) => (props.f[key] ? String(props.f[key]).split(',') : []);
const set = (key, value) => emit('change', { [key]: value ?? null });
const setList = (key, arr) => set(key, arr.length ? arr.join(',') : null);
const toggleIn = (key, value, on) => {
  const cur = list(key).filter((v) => v !== value);
  setList(key, on ? [...cur, value] : cur);
};
function applyPrice() {
  emit('change', {
    min: price.value[0] > priceMin.value ? price.value[0] : null,
    max: price.value[1] < priceMax.value ? price.value[1] : null,
  });
}
</script>

<style scoped>
.fgroup { padding: 14px 0; border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity)); }
.fgroup:last-child { border-bottom: 0; }
.ftitle { font-weight: 700; font-size: .78rem; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 8px; opacity: .8; }
.fcat { display: flex; align-items: center; padding: 6px 8px; margin: 0 -8px; border-radius: 8px; text-decoration: none; color: inherit; font-size: .92rem; }
.fcat:hover { background: rgba(var(--v-theme-on-surface), .05); }
.sizes { display: grid; grid-template-columns: repeat(auto-fill, minmax(52px, 1fr)); gap: 6px; }
.size { border: 1px solid rgba(var(--v-border-color), .25); border-radius: 8px; padding: 7px 0; font-size: .85rem; font-weight: 600; color: inherit; background: transparent; cursor: pointer; }
.size:hover { border-color: rgb(var(--v-theme-on-surface)); }
.size.on { background: rgb(var(--v-theme-on-surface)); color: rgb(var(--v-theme-surface)); border-color: rgb(var(--v-theme-on-surface)); }
:deep(.v-checkbox .v-label) { font-size: .92rem; }
</style>
