<template>
  <div class="d-flex gap-3 py-3">
    <router-link :to="{ name: 'product', params: { slug: item.slug } }" style="width: 84px; flex: 0 0 84px" @click="$emit('navigate')">
      <ProductImage :image="item.image" :color="item.color" :icon-name="item.icon" :name="item.name" :icon-size="34" rounded="10px" />
    </router-link>
    <div class="flex-grow-1 min-w-0">
      <div class="d-flex align-start gap-2">
        <div class="min-w-0 flex-grow-1">
          <router-link :to="{ name: 'product', params: { slug: item.slug } }" class="text-body-2 font-weight-medium text-high-emphasis text-decoration-none line-clamp-2"
            @click="$emit('navigate')">{{ item.name }}</router-link>
          <div class="text-caption text-medium-emphasis">{{ item.label }}</div>
        </div>
        <v-btn icon="mdi-close" size="x-small" variant="text" title="Quitar" @click="cart.remove(item.variant_id)" />
      </div>
      <div class="d-flex align-center justify-space-between mt-2">
        <div class="qty">
          <v-btn icon="mdi-minus" size="x-small" variant="text" :disabled="item.qty <= 1" @click="cart.setQty(item.variant_id, item.qty - 1)" />
          <span class="text-body-2 font-weight-bold" style="min-width: 22px; text-align: center">{{ item.qty }}</span>
          <v-btn icon="mdi-plus" size="x-small" variant="text" :disabled="item.qty >= item.stock" @click="cart.setQty(item.variant_id, item.qty + 1)" />
        </div>
        <div class="text-right">
          <div class="font-weight-bold money">{{ money(item.price * item.qty) }}</div>
          <div v-if="item.compare_price" class="text-caption text-medium-emphasis text-decoration-line-through money">{{ money(item.compare_price * item.qty) }}</div>
        </div>
      </div>
      <div v-if="item.qty >= item.stock" class="text-caption text-warning mt-1">Máximo disponible</div>
    </div>
  </div>
</template>

<script setup>
import ProductImage from '@/components/ProductImage.vue';
import { useCartStore } from '@/stores/cart';
import { money } from '@/utils/format';

defineProps({ item: { type: Object, required: true } });
defineEmits(['navigate']);
const cart = useCartStore();
</script>

<style scoped>
.qty { display: inline-flex; align-items: center; border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity)); border-radius: 999px; padding: 0 2px; }
</style>
