<template>
  <section class="store-container">
    <div class="d-flex align-end mb-5 gap-2">
      <div>
        <h2 class="section-title">{{ title }}</h2>
        <div v-if="subtitle" class="text-body-2 text-medium-emphasis mt-1">{{ subtitle }}</div>
      </div>
      <v-spacer />
      <v-btn v-if="to" variant="text" append-icon="mdi-arrow-right" :to="to">Ver más</v-btn>
    </div>
    <div class="prow no-scrollbar">
      <template v-if="loading">
        <div v-for="i in 4" :key="i" class="prow-item"><v-skeleton-loader type="image, list-item-two-line" /></div>
      </template>
      <div v-for="p in items" v-else :key="p.id" class="prow-item"><ProductCard :product="p" /></div>
    </div>
  </section>
</template>

<script setup>
import ProductCard from './ProductCard.vue';

defineProps({
  title: String,
  subtitle: String,
  items: { type: Array, default: () => [] },
  loading: Boolean,
  to: [String, Object],
});
</script>

<style scoped>
/* Carrusel deslizable en móvil, rejilla de 4 en escritorio */
.prow { display: grid; grid-auto-flow: column; grid-auto-columns: 72%; gap: 16px; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: 4px; }
.prow-item { scroll-snap-align: start; }
@media (min-width: 600px) { .prow { grid-auto-columns: 42%; } }
@media (min-width: 960px) { .prow { grid-auto-flow: row; grid-template-columns: repeat(4, 1fr); overflow: visible; } .prow-item:nth-child(n + 9) { display: none; } }
</style>
