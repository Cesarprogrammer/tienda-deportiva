<template>
  <div class="store-container pt-8">
    <div class="d-flex align-center mb-6 gap-3">
      <h1 class="display" style="font-size: 2.6rem">Finalizar compra</h1>
      <v-spacer />
      <span class="text-body-2 text-medium-emphasis d-none d-sm-flex align-center"><v-icon icon="mdi-lock" size="18" class="mr-1" color="success" />Compra segura</span>
    </div>

    <div v-if="!cart.items.length" class="text-center py-16">
      <div class="text-h6 font-weight-bold mb-4">No hay productos en tu carrito</div>
      <v-btn color="primary" variant="flat" :to="{ name: 'catalog' }">Ir a la tienda</v-btn>
    </div>

    <v-form v-else ref="formRef" @submit.prevent="submit">
      <v-row>
        <v-col cols="12" md="7">
          <!-- 1. Contacto -->
          <v-card class="pa-5 mb-5">
            <div class="step-title"><span class="step-n">1</span>Contacto</div>
            <v-alert v-if="!auth.user" type="info" variant="tonal" density="compact" class="mb-4">
              ¿Ya tienes cuenta? <router-link :to="{ name: 'login', query: { next: '/checkout' } }" class="font-weight-bold">Inicia sesión</router-link> para guardar tus pedidos. También puedes comprar como invitado.
            </v-alert>
            <v-row dense>
              <v-col cols="12"><v-text-field v-model="form.customer_name" label="Nombre completo" :rules="[req]" :error-messages="errors.customer_name" autocomplete="name" /></v-col>
              <v-col cols="12" sm="7"><v-text-field v-model="form.email" label="Correo electrónico" type="email" :rules="[req, emailRule]" :error-messages="errors.email" autocomplete="email" /></v-col>
              <v-col cols="12" sm="5"><v-text-field v-model="form.phone" label="Teléfono" :rules="[req]" :error-messages="errors.phone" autocomplete="tel" /></v-col>
            </v-row>
          </v-card>

          <!-- 2. Envío -->
          <v-card class="pa-5 mb-5">
            <div class="step-title"><span class="step-n">2</span>Dirección de envío</div>
            <v-row dense>
              <v-col cols="12"><v-text-field v-model="form.street" label="Calle, número y colonia" :rules="[req]" :error-messages="errors.street" autocomplete="street-address" /></v-col>
              <v-col cols="12" sm="5"><v-text-field v-model="form.city" label="Ciudad o municipio" :rules="[req]" :error-messages="errors.city" autocomplete="address-level2" /></v-col>
              <v-col cols="12" sm="4"><v-autocomplete v-model="form.state" :items="STATES" label="Estado" :rules="[req]" :error-messages="errors.state" /></v-col>
              <v-col cols="12" sm="3"><v-text-field v-model="form.zip" label="C.P." :rules="[req, zipRule]" :error-messages="errors.zip" maxlength="5" autocomplete="postal-code" /></v-col>
              <v-col cols="12"><v-textarea v-model="form.notes" label="Indicaciones para la entrega (opcional)" rows="2" :error-messages="errors.notes" /></v-col>
            </v-row>
          </v-card>

          <!-- 3. Pago -->
          <v-card class="pa-5">
            <div class="step-title"><span class="step-n">3</span>Forma de pago</div>
            <div class="pay-options">
              <button v-for="(p, key) in PAYMENT_OPTIONS" :key="key" type="button" class="pay" :class="{ on: form.payment_method === key }" @click="form.payment_method = key">
                <v-icon :icon="p.icon" size="28" />
                <div class="text-left">
                  <div class="font-weight-bold">{{ p.title }}</div>
                  <div class="text-caption text-medium-emphasis">{{ p.text }}</div>
                </div>
                <v-icon class="ml-auto" :icon="form.payment_method === key ? 'mdi-radiobox-marked' : 'mdi-radiobox-blank'" :color="form.payment_method === key ? 'primary' : undefined" />
              </button>
            </div>

            <v-expand-transition>
              <div v-if="form.payment_method === 'tarjeta'" class="mt-4">
                <v-alert type="warning" variant="tonal" density="compact" class="mb-4" icon="mdi-information-outline">
                  Pago de demostración: no se hace ningún cargo y los datos de la tarjeta no se envían ni se guardan.
                </v-alert>
                <v-row dense>
                  <v-col cols="12"><v-text-field v-model="card.number" label="Número de tarjeta" prepend-inner-icon="mdi-credit-card-outline" :rules="[cardRule]" maxlength="19" placeholder="4242 4242 4242 4242" @update:model-value="formatCard" /></v-col>
                  <v-col cols="12" sm="6"><v-text-field v-model="card.name" label="Nombre en la tarjeta" :rules="[req]" /></v-col>
                  <v-col cols="6" sm="3"><v-text-field v-model="card.exp" label="Vence (MM/AA)" :rules="[expRule]" maxlength="5" placeholder="12/28" @update:model-value="formatExp" /></v-col>
                  <v-col cols="6" sm="3"><v-text-field v-model="card.cvv" label="CVV" :rules="[cvvRule]" maxlength="4" type="password" /></v-col>
                </v-row>
              </div>
            </v-expand-transition>
            <v-expand-transition>
              <v-alert v-if="form.payment_method === 'transferencia'" type="info" variant="tonal" class="mt-4" density="compact">
                Al confirmar te mostraremos los datos bancarios. Tu pedido se envía cuando recibamos el pago.
              </v-alert>
            </v-expand-transition>
          </v-card>
        </v-col>

        <!-- Resumen -->
        <v-col cols="12" md="5">
          <v-card class="pa-5 sticky">
            <div class="font-weight-bold text-h6 mb-3">Tu pedido</div>
            <div class="items">
              <div v-for="i in cart.items" :key="i.variant_id" class="d-flex gap-3 align-center py-2">
                <div style="width: 56px; flex: 0 0 56px" class="position-relative">
                  <ProductImage :image="i.image" :color="i.color" :icon-name="i.icon" :icon-size="24" rounded="8px" :show-brand="false" />
                  <span class="qty-badge">{{ i.qty }}</span>
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="text-body-2 font-weight-medium text-truncate">{{ i.name }}</div>
                  <div class="text-caption text-medium-emphasis">{{ i.label }}</div>
                </div>
                <div class="text-body-2 font-weight-bold money">{{ money(i.price * i.qty) }}</div>
              </div>
            </div>
            <v-divider class="my-4" />

            <div class="d-flex gap-2">
              <v-text-field v-model="couponInput" label="Cupón de descuento" density="compact" hide-details="auto" prepend-inner-icon="mdi-ticket-percent-outline"
                :error-messages="quote?.coupon_error && cart.coupon ? quote.coupon_error : ''" :disabled="!!quote?.coupon" @keyup.enter.prevent="applyCoupon" />
              <v-btn v-if="!quote?.coupon" variant="outlined" height="40" :loading="quoting" :disabled="!couponInput" @click="applyCoupon">Aplicar</v-btn>
              <v-btn v-else variant="text" height="40" color="error" @click="removeCoupon">Quitar</v-btn>
            </div>
            <div v-if="quote?.coupon" class="text-caption text-success mt-1"><v-icon icon="mdi-check-circle" size="14" /> Cupón {{ quote.coupon.code }} aplicado</div>

            <div class="mt-4">
              <div class="d-flex justify-space-between mb-1"><span>Subtotal</span><span class="money">{{ money(totals.subtotal) }}</span></div>
              <div v-if="totals.discount" class="d-flex justify-space-between mb-1 text-success"><span>Descuento</span><span class="money">-{{ money(totals.discount) }}</span></div>
              <div class="d-flex justify-space-between mb-1">
                <span>Envío</span><span :class="{ 'text-success font-weight-medium': !totals.shipping }">{{ totals.shipping ? money(totals.shipping) : 'Gratis' }}</span>
              </div>
              <v-divider class="my-3" />
              <div class="d-flex justify-space-between align-baseline">
                <span class="font-weight-bold">Total</span>
                <span class="text-h5 font-weight-bold money">{{ money(totals.total) }}</span>
              </div>
            </div>

            <v-alert v-if="quote?.problems?.length" type="warning" variant="tonal" density="compact" class="mt-4">
              <div v-for="p in quote.problems" :key="p">{{ p }}</div>
            </v-alert>
            <v-alert v-if="errors.items" type="error" variant="tonal" density="compact" class="mt-4">{{ errors.items }}</v-alert>

            <v-btn type="submit" block size="x-large" color="primary" variant="flat" class="mt-5" :loading="saving" prepend-icon="mdi-lock-outline">
              {{ form.payment_method === 'tarjeta' ? `Pagar ${money(totals.total)}` : 'Confirmar pedido' }}
            </v-btn>
            <div class="text-caption text-medium-emphasis text-center mt-3">Al confirmar aceptas nuestros términos y la política de cambios.</div>
          </v-card>
        </v-col>
      </v-row>
    </v-form>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api, { errorMessage, fieldErrors, toast } from '@/api';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import ProductImage from '@/components/ProductImage.vue';
