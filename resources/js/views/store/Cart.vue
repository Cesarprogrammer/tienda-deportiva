<template>
  <div class="store-container pt-8">
    <h1 class="display mb-6" style="font-size: 2.6rem">Tu carrito</h1>

    <div v-if="!cart.items.length" class="text-center py-16">
      <v-avatar size="110" color="primary" variant="tonal" class="mb-4"><v-icon icon="mdi-cart-outline" size="56" /></v-avatar>
      <div class="text-h6 font-weight-bold">Tu carrito está vacío</div>
      <div class="text-body-2 text-medium-emphasis mb-6">¿No sabes por dónde empezar? Mira lo más vendido.</div>
      <v-btn color="primary" variant="flat" size="large" :to="{ name: 'catalog', query: { sort: 'popular' } }">Ver lo más vendido</v-btn>
    </div>

    <v-row v-else>
      <v-col cols="12" md="8">
        <v-card class="pa-2 pa-sm-4">
          <div class="px-2 pt-2 pb-4"><FreeShippingBar /></div>
          <v-divider />
          <div class="px-2">
            <template v-for="(item, i) in cart.items" :key="item.variant_id">
              <v-divider v-if="i" />
              <CartLine :item="item" />
            </template>
          </div>
        </v-card>
        <v-btn variant="text" prepend-icon="mdi-arrow-left" class="mt-4" :to="{ name: 'catalog' }">Seguir comprando</v-btn>
      </v-col>
      <v-col cols="12" md="4">
        <v-card class="pa-5 sticky">
          <div class="font-weight-bold text-h6 mb-4">Resumen</div>
          <div class="d-flex justify-space-between mb-2"><span>Productos ({{ cart.count }})</span><span class="money">{{ money(cart.subtotal) }}</span></div>
          <div v-if="cart.savings" class="d-flex justify-space-between mb-2 text-success"><span>Ahorro en ofertas</span><span class="money">-{{ money(cart.savings) }}</span></div>
          <div class="d-flex justify-space-between mb-2">
            <span>Envío</span>
            <span v-if="!cart.missingForFree" class="text-success font-weight-medium">Gratis</span>
            <span v-else class="money">{{ money(shop.shippingCost) }}</span>
          </div>
          <v-divider class="my-3" />
          <div class="d-flex justify-space-between align-baseline">
            <span class="font-weight-bold">Total estimado</span>
            <span class="text-h5 font-weight-bold money">{{ money(cart.subtotal + (cart.missingForFree ? shop.shippingCost : 0)) }}</span>
          </div>
          <div class="text-caption text-medium-emphasis mt-1 mb-5">¿Tienes un cupón? Lo aplicas en el siguiente paso.</div>
          <v-btn block size="large" color="primary" variant="flat" append-icon="mdi-lock-outline" :to="{ name: 'checkout' }">Finalizar compra</v-btn>
          <div class="d-flex justify-center gap-3 mt-4 text-medium-emphasis">
            <v-icon icon="mdi-credit-card-outline" /><v-icon icon="mdi-bank-transfer" /><v-icon icon="mdi-cash" />
          </div>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>

<script setup>
import { useCartStore } from '@/stores/cart';
import { useShopStore } from '@/stores/shop';
import CartLine from '@/components/store/CartLine.vue';
import FreeShippingBar from '@/components/store/FreeShippingBar.vue';
import { money } from '@/utils/format';

const cart = useCartStore();
const shop = useShopStore();
</script>

<style scoped>
.sticky { position: sticky; top: 90px; }
</style>
