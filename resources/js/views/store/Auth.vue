<template>
  <div class="store-container py-10">
    <v-card class="auth mx-auto" max-width="980" :border="true">
      <v-row no-gutters>
        <v-col cols="12" md="5" class="side d-none d-md-flex">
          <div class="side-stripes" />
          <div class="position-relative">
            <v-icon icon="mdi-lightning-bolt" size="44" color="accent" />
            <div class="display mt-4" style="font-size: 2.8rem">Únete al equipo</div>
            <ul class="mt-6">
              <li><v-icon icon="mdi-check-circle" color="accent" size="20" class="mr-2" />Consulta tus pedidos y su envío</li>
              <li><v-icon icon="mdi-check-circle" color="accent" size="20" class="mr-2" />Compra más rápido</li>
              <li><v-icon icon="mdi-check-circle" color="accent" size="20" class="mr-2" />Recibe ofertas exclusivas</li>
            </ul>
          </div>
        </v-col>
        <v-col cols="12" md="7">
          <div class="pa-6 pa-sm-10">
            <v-tabs v-model="tab" color="primary" grow class="mb-6">
              <v-tab value="login">Iniciar sesión</v-tab>
              <v-tab value="register">Crear cuenta</v-tab>
            </v-tabs>

            <v-form v-if="tab === 'login'" @submit.prevent="doLogin">
              <v-text-field v-model="login.email" label="Correo electrónico" type="email" prepend-inner-icon="mdi-email-outline" :error-messages="errors.email" autocomplete="email" autofocus />
              <v-text-field v-model="login.password" label="Contraseña" :type="show ? 'text' : 'password'" prepend-inner-icon="mdi-lock-outline"
                :append-inner-icon="show ? 'mdi-eye-off' : 'mdi-eye'" autocomplete="current-password" @click:append-inner="show = !show" />
              <v-btn type="submit" block size="large" color="primary" variant="flat" :loading="saving" class="mt-2">Entrar</v-btn>
              <div class="text-caption text-medium-emphasis text-center mt-4">Prueba con <strong>cliente@tienda.test</strong> / <strong>password</strong></div>
            </v-form>

            <v-form v-else @submit.prevent="doRegister">
              <v-text-field v-model="reg.name" label="Nombre completo" prepend-inner-icon="mdi-account-outline" :error-messages="errors.name" autocomplete="name" />
              <v-row dense>
                <v-col cols="12" sm="7"><v-text-field v-model="reg.email" label="Correo electrónico" type="email" :error-messages="errors.email" autocomplete="email" /></v-col>
                <v-col cols="12" sm="5"><v-text-field v-model="reg.phone" label="Teléfono (opcional)" :error-messages="errors.phone" autocomplete="tel" /></v-col>
                <v-col cols="12" sm="6"><v-text-field v-model="reg.password" label="Contraseña" type="password" hint="Mínimo 8 caracteres" :error-messages="errors.password" autocomplete="new-password" /></v-col>
                <v-col cols="12" sm="6"><v-text-field v-model="reg.password_confirmation" label="Confirmar contraseña" type="password" autocomplete="new-password" /></v-col>
              </v-row>
              <v-btn type="submit" block size="large" color="primary" variant="flat" :loading="saving" class="mt-2">Crear mi cuenta</v-btn>
            </v-form>
          </div>
        </v-col>
      </v-row>
    </v-card>
  </div>
</template>

<script setup>
import { reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { errorMessage, fieldErrors, toast } from '@/api';
import { useAuthStore } from '@/stores/auth';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const tab = ref(route.query.tab === 'registro' ? 'register' : 'login');
const show = ref(false);
const saving = ref(false);
const errors = ref({});
const login = reactive({ email: '', password: '' });
const reg = reactive({ name: '', email: '', phone: '', password: '', password_confirmation: '' });
watch(tab, () => { errors.value = {}; });

function done(user) {
  const next = route.query.next;
  if (next && !String(next).startsWith('//')) return router.replace(String(next));
  router.replace(user.is_staff ? '/admin' : { name: 'account' });
}

async function doLogin() {
  saving.value = true; errors.value = {};
  try {
    const user = await auth.login(login);
    toast(`¡Hola, ${auth.firstName}!`);
    done(user);
  } catch (e) { errors.value = fieldErrors(e); if (!errors.value.email) toast(errorMessage(e), 'error'); } finally { saving.value = false; }
}

async function doRegister() {
  saving.value = true; errors.value = {};
  try {
    const user = await auth.register(reg);
    toast('¡Bienvenido! Tu cuenta está lista.');
    done(user);
  } catch (e) { errors.value = fieldErrors(e); toast(errorMessage(e), 'error'); } finally { saving.value = false; }
}
</script>

<style scoped>
.auth { overflow: hidden; }
.side { position: relative; background: rgb(var(--v-theme-ink)); color: #fff; padding: 48px; align-items: center; overflow: hidden; }
.side-stripes { position: absolute; inset: 0; opacity: .07; background: repeating-linear-gradient(-60deg, #fff 0 2px, transparent 2px 26px); }
.side::after { content: ''; position: absolute; right: -40%; bottom: -40%; width: 120%; height: 120%; background: radial-gradient(circle, rgba(255, 90, 31, .45), transparent 60%); }
.side ul { list-style: none; padding: 0; display: grid; gap: 12px; color: rgba(255, 255, 255, .85); }
</style>
