<template>
  <div>
    <div class="page-header">
      <h1>Configuración</h1>
      <v-btn color="primary" size="large" prepend-icon="mdi-content-save" :loading="saving" :disabled="!form" @click="save">Guardar cambios</v-btn>
    </div>

    <div v-if="!form" class="d-flex justify-center pa-16"><v-progress-circular indeterminate color="primary" /></div>

    <v-row v-else>
      <v-col cols="12" lg="7">
        <v-card class="pa-5 mb-4">
          <div class="section-head"><v-icon icon="mdi-storefront-outline" /> Tienda</div>
          <v-text-field v-model="form.store_name" label="Nombre de la tienda *" :error-messages="errors.store_name" />
          <v-text-field v-model="form.tagline" label="Eslogan" :error-messages="errors.tagline" />
          <v-row dense>
            <v-col cols="12" sm="6"><v-text-field v-model="form.email" label="Correo de contacto" prepend-inner-icon="mdi-email-outline" :error-messages="errors.email" /></v-col>
            <v-col cols="12" sm="6"><v-text-field v-model="form.phone" label="Teléfono" prepend-inner-icon="mdi-phone-outline" :error-messages="errors.phone" /></v-col>
            <v-col cols="12" sm="6"><v-text-field v-model="form.whatsapp" label="WhatsApp (solo números)" prepend-inner-icon="mdi-whatsapp" placeholder="5215512345678" :error-messages="errors.whatsapp" /></v-col>
            <v-col cols="12" sm="6"><v-text-field v-model="form.address" label="Dirección" prepend-inner-icon="mdi-map-marker-outline" :error-messages="errors.address" /></v-col>
          </v-row>
        </v-card>

        <v-card class="pa-5 mb-4">
          <div class="section-head"><v-icon icon="mdi-truck-outline" /> Envíos y pagos</div>
          <v-row dense>
            <v-col cols="12" sm="6"><v-text-field v-model="form.shipping_cost" type="number" min="0" prefix="$" label="Costo de envío *" :error-messages="errors.shipping_cost" /></v-col>
            <v-col cols="12" sm="6"><v-text-field v-model="form.free_shipping_from" type="number" min="0" prefix="$" label="Envío gratis desde *" :error-messages="errors.free_shipping_from" /></v-col>
          </v-row>
          <v-textarea v-model="form.bank_info" label="Datos para transferencia" rows="2" :error-messages="errors.bank_info"
            hint="Se muestran al cliente cuando elige pagar con transferencia" persistent-hint />
        </v-card>

        <v-card class="pa-5">
          <div class="section-head"><v-icon icon="mdi-home-outline" /> Portada</div>
          <v-text-field v-model="form.announcement" label="Barra de anuncio" prepend-inner-icon="mdi-bullhorn-outline" :error-messages="errors.announcement" counter="150" />
          <v-text-field v-model="form.hero_title" label="Título principal *" :error-messages="errors.hero_title" counter="80" />
          <v-textarea v-model="form.hero_subtitle" label="Subtítulo" rows="2" :error-messages="errors.hero_subtitle" counter="250" />
        </v-card>
      </v-col>

      <v-col cols="12" lg="5">
        <div class="side-sticky">
          <div class="stat-label mb-2">Vista previa de la portada</div>
          <v-card class="overflow-hidden" border="0">
            <div v-if="form.announcement" class="announce">{{ form.announcement }}</div>
            <div class="hero-preview">
              <div class="text-caption text-accent font-weight-bold text-uppercase mb-2" style="letter-spacing: .12em">{{ form.tagline }}</div>
              <div class="font-display text-white" style="font-size: 2.6rem">{{ form.hero_title }}</div>
              <p class="text-white mt-3 text-body-2" style="opacity: .75">{{ form.hero_subtitle }}</p>
              <v-btn color="primary" class="mt-4" append-icon="mdi-arrow-right">Comprar ahora</v-btn>
            </div>
          </v-card>
          <v-card class="pa-4 mt-4" variant="tonal" color="success">
            <div class="d-flex align-center">
              <v-icon icon="mdi-truck-check-outline" class="mr-3" />
              <div class="text-body-2">
                Envío de <strong>{{ money(form.shipping_cost || 0, true) }}</strong>; gratis en compras desde <strong>{{ money(form.free_shipping_from || 0, true) }}</strong>.
              </div>
            </div>
          </v-card>
        </div>
      </v-col>
    </v-row>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api, { errorMessage, fieldErrors, toast } from '@/api';
import { useShopStore } from '@/stores/shop';
import { money } from '@/utils/format';

const shop = useShopStore();
const form = ref(null);
const saving = ref(false);
const errors = ref({});

async function save() {
  saving.value = true;
  errors.value = {};
  try {
    form.value = (await api.put('/admin/settings', form.value)).data;
    toast('Configuración guardada');
    shop.load(true).catch(() => {});
  } catch (e) {
    errors.value = fieldErrors(e);
    toast(errorMessage(e), 'error');
  } finally {
    saving.value = false;
  }
}

onMounted(async () => {
  try {
    form.value = (await api.get('/admin/settings')).data;
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
});
</script>

<style scoped>
.section-head { display: flex; align-items: center; gap: 8px; font-weight: 700; margin-bottom: 16px; }
.side-sticky { position: sticky; top: 80px; }
.announce { background: rgb(var(--v-theme-accent)); color: #0B0F19; text-align: center; font-size: .78rem; font-weight: 600; padding: 6px 12px; }
.hero-preview {
  padding: 32px 28px; min-height: 260px;
  background: radial-gradient(circle at 85% 15%, rgba(255, 90, 31, .5), transparent 45%), linear-gradient(150deg, #0B0F19 0%, #1A2233 100%);
}
</style>
