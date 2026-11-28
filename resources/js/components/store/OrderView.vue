<template>
  <!-- Detalle de un pedido para el cliente (confirmación, seguimiento y "mis pedidos") -->
  <div>
    <!-- Progreso -->
    <v-card class="pa-5 mb-5">
      <div class="d-flex flex-wrap align-center gap-2 mb-5">
        <div>
          <div class="text-caption text-medium-emphasis">Pedido</div>
          <div class="text-h6 font-weight-bold">{{ order.folio }}</div>
        </div>
        <v-spacer />
        <v-chip :color="st.color" variant="flat" :prepend-icon="st.icon" size="default">{{ st.label }}</v-chip>
      </div>

      <div v-if="order.status === 'cancelado'" class="text-body-2 text-error">Este pedido fue cancelado. Si tienes dudas, contáctanos.</div>
      <div v-else class="track">
        <div v-for="(s, i) in steps" :key="s.key" class="track-step" :class="{ done: i <= stepIndex, now: i === stepIndex }">
          <div class="dot"><v-icon :icon="i < stepIndex ? 'mdi-check' : s.icon" size="18" /></div>
          <div class="text-caption font-weight-medium mt-2 text-center">{{ s.label }}</div>
        </div>
      </div>
      <div v-if="order.tracking_number" class="mt-5 text-body-2">
        <v-icon icon="mdi-truck-fast-outline" class="mr-1" />Número de guía: <strong>{{ order.tracking_number }}</strong>
      </div>
    </v-card>

    <!-- Datos para transferencia -->
    <v-alert v-if="order.status === 'pendiente' && order.payment_method === 'transferencia'" type="info" variant="tonal" class="mb-5" icon="mdi-bank-transfer">
      <div class="font-weight-bold mb-1">Datos para tu transferencia</div>
      <div>{{ shop.settings.bank_info }}</div>
      <div class="mt-1">Monto: <strong class="money">{{ money(order.total) }}</strong> · Referencia: <strong>{{ order.folio }}</strong></div>
    </v-alert>

    <v-row>
      <v-col cols="12" md="7">
        <v-card class="pa-5">
          <div class="font-weight-bold mb-2">Productos</div>
          <div v-for="(it, i) in order.items" :key="it.id">
            <v-divider v-if="i" />
            <div class="d-flex gap-3 align-center py-3">
              <div style="width: 64px; flex: 0 0 64px">
                <ProductImage :product="it.product" :name="it.product_name" :icon-size="26" rounded="10px" :show-brand="false" />
              </div>
              <div class="flex-grow-1 min-w-0">
                <router-link v-if="it.product?.slug && !it.product.deleted_at" :to="{ name: 'product', params: { slug: it.product.slug } }"
                  class="text-body-2 font-weight-medium text-high-emphasis text-decoration-none">{{ it.product_name }}</router-link>
                <div v-else class="text-body-2 font-weight-medium">{{ it.product_name }}</div>
                <div class="text-caption text-medium-emphasis">{{ it.variant_label }} · {{ it.qty }} × {{ money(it.price) }}</div>
              </div>
              <div class="font-weight-bold money">{{ money(it.total) }}</div>
            </div>
          </div>
        </v-card>
      </v-col>
      <v-col cols="12" md="5">
        <v-card class="pa-5 mb-5">
          <div class="font-weight-bold mb-3">Resumen</div>
          <div class="d-flex justify-space-between mb-1"><span>Subtotal</span><span class="money">{{ money(order.subtotal) }}</span></div>
          <div v-if="order.discount" class="d-flex justify-space-between mb-1 text-success"><span>Descuento {{ order.coupon_code ? `(${order.coupon_code})` : '' }}</span><span class="money">-{{ money(order.discount) }}</span></div>
          <div class="d-flex justify-space-between mb-1"><span>Envío</span><span>{{ order.shipping ? money(order.shipping) : 'Gratis' }}</span></div>
          <v-divider class="my-3" />
          <div class="d-flex justify-space-between align-baseline"><span class="font-weight-bold">Total</span><span class="text-h6 font-weight-bold money">{{ money(order.total) }}</span></div>
          <div class="text-body-2 text-medium-emphasis mt-3"><v-icon :icon="PAYMENT[order.payment_method]?.icon" size="18" class="mr-1" />{{ PAYMENT[order.payment_method]?.label }}</div>
        </v-card>
        <v-card class="pa-5">
          <div class="font-weight-bold mb-2">Envío a</div>
          <div class="text-body-2">
            <div class="font-weight-medium">{{ order.customer_name }}</div>
            <div>{{ order.street }}</div>
            <div>{{ order.city }}, {{ order.state }} · C.P. {{ order.zip }}</div>
            <div class="text-medium-emphasis mt-2">{{ order.email }} · {{ order.phone }}</div>
            <div v-if="order.notes" class="text-medium-emphasis mt-2 font-italic">“{{ order.notes }}”</div>
          </div>
          <div class="text-caption text-medium-emphasis mt-3">Pedido realizado el {{ dateTime(order.created_at) }}</div>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useShopStore } from '@/stores/shop';
import ProductImage from '@/components/ProductImage.vue';
import { ORDER_STATUS, PAYMENT, dateTime, money } from '@/utils/format';

const props = defineProps({ order: { type: Object, required: true } });
const shop = useShopStore();

const st = computed(() => ORDER_STATUS[props.order.status] || {});
const steps = [
  { key: 'pendiente', label: 'Recibido', icon: 'mdi-receipt-text-outline' },
  { key: 'pagado', label: 'Pagado', icon: 'mdi-credit-card-check-outline' },
  { key: 'enviado', label: 'En camino', icon: 'mdi-truck-fast-outline' },
  { key: 'entregado', label: 'Entregado', icon: 'mdi-home-circle-outline' },
];
const stepIndex = computed(() => steps.findIndex((s) => s.key === props.order.status));
</script>

<style scoped>
.track { display: grid; grid-template-columns: repeat(4, 1fr); position: relative; }
.track::before { content: ''; position: absolute; top: 17px; left: 12.5%; right: 12.5%; height: 3px; background: rgba(var(--v-theme-on-surface), .12); }
.track-step { display: flex; flex-direction: column; align-items: center; position: relative; opacity: .55; }
.track-step.done { opacity: 1; }
.dot { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: rgb(var(--v-theme-surface)); border: 3px solid rgba(var(--v-theme-on-surface), .15); z-index: 1; }
.track-step.done .dot { background: rgb(var(--v-theme-primary)); border-color: rgb(var(--v-theme-primary)); color: #fff; }
.track-step.now .dot { box-shadow: 0 0 0 6px rgba(var(--v-theme-primary), .2); }
</style>