import { money } from '@/utils/format';

const router = useRouter();
const auth = useAuthStore();
const cart = useCartStore();

const STATES = ['Aguascalientes', 'Baja California', 'Baja California Sur', 'Campeche', 'Chiapas', 'Chihuahua', 'CDMX', 'Coahuila', 'Colima', 'Durango',
  'Estado de México', 'Guanajuato', 'Guerrero', 'Hidalgo', 'Jalisco', 'Michoacán', 'Morelos', 'Nayarit', 'Nuevo León', 'Oaxaca', 'Puebla', 'Querétaro',
  'Quintana Roo', 'San Luis Potosí', 'Sinaloa', 'Sonora', 'Tabasco', 'Tamaulipas', 'Tlaxcala', 'Veracruz', 'Yucatán', 'Zacatecas'];

const PAYMENT_OPTIONS = {
  tarjeta: { icon: 'mdi-credit-card-outline', title: 'Tarjeta de crédito o débito', text: 'Visa, Mastercard, American Express' },
  transferencia: { icon: 'mdi-bank-transfer', title: 'Transferencia bancaria', text: 'Te damos los datos al confirmar' },
  contra_entrega: { icon: 'mdi-cash', title: 'Pago contra entrega', text: 'Pagas en efectivo al recibir' },
};

