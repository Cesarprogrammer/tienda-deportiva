<template>
  <!-- Foto del producto o, si no tiene, una portada con el color e ícono de su categoría -->
  <div class="pimg" :style="{ aspectRatio: ratio, borderRadius: rounded }">
    <v-img v-if="src" :src="src" cover class="w-100 h-100" :alt="product?.name || name">
      <template #placeholder><div class="pimg-fallback w-100 h-100" :style="fallbackStyle" /></template>
    </v-img>
    <div v-else class="pimg-fallback" :style="fallbackStyle">
      <v-icon :icon="icon" :size="iconSize" color="white" class="pimg-icon" />
      <div v-if="showBrand && brand" class="pimg-brand">{{ brand }}</div>
    </div>
    <slot />
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  product: { type: Object, default: null },
  // Alternativas cuando no se pasa un producto completo (carrito, pedidos)
  image: { type: String, default: null },
  color: { type: String, default: null },
  iconName: { type: String, default: null },
  name: { type: String, default: '' },
  ratio: { type: [String, Number], default: '1' },
  rounded: { type: String, default: '12px' },
  iconSize: { type: [String, Number], default: 64 },
  showBrand: { type: Boolean, default: true },
  index: { type: Number, default: 0 },
});

const src = computed(() => props.image || props.product?.images?.[props.index]?.url || null);
const icon = computed(() => props.iconName || props.product?.category?.icon || 'mdi-tag');
const brand = computed(() => props.product?.brand?.name || '');
const base = computed(() => props.color || props.product?.category?.color || '#FF5A1F');

// Variación de tono por producto para que no todas las portadas se vean iguales
const angle = computed(() => 120 + (((props.product?.id || props.name.length) * 37) % 90));
const fallbackStyle = computed(() => ({
  background: `radial-gradient(circle at 75% 20%, ${base.value}55 0, transparent 45%), linear-gradient(${angle.value}deg, ${base.value} 0%, ${shade(base.value, -45)} 100%)`,
}));

function shade(hex, pct) {
  const n = parseInt(hex.replace('#', ''), 16);
  const f = (c) => Math.max(0, Math.min(255, Math.round(c + (c * pct) / 100)));
  return `rgb(${f(n >> 16)}, ${f((n >> 8) & 255)}, ${f(n & 255)})`;
}
</script>

<style scoped>
.pimg { position: relative; overflow: hidden; width: 100%; background: rgba(128, 128, 128, .08); }
.pimg-fallback { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
.pimg-icon { opacity: .92; filter: drop-shadow(0 8px 18px rgba(0, 0, 0, .25)); transform: rotate(-8deg); }
.pimg-brand {
  position: absolute; left: 12px; bottom: 8px; color: rgba(255, 255, 255, .85);
  font-family: 'Barlow Condensed', sans-serif; font-weight: 800; font-size: 1.1rem; text-transform: uppercase; letter-spacing: .06em;
}
</style>
