<template>
  <v-app>
    <router-view />

    <v-snackbar v-model="notify.show" :color="notify.color" :timeout="notify.timeout" location="bottom center" max-width="560">
      {{ notify.text }}
      <template #actions>
        <v-btn v-for="a in notify.actions" :key="a.label" variant="text" class="font-weight-bold" :prepend-icon="a.icon"
          @click="notify.show = false; a.onClick()">{{ a.label }}</v-btn>
        <v-btn icon="mdi-close" variant="text" size="small" @click="notify.show = false" />
      </template>
    </v-snackbar>

    <v-dialog :model-value="ui.confirm.show" max-width="420" @update:model-value="ui.answer(false)">
      <v-card>
        <v-card-title class="text-h6 pt-5 px-6 text-wrap">{{ ui.confirm.title }}</v-card-title>
        <v-card-text class="px-6">{{ ui.confirm.text }}</v-card-text>
        <v-card-actions class="px-6 pb-4">
          <v-spacer />
          <v-btn variant="text" @click="ui.answer(false)">Cancelar</v-btn>
          <v-btn :color="ui.confirm.color" variant="flat" @click="ui.answer(true)">{{ ui.confirm.okText }}</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-app>
</template>

<script setup>
import { onMounted } from 'vue';
import { notify } from '@/api';
import { useUiStore } from '@/stores/ui';
import { useShopStore } from '@/stores/shop';

const ui = useUiStore();
const shop = useShopStore();

onMounted(() => shop.load().catch(() => {}));
</script>