const formRef = ref(null);
const saving = ref(false);
const quoting = ref(false);
const errors = ref({});
const quote = ref(null);
const couponInput = ref(cart.coupon);

const form = reactive({
  customer_name: auth.user?.name || '',
  email: auth.user?.email || '',
  phone: auth.user?.phone || '',
  street: '', city: '', state: null, zip: '', notes: '',
  payment_method: 'tarjeta',
});
const card = reactive({ number: '', name: '', exp: '', cvv: '' });

// Recuerda la última dirección usada en este navegador
try { Object.assign(form, JSON.parse(localStorage.getItem('shipping') || '{}')); } catch { /* nada */ }
if (auth.user) Object.assign(form, { customer_name: form.customer_name || auth.user.name, email: auth.user.email });

const req = (v) => (!!v && String(v).trim() !== '') || 'Obligatorio';
const emailRule = (v) => /.+@.+\..+/.test(v || '') || 'Correo no válido';
const zipRule = (v) => /^\d{5}$/.test(v || '') || '5 dígitos';
const cardRule = (v) => (v || '').replace(/\s/g, '').length >= 15 || 'Número incompleto';
const expRule = (v) => {
  const m = /^(\d{2})\/(\d{2})$/.exec(v || '');
  if (!m || +m[1] < 1 || +m[1] > 12) return 'MM/AA';
  return new Date(2000 + +m[2], +m[1]) > new Date() || 'Tarjeta vencida';
};
const cvvRule = (v) => /^\d{3,4}$/.test(v || '') || '3 o 4 dígitos';
const formatCard = (v) => { card.number = (v || '').replace(/\D/g, '').slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1 '); };
const formatExp = (v) => { const d = (v || '').replace(/\D/g, '').slice(0, 4); card.exp = d.length > 2 ? `${d.slice(0, 2)}/${d.slice(2)}` : d; };

const totals = computed(() => quote.value || { subtotal: cart.subtotal, discount: 0, shipping: 0, total: cart.subtotal });
const items = () => cart.items.map((i) => ({ variant_id: i.variant_id, qty: i.qty }));

async function refreshQuote() {
  if (!cart.items.length) return;
  quoting.value = true;
  try {
    quote.value = (await api.post('/store/quote', { items: items(), coupon_code: cart.coupon || null })).data;
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    quoting.value = false;
  }
}
async function applyCoupon() {
  cart.coupon = (couponInput.value || '').trim().toUpperCase();
  await refreshQuote();
  if (quote.value?.coupon) toast('¡Cupón aplicado!');
}
function removeCoupon() {
  cart.coupon = '';
  couponInput.value = '';
  refreshQuote();
}

async function submit() {
  const { valid } = await formRef.value.validate();
  if (!valid) { toast('Revisa los datos marcados en rojo', 'error'); return; }
  saving.value = true;
  errors.value = {};
  try {
    const payload = { ...form, items: items(), coupon_code: quote.value?.coupon?.code || null };
    const { data } = await api.post('/store/checkout', payload);
    try {
      const { street, city, state, zip, phone, customer_name } = form;
      localStorage.setItem('shipping', JSON.stringify({ street, city, state, zip, phone, customer_name }));
    } catch { /* nada */ }
    cart.clear();
    router.replace({ name: 'order-status', params: { token: data.token }, query: { nuevo: 1 } });
  } catch (e) {
    errors.value = fieldErrors(e);
    if (errors.value.items) { await cart.refresh(); refreshQuote(); }
    toast(errorMessage(e), 'error');
  } finally {
    saving.value = false;
  }
}

onMounted(async () => {
  const notes = await cart.refresh().catch(() => []);
  notes.forEach((n) => toast(n, 'warning'));
  refreshQuote();
});
</script>

<style scoped>
.sticky { position: sticky; top: 90px; }
.step-title { display: flex; align-items: center; font-weight: 700; font-size: 1.1rem; margin-bottom: 16px; }
.step-n { width: 28px; height: 28px; border-radius: 50%; background: rgb(var(--v-theme-primary)); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: .9rem; margin-right: 10px; }
.pay-options { display: grid; gap: 10px; }
.pay { display: flex; align-items: center; gap: 14px; padding: 14px 16px; border-radius: 12px; border: 1.5px solid rgba(var(--v-border-color), .2); background: transparent; color: inherit; cursor: pointer; text-align: left; transition: all .15s; }
.pay:hover { border-color: rgba(var(--v-theme-primary), .6); }
.pay.on { border-color: rgb(var(--v-theme-primary)); background: rgba(var(--v-theme-primary), .06); }
.items { max-height: 300px; overflow-y: auto; }
.qty-badge { position: absolute; top: -6px; right: -6px; background: rgb(var(--v-theme-secondary)); color: rgb(var(--v-theme-surface)); border-radius: 999px; font-size: .7rem; font-weight: 700; min-width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; }
</style>
