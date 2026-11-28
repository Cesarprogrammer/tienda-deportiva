<template>
  <div>
    <div v-if="!order" class="d-flex justify-center pa-16"><v-progress-circular indeterminate color="primary" /></div>

    <template v-else>
      <div class="page-header">
        <v-btn icon="mdi-arrow-left" variant="text" to="/admin/pedidos" title="Volver a pedidos" />
        <div class="mr-auto">
          <h1 class="d-flex align-center flex-wrap gap-2" style="margin: 0">
            Pedido {{ order.folio }}
            <v-chip :color="status.color" variant="flat" :prepend-icon="status.icon" size="default">{{ status.label }}</v-chip>
          </h1>
          <div class="text-body-2 text-medium-emphasis">{{ dateTime(order.created_at) }}</div>
        </div>
        <v-btn v-if="next" :color="next.color" size="large" :prepend-icon="next.icon" :loading="saving" @click="advance">{{ next.text }}</v-btn>
        <v-menu v-if="order.status !== 'cancelado'">
          <template #activator="{ props }"><v-btn v-bind="props" icon="mdi-dots-vertical" variant="text" /></template>
          <v-list density="compact">
            <v-list-item v-if="['enviado', 'entregado'].includes(order.status)" prepend-icon="mdi-truck-outline" title="Editar número de guía" @click="openTracking(false)" />
            <v-list-item prepend-icon="mdi-close-circle-outline" title="Cancelar pedido" base-color="error" @click="cancel" />
          </v-list>
        </v-menu>
      </div>

      <!-- Avance del pedido -->
      <v-card class="pa-4 mb-4">
        <v-alert v-if="order.status === 'cancelado'" type="error" variant="tonal" icon="mdi-close-circle-outline">
          Este pedido fue cancelado. Las piezas regresaron al inventario.
        </v-alert>
        <div v-else class="steps">
          <div v-for="(s, i) in flow" :key="s" class="step" :class="{ done: i <= stepIndex, current: i === stepIndex }">
            <v-avatar :color="i <= stepIndex ? ORDER_STATUS[s].color : undefined" :variant="i <= stepIndex ? 'flat' : 'tonal'" size="40">
              <v-icon :icon="i < stepIndex ? 'mdi-check' : ORDER_STATUS[s].icon" />
            </v-avatar>
            <div class="text-body-2 font-weight-medium mt-2">{{ ORDER_STATUS[s].short }}</div>
            <div v-if="i < flow.length - 1" class="bar" :class="{ filled: i < stepIndex }" />
          </div>
        </div>
      </v-card>

      <v-row dense>
        <v-col cols="12" lg="8">
          <v-card>
            <v-card-title class="text-body-1 font-weight-bold pt-4">Artículos ({{ order.items.length }})</v-card-title>
            <v-list lines="two" class="py-0">
              <template v-for="(item, i) in order.items" :key="item.id">
                <v-divider v-if="i" />
                <v-list-item class="py-3">
                  <template #prepend>
                    <div style="width: 64px" class="mr-4">
                      <ProductImage :product="item.product" :name="item.product_name" :icon-size="28" :show-brand="false" rounded="10px" />
                    </div>
                  </template>
                  <v-list-item-title class="font-weight-medium">
                    <router-link v-if="item.product_id" :to="`/admin/productos/${item.product_id}`" class="text-decoration-none" style="color: inherit">{{ item.product_name }}</router-link>
                    <span v-else>{{ item.product_name }}</span>
                  </v-list-item-title>
                  <v-list-item-subtitle>{{ item.variant_label }} · {{ money(item.price) }} × {{ item.qty }}</v-list-item-subtitle>
                  <template #append><span class="money font-weight-bold">{{ money(item.total) }}</span></template>
                </v-list-item>
              </template>
            </v-list>
            <v-divider />
            <div class="pa-4">
              <div class="d-flex justify-space-between mb-1"><span class="text-medium-emphasis">Subtotal</span><span class="money">{{ money(order.subtotal) }}</span></div>
              <div v-if="Number(order.discount)" class="d-flex justify-space-between mb-1 text-success">
                <span>Descuento <v-chip v-if="order.coupon_code" size="x-small" color="success" variant="tonal" class="ml-1">{{ order.coupon_code }}</v-chip></span>
                <span class="money">−{{ money(order.discount) }}</span>
              </div>
              <div class="d-flex justify-space-between mb-1"><span class="text-medium-emphasis">Envío</span><span class="money">{{ Number(order.shipping) ? money(order.shipping) : 'Gratis' }}</span></div>
              <v-divider class="my-2" />
              <div class="d-flex justify-space-between text-h6 font-weight-bold"><span>Total</span><span class="money">{{ money(order.total) }}</span></div>
            </div>
          </v-card>
        </v-col>

        <v-col cols="12" lg="4">
          <v-card class="mb-3">
            <v-card-title class="text-body-1 font-weight-bold pt-4">Cliente</v-card-title>
            <v-card-text>
              <div class="d-flex align-center mb-3">
                <v-avatar color="primary" variant="tonal" class="mr-3">{{ initials }}</v-avatar>
                <div>
                  <div class="font-weight-medium">{{ order.customer_name }}</div>
                  <div class="text-caption text-medium-emphasis">{{ order.user ? 'Cliente registrado' : 'Compra como invitado' }}</div>
                </div>
              </div>
              <div class="d-flex align-center mb-1"><v-icon icon="mdi-email-outline" size="18" class="mr-2" /><a :href="`mailto:${order.email}`">{{ order.email }}</a></div>
              <div v-if="order.phone" class="d-flex align-center"><v-icon icon="mdi-phone-outline" size="18" class="mr-2" /><a :href="`tel:${order.phone}`">{{ order.phone }}</a></div>
            </v-card-text>
          </v-card>

          <v-card class="mb-3">
            <v-card-title class="text-body-1 font-weight-bold pt-4">Envío</v-card-title>
            <v-card-text>
              <div>{{ order.street }}</div>
              <div>{{ order.city }}, {{ order.state }}</div>
              <div>C.P. {{ order.zip }}</div>
              <v-alert v-if="order.notes" variant="tonal" density="compact" class="mt-3" icon="mdi-note-text-outline">{{ order.notes }}</v-alert>
              <div v-if="order.tracking_number" class="mt-3">
                <div class="stat-label mb-1">Número de guía</div>
                <div class="d-flex align-center">
                  <code class="text-body-1 font-weight-bold mr-1">{{ order.tracking_number }}</code>
                  <v-btn icon="mdi-content-copy" size="small" variant="text" title="Copiar" @click="copy(order.tracking_number)" />
                </div>
              </div>
            </v-card-text>
          </v-card>

          <v-card>
            <v-card-title class="text-body-1 font-weight-bold pt-4">Pago</v-card-title>
            <v-card-text class="d-flex align-center">
              <v-icon :icon="PAYMENT[order.payment_method]?.icon" class="mr-2" />
              {{ PAYMENT[order.payment_method]?.label }}
              <v-spacer />
              <v-chip :color="paid ? 'success' : order.status === 'cancelado' ? 'error' : 'warning'" variant="tonal">
                {{ paid ? 'Pagado' : order.status === 'cancelado' ? 'Cancelado' : 'Por cobrar' }}
              </v-chip>
            </v-card-text>
          </v-card>
        </v-col>
      </v-row>
    </template>

    <v-dialog v-model="trackingDialog" max-width="420">
      <v-card>
        <v-card-title class="pt-5 px-6">{{ trackingAdvance ? 'Marcar como enviado' : 'Número de guía' }}</v-card-title>
        <v-card-text class="px-6">
          <p v-if="trackingAdvance" class="text-body-2 text-medium-emphasis mb-4">Agrega el número de guía de la paquetería para que el cliente pueda rastrear su pedido.</p>
          <v-text-field v-model="tracking" label="Número de guía (opcional)" prepend-inner-icon="mdi-barcode" autofocus @keyup.enter="saveTracking" />
        </v-card-text>
        <v-card-actions class="px-6 pb-4">
          <v-spacer />
          <v-btn variant="text" @click="trackingDialog = false">Cancelar</v-btn>
          <v-btn color="primary" variant="flat" :loading="saving" @click="saveTracking">{{ trackingAdvance ? 'Marcar enviado' : 'Guardar' }}</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api, { errorMessage, toast } from '@/api';
