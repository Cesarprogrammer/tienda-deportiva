<template>
  <div class="store-container pt-8">
    <div class="d-flex align-center mb-6">
      <h1 class="display" style="font-size: 2.6rem">Favoritos</h1>
      <v-chip v-if="favs.count" class="ml-3" color="primary" variant="flat">{{ favs.count }}</v-chip>
    </div>

    <div v-if="loading" class="grid">
      <v-skeleton-loader v-for="i in Math.min(favs.count, 8)" :key="i" type="image, list-item-two-line" />
    </div>
    <div v-else-if="!products.length" class="text-center py-16">
      <v-avatar size="110" color="primary" variant="tonal" class="mb-4"><v-icon icon="mdi-heart-outline" size="56" /></v-avatar>
      <div class="text-h6 font-weight-bold">Aún no tienes favoritos</div>
      <div class="text-body-2 text-medium-emphasis mb-6">Toca el corazón de cualquier producto para guardarlo aquí.</div>
      <v-btn color="primary" variant="flat" :to="{ name: 'catalog' }">Explorar la tienda</v-btn>
    </div>
    <div v-else class="grid">
      <ProductCard v-for="p in visible" :key="p.id" :product="p" />
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/api';
import { useFavoritesStore } from '@/stores/favorites';
import ProductCard from '@/components/store/ProductCard.vue';

const favs = useFavoritesStore();
const products = ref([]);
const loading = ref(true);

// Al quitar un favorito desaparece de la lista sin recargar
const visible = computed(() => products.value.filter((p) => favs.has(p.slug)));

onMounted(async () => {
  if (!favs.count) { loading.value = false; return; }
  try {
    const { data } = await api.get('/store/products', { params: { slugs: favs.slugs.join(','), per_page: 48 } });
    const order = Object.fromEntries(favs.slugs.map((s, i) => [s, i]));
    products.value = data.data.sort((a, b) => order[a.slug] - order[b.slug]);
  } finally { loading.value = false; }
});
</script>

<style scoped>
.grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px 16px; }
@media (min-width: 960px) { .grid { grid-template-columns: repeat(4, 1fr); gap: 28px 20px; } }
</style>
