<template>
  <div class="chart-box" :style="{ height }"><canvas ref="canvas" /></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useTheme } from 'vuetify';
import Chart from 'chart.js/auto';

/** Envoltura de Chart.js que se redibuja al cambiar datos o tema. `config` es una función (colors) => config. */
const props = defineProps({
  config: { type: Function, required: true },
  height: { type: String, default: '280px' },
});

const canvas = ref(null);
const theme = useTheme();
let chart = null;

function colors() {
  const c = theme.current.value.colors;
  const dark = theme.current.value.dark;
  return {
    primary: c.primary,
    text: dark ? 'rgba(255,255,255,.7)' : 'rgba(0,0,0,.6)',
    grid: dark ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.06)',
    surface: c.surface,
  };
}

function draw() {
  chart?.destroy();
  if (!canvas.value) return;
  const k = colors();
  Chart.defaults.color = k.text;
  Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
  chart = new Chart(canvas.value, props.config(k));
}

onMounted(draw);
watch(() => [props.config, theme.current.value.dark], draw);
onBeforeUnmount(() => chart?.destroy());
</script>