import { useUiStore } from '@/stores/ui';
import { money, dateTime, ORDER_STATUS, PAYMENT } from '@/utils/format';
import ProductImage from '@/components/ProductImage.vue';

const emit = defineEmits(['changed']);
const route = useRoute();
const ui = useUiStore();

const order = ref(null);
const saving = ref(false);
const trackingDialog = ref(false);
const trackingAdvance = ref(false);
const tracking = ref('');

const flow = ['pendiente', 'pagado', 'enviado', 'entregado'];
const status = computed(() => ORDER_STATUS[order.value.status]);
const stepIndex = computed(() => flow.indexOf(order.value.status));
const paid = computed(() => ['pagado', 'enviado', 'entregado'].includes(order.value.status));
const initials = computed(() => order.value.customer_name.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase());

const next = computed(() => ({
  pendiente: { status: 'pagado', text: 'Confirmar pago', icon: 'mdi-cash-check', color: 'info' },
  pagado: { status: 'enviado', text: 'Marcar como enviado', icon: 'mdi-truck-fast-outline', color: 'primary' },
  enviado: { status: 'entregado', text: 'Marcar como entregado', icon: 'mdi-package-variant-closed-check', color: 'success' },
}[order.value.status] || null));

async function load() {
  try {
    order.value = (await api.get(`/admin/orders/${route.params.id}`)).data;
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

async function setStatus(newStatus, trackingNumber) {
  saving.value = true;
  try {
    const payload = { status: newStatus };
    if (trackingNumber !== undefined) payload.tracking_number = trackingNumber;
    else payload.tracking_number = order.value.tracking_number || '';
    const { data } = await api.put(`/admin/orders/${order.value.id}`, payload);
    order.value = { ...order.value, ...data };
    toast(`Pedido ${ORDER_STATUS[newStatus].short.toLowerCase()}`);
    emit('changed');
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    saving.value = false;
  }
}

function openTracking(advance) {
  trackingAdvance.value = advance;
  tracking.value = order.value.tracking_number || '';
  trackingDialog.value = true;
}

async function saveTracking() {
  await setStatus(trackingAdvance.value ? 'enviado' : order.value.status, tracking.value);
  trackingDialog.value = false;
}

function advance() {
  if (next.value.status === 'enviado') return openTracking(true);
  setStatus(next.value.status);
}

async function cancel() {
  if (await ui.ask(`¿Cancelar el pedido ${order.value.folio}?`, 'Las piezas regresarán al inventario. Un pedido cancelado no se puede reabrir.', 'error', 'Cancelar pedido')) {
    setStatus('cancelado');
  }
}

async function copy(text) {
  try { await navigator.clipboard.writeText(text); toast('Copiado'); } catch { toast('No se pudo copiar', 'error'); }
}

onMounted(load);
</script>

<style scoped>
.steps { display: flex; justify-content: space-between; }
.step { position: relative; flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; }
.step:not(.done) { opacity: .55; }
.bar { position: absolute; top: 20px; left: calc(50% + 26px); right: calc(-50% + 26px); height: 3px; border-radius: 2px; background: rgba(128, 128, 128, .25); }
.bar.filled { background: rgb(var(--v-theme-primary)); }
</style>
