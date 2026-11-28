<template>
  <div>
    <div class="page-header">
      <h1>Usuarios del panel</h1>
      <v-btn color="primary" prepend-icon="mdi-account-plus" size="large" @click="openDialog()">Nuevo usuario</v-btn>
    </div>

    <v-alert variant="tonal" color="info" density="compact" class="mb-4" icon="mdi-shield-account-outline">
      <strong>Administrador:</strong> acceso completo. <strong>Empleado:</strong> pedidos, productos, categorías, marcas, clientes y cupones (sin usuarios ni configuración).
    </v-alert>

    <v-row dense>
      <v-col v-for="u in items" :key="u.id" cols="12" sm="6" lg="4">
        <v-card class="pa-4 h-100" :class="{ 'opacity-60': !u.is_active }">
          <div class="d-flex align-center">
            <v-avatar :color="u.role === 'admin' ? 'primary' : 'secondary'" size="48" class="mr-3 font-weight-bold">{{ initials(u.name) }}</v-avatar>
            <div class="min-w-0 mr-auto">
              <div class="font-weight-bold text-truncate">{{ u.name }} <span v-if="u.id === auth.user?.id" class="text-caption text-medium-emphasis">(tú)</span></div>
              <div class="text-body-2 text-medium-emphasis text-truncate">{{ u.email }}</div>
            </div>
            <v-menu>
              <template #activator="{ props }"><v-btn v-bind="props" icon="mdi-dots-vertical" variant="text" size="small" /></template>
              <v-list density="compact">
                <v-list-item prepend-icon="mdi-pencil-outline" title="Editar" @click="openDialog(u)" />
                <v-list-item v-if="u.id !== auth.user?.id" prepend-icon="mdi-delete-outline" title="Eliminar" base-color="error" @click="remove(u)" />
              </v-list>
            </v-menu>
          </div>
          <div class="d-flex flex-wrap gap-2 mt-3">
            <v-chip :color="u.role === 'admin' ? 'primary' : undefined" variant="tonal" :prepend-icon="u.role === 'admin' ? 'mdi-shield-crown-outline' : 'mdi-account-outline'">
              {{ u.role === 'admin' ? 'Administrador' : 'Empleado' }}
            </v-chip>
            <v-chip v-if="!u.is_active" color="error" variant="tonal">Desactivado</v-chip>
            <v-chip v-if="u.phone" variant="text" prepend-icon="mdi-phone-outline">{{ u.phone }}</v-chip>
          </div>
        </v-card>
      </v-col>
    </v-row>

    <v-dialog v-model="dialog" max-width="480">
      <v-card>
        <v-card-title class="pt-5 px-6">{{ form.id ? 'Editar usuario' : 'Nuevo usuario' }}</v-card-title>
        <v-card-text class="px-6">
          <v-text-field v-model="form.name" label="Nombre *" :error-messages="errors.name" autofocus />
          <v-text-field v-model="form.email" type="email" label="Correo *" :error-messages="errors.email" />
          <v-text-field v-model="form.phone" label="Teléfono" :error-messages="errors.phone" />
          <v-select v-model="form.role" :items="roles" label="Rol *" :error-messages="errors.role" />
          <v-text-field v-model="form.password" :type="show ? 'text' : 'password'" :label="form.id ? 'Nueva contraseña (opcional)' : 'Contraseña *'"
            :hint="form.id ? 'Déjala vacía para no cambiarla' : 'Mínimo 8 caracteres'" persistent-hint :error-messages="errors.password"
            :append-inner-icon="show ? 'mdi-eye-off' : 'mdi-eye'" autocomplete="new-password" @click:append-inner="show = !show" />
          <v-switch v-model="form.is_active" label="Puede entrar al panel" color="success" class="mt-2" />
        </v-card-text>
        <v-card-actions class="px-6 pb-4">
          <v-spacer />
          <v-btn variant="text" @click="dialog = false">Cancelar</v-btn>
          <v-btn color="primary" variant="flat" :loading="saving" @click="save">Guardar</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api, { errorMessage, fieldErrors, toast } from '@/api';
import { useUiStore } from '@/stores/ui';
import { useAuthStore } from '@/stores/auth';

const ui = useUiStore();
const auth = useAuthStore();
const items = ref([]);
const dialog = ref(false);
const saving = ref(false);
const show = ref(false);
const errors = ref({});
const form = ref({});
const roles = [{ title: 'Administrador', value: 'admin' }, { title: 'Empleado', value: 'empleado' }];

const initials = (n) => n.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase();

async function load() {
  try {
    items.value = (await api.get('/admin/users')).data;
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

function openDialog(u = null) {
  errors.value = {};
  show.value = false;
  form.value = u
    ? { id: u.id, name: u.name, email: u.email, phone: u.phone, role: u.role, is_active: u.is_active, password: '' }
    : { name: '', email: '', phone: '', role: 'empleado', is_active: true, password: '' };
  dialog.value = true;
}

async function save() {
  saving.value = true;
  errors.value = {};
  try {
    const body = { ...form.value, password: form.value.password || null };
    if (form.value.id) await api.put(`/admin/users/${form.value.id}`, body);
    else await api.post('/admin/users', body);
    toast('Usuario guardado');
    dialog.value = false;
    load();
  } catch (e) {
    errors.value = fieldErrors(e);
    if (!Object.keys(errors.value).length) toast(errorMessage(e), 'error');
  } finally {
    saving.value = false;
  }
}

async function remove(u) {
  if (!(await ui.ask(`¿Eliminar a ${u.name}?`, 'Ya no podrá entrar al panel.', 'error', 'Eliminar'))) return;
  try {
    await api.delete(`/admin/users/${u.id}`);
    toast('Usuario eliminado');
    load();
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

onMounted(load);
</script>

<style scoped>
.opacity-60 { opacity: .6; }
</style>
