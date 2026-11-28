<template>
  <v-navigation-drawer v-model="cart.drawer" location="right" temporary :width="mobile ? 360 : 420" class="cart-drawer">
    <div class="d-flex flex-column h-100">
      <div class="d-flex align-center px-5 py-4">
        <div class="font-display text-h5">Tu carrito</div>
        <v-chip v-if="cart.count" class="ml-2" color="primary" variant="flat">{{ cart.count }}</v-chip>
        <v-spacer />
        <v-btn icon="mdi-close" variant="text" @click="cart.drawer = false" />
      </div>
      <v-divider />

      <template v-if="cart.items.length">
        <div class="px-5 pt-4"><FreeShippingBar /></div>
        <div class="flex-grow-1 overflow-y-auto px-5">
          <template v-for="(item, i) in cart.items" :key="item.variant_id">
            <v-divider v-if="i" />
            <CartLine :item="item" @navigate="cart.drawer = false" />
          </template>
        </div>
        <v-divider />
        <div class="px-5 py-4">
          <div v-if="cart.savings" class="d-flex justify-space-between text-body-2 text-success mb-1">
            <span>Estás ahorrando</span><span class="money">{{ money(cart.savings) }}</span>
          </div>
          <div class="d-flex justify-space-between align-baseline mb-1">
            <span class="text-body-1">Subtotal</span>
            <span class="text-h6 font-weight-bold money">{{ money(cart.subtotal) }}</span>
          </div>
          <div class="text-caption text-medium-emphasis mb-4">Envío y cupones se calculan al finalizar la compra.</div>
          <v-btn block size="large" color="primary" variant="flat" append-icon="mdi-arrow-right" :to="{ name: 'checkout' }" @click="cart.drawer = false">Finalizar compra</v-btn>
          <v-btn block variant="text" class="mt-2" :to="{ name: 'cart' }" @click="cart.drawer = false">Ver carrito completo</v-btn>
        </div>
      </template>

      <div v-else class="flex-grow-1 d-flex flex-column align-center justify-center text-center pa-8">
        <v-avatar size="96" color="primary" variant="tonal" class="mb-4"><v-icon icon="mdi-cart-outline" size="48" /></v-avatar>
        <div class="text-h6 font-weight-bold">Tu carrito está vacío</div>
        <div class="text-body-2 text-medium-emphasis mb-6">Encuentra lo que necesitas para tu próximo entrenamiento.</div>
        <v-btn color="primary" variant="flat" :to="{ name: 'catalog' }" @click="cart.drawer = false">Explorar la tienda</v-btn>
      </div>
    </div>
  </v-navigation-drawer>
</template>

<script setup>
import { useDisplay } from 'vuetify';
import { useCartStore } from '@/stores/cart';
import { money } from '@/utils/format';
import CartLine from './CartLine.vue';
import FreeShippingBar from './FreeShippingBar.vue';

const cart = useCartStore();
const { mobile } = useDisplay();
</script>
