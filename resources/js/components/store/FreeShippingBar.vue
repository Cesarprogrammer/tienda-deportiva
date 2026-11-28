<template>
  <div v-if="shop.freeShippingFrom">
    <div class="text-body-2 mb-2 d-flex align-center gap-2">
      <v-icon :icon="cart.missingForFree ? 'mdi-truck-outline' : 'mdi-truck-check'" :color="cart.missingForFree ? undefined : 'success'" size="20" />
      <span v-if="cart.missingForFree">Te faltan <strong class="money">{{ money(cart.missingForFree) }}</strong> para el <strong>envío gratis</strong></span>
      <span v-else class="text-success font-weight-medium">¡Tu envío es gratis!</span>
    </div>
    <v-progress-linear :model-value="cart.freeProgress" :color="cart.missingForFree ? 'primary' : 'success'" height="6" rounded />
  </div>
</template>

<script setup>
import { useCartStore } from '@/stores/cart';
import { useShopStore } from '@/stores/shop';
import { money } from '@/utils/format';

const cart = useCartStore();
const shop = useShopStore();
</script>
