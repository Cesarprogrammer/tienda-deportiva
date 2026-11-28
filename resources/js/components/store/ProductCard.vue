<template>
  <v-card class="pcard hover-lift h-100 d-flex flex-column" :to="{ name: 'product', params: { slug: product.slug } }" :border="false" rounded="lg">
    <ProductImage :product="product" ratio="1" rounded="12px" :icon-size="72">
      <div class="pcard-badges">
        <span v-if="pct" class="badge badge-sale">-{{ pct }}%</span>
        <span v-else-if="isNew" class="badge badge-new">Nuevo</span>
        <span v-if="soldOut" class="badge badge-out">Agotado</span>
      </div>
      <v-btn class="pcard-fav" :icon="fav ? 'mdi-heart' : 'mdi-heart-outline'" :color="fav ? 'primary' : undefined"
        size="small" variant="flat" :title="fav ? 'Quitar de favoritos' : 'Agregar a favoritos'" @click.prevent.stop="toggleFav" />
    </ProductImage>
    <div class="pt-3 px-1 pb-1 d-flex flex-column flex-grow-1">
      <div class="text-caption text-medium-emphasis text-uppercase font-weight-bold" style="letter-spacing: .06em">
        {{ product.brand?.name || product.category?.name }}
      </div>
      <div class="text-body-1 font-weight-medium line-clamp-2 mt-1">{{ product.name }}</div>
      <div class="text-caption text-medium-emphasis mt-1">{{ subtitle }}</div>
      <v-spacer />
      <div class="d-flex align-baseline gap-2 mt-2">
        <span class="text-h6 font-weight-bold money" :class="{ 'text-primary': pct }">{{ money(product.price, true) }}</span>
        <span v-if="pct" class="text-body-2 text-medium-emphasis text-decoration-line-through money">{{ money(product.compare_price, true) }}</span>
      </div>
    </div>
  </v-card>
</template>

<script setup>
import { computed } from 'vue';
import ProductImage from '@/components/ProductImage.vue';
import { useFavoritesStore } from '@/stores/favorites';
import { money, discountPct, GENDERS } from '@/utils/format';
import { toast } from '@/api';

const props = defineProps({ product: { type: Object, required: true } });
const favs = useFavoritesStore();

const pct = computed(() => discountPct(props.product));
const fav = computed(() => favs.has(props.product.slug));
const soldOut = computed(() => props.product.stock !== undefined && Number(props.product.stock) <= 0);
const isNew = computed(() => props.product.created_at && Date.now() - new Date(props.product.created_at) < 21 * 864e5);
const subtitle = computed(() => [props.product.sport, GENDERS[props.product.gender]].filter(Boolean).join(' · '));

function toggleFav() {
  const on = favs.toggle(props.product.slug);
  toast(on ? 'Agregado a favoritos' : 'Quitado de favoritos', on ? 'success' : undefined);
}
</script>

<style scoped>
.pcard { background: transparent !important; }
.pcard-badges { position: absolute; top: 10px; left: 10px; display: flex; gap: 6px; }
.badge { font-size: .72rem; font-weight: 700; padding: 3px 8px; border-radius: 6px; letter-spacing: .03em; text-transform: uppercase; }
.badge-sale { background: rgb(var(--v-theme-primary)); color: #fff; }
.badge-new { background: rgb(var(--v-theme-accent)); color: #111; }
.badge-out { background: rgba(0, 0, 0, .75); color: #fff; }
.pcard-fav { position: absolute !important; top: 8px; right: 8px; opacity: .95; background: rgba(255, 255, 255, .92) !important; color: #111; }
</style>
