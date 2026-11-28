<template>
  <v-main>
    <div class="login-wrap">
      <div class="brand-panel d-none d-md-flex">
        <div class="stripes" />
        <div class="position-relative">
          <div class="d-flex align-center mb-10" style="gap: 12px">
            <v-avatar color="primary" size="46" rounded="lg"><v-icon icon="mdi-lightning-bolt" size="28" /></v-avatar>
            <span class="font-display text-h5 text-white">{{ shop.storeName }}</span>
          </div>
          <div class="font-display text-white" style="font-size: 4.2rem">Controla<br>tu <span class="text-accent">juego</span></div>
          <p class="text-white mt-6" style="opacity: .75; max-width: 420px; font-size: 1.05rem">
            Pedidos, inventario, productos y clientes en un solo lugar.
          </p>
          <div class="d-flex mt-10" style="gap: 28px">
            <div v-for="f in features" :key="f.text" class="d-flex align-center text-white" style="gap: 8px; opacity: .85">
              <v-icon :icon="f.icon" color="accent" /> <span class="text-body-2">{{ f.text }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="form-panel">
        <v-card class="pa-6 pa-sm-8 w-100" max-width="420" border="0" color="transparent">
          <div class="d-flex d-md-none align-center mb-6" style="gap: 10px">
            <v-avatar color="primary" size="40" rounded="lg"><v-icon icon="mdi-lightning-bolt" /></v-avatar>
            <span class="font-display text-h6">{{ shop.storeName }}</span>
          </div>
          <h1 class="text-h4 font-weight-bold mb-1">Bienvenido</h1>
          <p class="text-medium-emphasis mb-8">Entra al panel de control de la tienda.</p>

          <v-alert v-if="error" type="error" variant="tonal" density="compact" class="mb-4">{{ error }}</v-alert>

          <v-form @submit.prevent="submit">
            <v-text-field v-model="form.email" label="Correo" type="email" prepend-inner-icon="mdi-email-outline" autocomplete="username" autofocus />
            <v-text-field v-model="form.password" label="Contraseña" :type="show ? 'text' : 'password'" prepend-inner-icon="mdi-lock-outline"
              :append-inner-icon="show ? 'mdi-eye-off' : 'mdi-eye'" autocomplete="current-password" @click:append-inner="show = !show" />
            <v-btn type="submit" color="primary" size="x-large" block :loading="loading" class="mt-2">Entrar al panel</v-btn>
          </v-form>

          <v-alert variant="tonal" color="info" density="compact" class="mt-6 text-body-2" icon="mdi-information-outline">
            Demo: <strong>admin@tienda.test</strong> / <strong>password</strong>
          </v-alert>
          <div class="text-center mt-6">
            <v-btn variant="text" prepend-icon="mdi-arrow-left" to="/">Ir a la tienda</v-btn>
          </div>
        </v-card>
      </div>
    </div>
  </v-main>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useShopStore } from '@/stores/shop';
import { errorMessage } from '@/api';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const shop = useShopStore();

const form = reactive({ email: '', password: '' });
const show = ref(false);
const loading = ref(false);
const error = ref('');
const features = [
  { icon: 'mdi-chart-line', text: 'Ventas en tiempo real' },
  { icon: 'mdi-package-variant', text: 'Inventario por talla' },
];

async function submit() {
  error.value = '';
  loading.value = true;
  try {
    const user = await auth.login(form);
    if (!['admin', 'empleado'].includes(user.role)) {
      await auth.logout();
      error.value = 'Esta cuenta es de cliente. Usa la tienda para comprar.';
      return;
    }
    const next = typeof route.query.next === 'string' && route.query.next.startsWith('/admin') ? route.query.next : '/admin';
    router.replace(next);
  } catch (e) {
    error.value = errorMessage(e);
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.login-wrap { min-height: 100vh; display: grid; grid-template-columns: 1fr; }
@media (min-width: 960px) { .login-wrap { grid-template-columns: 1.1fr 1fr; } }
.brand-panel {
  position: relative; overflow: hidden; align-items: center; padding: 64px;
  background: radial-gradient(circle at 80% 10%, rgba(255, 90, 31, .45), transparent 45%), linear-gradient(150deg, #0B0F19 0%, #151C2C 100%);
}
.stripes {
  position: absolute; inset: -40%; transform: rotate(-24deg);
  background: repeating-linear-gradient(90deg, rgba(255, 255, 255, .035) 0 40px, transparent 40px 120px);
}
.form-panel { display: flex; align-items: center; justify-content: center; padding: 24px; }
</style>
