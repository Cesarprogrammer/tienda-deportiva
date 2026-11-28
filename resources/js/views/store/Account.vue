<template>
  <div class="store-container pt-8" style="max-width: 1100px">
    <div class="d-flex flex-wrap align-center gap-4 mb-8">
      <v-avatar color="primary" size="64"><span class="text-h5 font-weight-bold">{{ auth.initials }}</span></v-avatar>
      <div>
        <div class="text-caption text-medium-emphasis">Mi cuenta</div>
        <h1 class="text-h4 font-weight-bold">Hola, {{ auth.firstName }}</h1>
      </div>
      <v-spacer />
      <v-btn v-if="auth.isStaff" variant="tonal" color="primary" prepend-icon="mdi-view-dashboard-outline" to="/admin">Panel de control</v-btn>
      <v-btn variant="outlined" prepend-icon="mdi-logout" @click="logout">Cerrar sesión</v-btn>
    </div>

    <v-tabs v-model="tab" color="primary" class="mb-6">
      <v-tab value="orders" prepend-icon="mdi-package-variant">Mis pedidos</v-tab>
      <v-tab value="profile" prepend-icon="mdi-account-cog-outline">Mis datos</v-tab>
    </v-tabs>

    <v-window v-model="tab">
      <v-window-item value="orders">
        <div v-if="loading" class="d-flex justify-center py-12"><v-progress-circular indeterminate color="primary" /></div>
        <div v-else-if="!orders.length" class="text-center py-12">
          <v-avatar size="96" color="primary" variant="tonal" class="mb-4"><v-icon icon="mdi-package-variant" size="48" /></v-avatar>
          <div class="text-h6 font-weight-bold">Aún no tienes pedidos</div>
          <div class="text-body-2 text-medium-emphasis mb-6">Cuando compres algo, aquí podrás ver su estado y su envío.</div>
          <v-btn color="primary" variant="flat" :to="{ name: 'catalog' }">Empezar a comprar</v-btn>
        </div>
        <div v-else class="d-flex flex-column gap-3">
          <v-card v-for="o in orders" :key="o.id" class="pa-4 hover-lift" :to="{ name: 'account-order', params: { id: o.id } }">
            <div class="d-flex flex-wrap align-center gap-4">
              <div class="d-flex" style="gap: -8px">
                <div v-for="(it, i) in o.items.slice(0, 3)" :key="it.id" class="stack" :style="{ zIndex: 3 - i }">
                  <ProductImage :product="it.product" :icon-size="22" rounded="10px" :show-brand="false" />
                </div>
              </div>
              <div class="flex-grow-1">
                <div class="font-weight-bold">{{ o.folio }}</div>
                <div class="text-caption text-medium-emphasis">{{ date(o.created_at) }} · {{ o.items_count }} {{ o.items_count === 1 ? 'producto' : 'productos' }}</div>
              </div>
              <v-chip :color="ORDER_STATUS[o.status].color" variant="tonal" :prepend-icon="ORDER_STATUS[o.status].icon">{{ ORDER_STATUS[o.status].short }}</v-chip>
              <div class="text-h6 font-weight-bold money" style="min-width: 110px; text-align: right">{{ money(o.total) }}</div>
              <v-icon icon="mdi-chevron-right" class="d-none d-sm-flex" />
            </div>
          </v-card>
          <div v-if="lastPage > 1" class="d-flex justify-center mt-4">
            <v-pagination v-model="pageNum" :length="lastPage" rounded="circle" active-color="primary" @update:model-value="loadOrders" />
          </div>
        </div>
      </v-window-item>

      <v-window-item value="profile">
        <v-card class="pa-6" max-width="640">
          <v-form @submit.prevent="saveProfile">
            <v-text-field v-model="profile.name" label="Nombre completo" :error-messages="errors.name" />
            <v-row dense>
              <v-col cols="12" sm="7"><v-text-field v-model="profile.email" label="Correo" type="email" :error-messages="errors.email" /></v-col>
              <v-col cols="12" sm="5"><v-text-field v-model="profile.phone" label="Teléfono" :error-messages="errors.phone" /></v-col>
            </v-row>
            <div class="text-subtitle-2 mt-2 mb-3">Cambiar contraseña <span class="text-medium-emphasis font-weight-regular">(opcional)</span></div>
            <v-text-field v-model="profile.current_password" label="Contraseña actual" type="password" :error-messages="errors.current_password" autocomplete="current-password" />
            <v-row dense>
              <v-col cols="12" sm="6"><v-text-field v-model="profile.password" label="Nueva contraseña" type="password" :error-messages="errors.password" autocomplete="new-password" /></v-col>
              <v-col cols="12" sm="6"><v-text-field v-model="profile.password_confirmation" label="Confirmar nueva" type="password" autocomplete="new-password" /></v-col>
            </v-row>
            <v-btn type="submit" color="primary" variant="flat" :loading="saving">Guardar cambios</v-btn>
          </v-form>
        </v-card>
      </v-window-item>
    </v-window>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api, { errorMessage, fieldErrors, toast } from '@/api';
import { useAuthStore } from '@/stores/auth';
import ProductImage from '@/components/ProductImage.vue';
import { ORDER_STATUS, date, money } from '@/utils/format';

const router = useRouter();
const auth = useAuthStore();
const tab = ref('orders');
const orders = ref([]);
const loading = ref(true);
const pageNum = ref(1);
const lastPage = ref(1);
const saving = ref(false);
const errors = ref({});
const profile = reactive({ name: auth.user?.name, email: auth.user?.email, phone: auth.user?.phone, current_password: '', password: '', password_confirmation: '' });

async function loadOrders() {
  loading.value = true;
  try {
    const { data } = await api.get('/account/orders', { params: { page: pageNum.value } });
    orders.value = data.data;
    lastPage.value = data.last_page;
  } finally { loading.value = false; }
}

async function saveProfile() {
  saving.value = true; errors.value = {};
  try {
    auth.user = (await api.put('/me', profile)).data;
    Object.assign(profile, { current_password: '', password: '', password_confirmation: '' });
    toast('Datos actualizados');
  } catch (e) { errors.value = fieldErrors(e); toast(errorMessage(e), 'error'); } finally { saving.value = false; }
}

async function logout() {
  await auth.logout();
  router.push('/');
}

onMounted(loadOrders);
</script>

<style scoped>
.stack { width: 52px; margin-right: -14px; border: 2px solid rgb(var(--v-theme-surface)); border-radius: 12px; position: relative; }
</style>
