<template>
  <div>
    <div class="page-header">
      <h1>Hola, {{ auth.firstName }} 👋</h1>
      <v-btn-toggle v-model="days" mandatory density="comfortable" variant="outlined" divided color="primary" rounded="lg">
        <v-btn :value="7">7 días</v-btn>
        <v-btn :value="30">30 días</v-btn>
        <v-btn :value="90">90 días</v-btn>
      </v-btn-toggle>
    </div>

    <div v-if="!data" class="d-flex justify-center pa-16"><v-progress-circular indeterminate color="primary" /></div>

    <template v-else>
      <!-- Accesos rápidos a lo que requiere acción -->
      <v-row dense class="mb-2">
        <v-col cols="12" sm="6">
          <v-card class="pa-4 d-flex align-center hover-lift" :to="{ name: 'admin-orders', query: { status: 'pendiente' } }" color="warning" variant="tonal">
            <v-avatar color="warning" size="46" class="mr-4"><v-icon icon="mdi-clock-outline" color="white" /></v-avatar>
            <div class="flex-grow-1">
              <div class="text-h5 font-weight-bold">{{ data.kpis.pending }}</div>
              <div class="text-body-2">Pedidos pendientes de pago</div>
            </div>
            <v-icon icon="mdi-chevron-right" />
          </v-card>
        </v-col>
        <v-col cols="12" sm="6">
          <v-card class="pa-4 d-flex align-center hover-lift" :to="{ name: 'admin-orders', query: { status: 'pagado' } }" color="info" variant="tonal">
            <v-avatar color="info" size="46" class="mr-4"><v-icon icon="mdi-truck-fast-outline" color="white" /></v-avatar>
            <div class="flex-grow-1">
              <div class="text-h5 font-weight-bold">{{ data.kpis.to_ship }}</div>
              <div class="text-body-2">Pagados listos para enviar</div>
            </div>
            <v-icon icon="mdi-chevron-right" />
          </v-card>
        </v-col>
      </v-row>

      <!-- KPIs -->
      <v-row dense>
        <v-col v-for="k in kpis" :key="k.label" cols="6" lg="3">
          <v-card class="pa-4 h-100">
            <div class="d-flex align-center justify-space-between mb-2">
              <span class="stat-label">{{ k.label }}</span>
              <v-avatar :color="k.color" variant="tonal" size="34" rounded="lg"><v-icon :icon="k.icon" size="20" /></v-avatar>
            </div>
            <div class="stat-value">{{ k.value }}</div>
            <div v-if="k.change !== undefined" class="text-caption mt-1">
              <span :class="k.change >= 0 ? 'text-success' : 'text-error'" class="font-weight-bold">
                <v-icon :icon="k.change >= 0 ? 'mdi-arrow-up' : 'mdi-arrow-down'" size="14" />{{ Math.abs(k.change) }}%
              </span>
              <span class="text-medium-emphasis"> vs. periodo anterior</span>
            </div>
            <div v-else class="text-caption text-medium-emphasis mt-1">{{ k.hint }}</div>
          </v-card>
        </v-col>
      </v-row>

      <v-row dense class="mt-1">
        <v-col cols="12" lg="8">
          <v-card class="pa-4 h-100">
            <div class="d-flex align-center mb-3">
              <div class="font-weight-bold">Ventas por día</div>
              <v-spacer />
              <span class="text-caption text-medium-emphasis">Hoy: <strong class="money">{{ money(data.kpis.today) }}</strong></span>
            </div>
            <ChartView :config="salesChart" height="300px" />
          </v-card>
        </v-col>
        <v-col cols="12" lg="4">
          <v-card class="pa-4 h-100">
            <div class="font-weight-bold mb-3">Ventas por categoría</div>
            <template v-if="data.by_category.length">
              <ChartView :config="categoryChart" height="200px" />
              <v-list density="compact" class="mt-2 pa-0">
                <v-list-item v-for="c in data.by_category" :key="c.name" class="px-0" min-height="30">
                  <template #prepend><span class="dot mr-3" :style="{ background: c.color }" /></template>
                  <v-list-item-title class="text-body-2">{{ c.name }}</v-list-item-title>
                  <template #append><span class="text-body-2 money font-weight-medium">{{ money(c.total, true) }}</span></template>
                </v-list-item>
              </v-list>
            </template>
            <div v-else class="text-medium-emphasis text-body-2 py-8 text-center">Sin ventas en el periodo</div>
          </v-card>
        </v-col>
      </v-row>

      <v-row dense class="mt-1">
        <v-col cols="12" md="6" lg="4">
          <v-card class="h-100">
            <v-card-title class="text-body-1 font-weight-bold pt-4">Más vendidos</v-card-title>
            <v-list density="comfortable">
              <v-list-item v-for="(p, i) in data.top_products" :key="p.product_id" :to="p.product_id ? `/admin/productos/${p.product_id}` : undefined">
                <template #prepend>
                  <v-avatar :color="i === 0 ? 'primary' : 'grey'" variant="tonal" size="32" class="font-weight-bold">{{ i + 1 }}</v-avatar>
                </template>
                <v-list-item-title class="text-body-2 font-weight-medium">{{ p.name }}</v-list-item-title>
                <v-list-item-subtitle>{{ p.qty }} piezas</v-list-item-subtitle>
                <template #append><span class="money text-body-2 font-weight-bold">{{ money(p.total, true) }}</span></template>
              </v-list-item>
              <div v-if="!data.top_products.length" class="text-medium-emphasis text-body-2 pa-4">Aún no hay ventas.</div>
            </v-list>
          </v-card>
        </v-col>

        <v-col cols="12" md="6" lg="4">
          <v-card class="h-100">
            <v-card-title class="text-body-1 font-weight-bold pt-4 d-flex align-center">
              Poco inventario
              <v-spacer />
              <v-btn size="small" variant="text" color="primary" :to="{ name: 'admin-products', query: { status: 'low' } }">Ver todo</v-btn>
            </v-card-title>
            <v-list density="comfortable">
              <v-list-item v-for="v in data.low_stock" :key="v.id" :to="`/admin/productos/${v.product_id}`">
                <v-list-item-title class="text-body-2 font-weight-medium">{{ v.product?.name }}</v-list-item-title>
                <v-list-item-subtitle>{{ v.label }}</v-list-item-subtitle>
                <template #append>
                  <v-chip :color="v.stock === 0 ? 'error' : 'warning'" variant="flat" class="font-weight-bold">
                    {{ v.stock === 0 ? 'Agotado' : `${v.stock} pzas` }}
                  </v-chip>
                </template>
              </v-list-item>
              <div v-if="!data.low_stock.length" class="text-medium-emphasis text-body-2 pa-4">
                <v-icon icon="mdi-check-circle" color="success" class="mr-1" /> Todo el inventario está bien.
              </div>
            </v-list>
          </v-card>
        </v-col>

        <v-col cols="12" lg="4">
          <v-card class="h-100">
            <v-card-title class="text-body-1 font-weight-bold pt-4 d-flex align-center">
              Pedidos recientes
              <v-spacer />
              <v-btn size="small" variant="text" color="primary" to="/admin/pedidos">Ver todos</v-btn>
            </v-card-title>
            <v-list density="comfortable">
              <v-list-item v-for="o in data.recent_orders" :key="o.id" :to="`/admin/pedidos/${o.id}`">
                <v-list-item-title class="text-body-2 font-weight-medium">{{ o.customer_name }}</v-list-item-title>
                <v-list-item-subtitle>{{ o.folio }} · {{ dateTime(o.created_at) }}</v-list-item-subtitle>
                <template #append>
                  <div class="text-right">
                    <div class="money text-body-2 font-weight-bold">{{ money(o.total) }}</div>
                    <v-chip :color="ORDER_STATUS[o.status]?.color" size="x-small" variant="tonal">{{ ORDER_STATUS[o.status]?.short }}</v-chip>
                  </div>
                </template>
              </v-list-item>
            </v-list>
          </v-card>
        </v-col>
      </v-row>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import api, { errorMessage, toast } from '@/api';
import { useAuthStore } from '@/stores/auth';
import { money, dateTime, ORDER_STATUS } from '@/utils/format';
import ChartView from '@/components/admin/ChartView.vue';

const auth = useAuthStore();
const days = ref(30);
const data = ref(null);

async function load() {
  try {
    data.value = (await api.get('/admin/dashboard', { params: { days: days.value } })).data;
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}
watch(days, load, { immediate: true });

function change(cur, prev) {
  cur = Number(cur); prev = Number(prev);
  if (!prev) return cur ? 100 : 0;
  return Math.round(((cur - prev) / prev) * 100);
}

const kpis = computed(() => {
  const k = data.value.kpis;
  return [
    { label: 'Ventas', value: money(k.sales, true), change: change(k.sales, k.sales_prev), icon: 'mdi-cash-multiple', color: 'primary' },
    { label: 'Pedidos', value: k.orders, change: change(k.orders, k.orders_prev), icon: 'mdi-shopping-outline', color: 'info' },
    { label: 'Ticket promedio', value: money(k.avg_ticket, true), hint: 'Por pedido pagado', icon: 'mdi-receipt-text-outline', color: 'success' },
    { label: 'Clientes nuevos', value: k.customers_new, hint: `Últimos ${days.value} días`, icon: 'mdi-account-plus-outline', color: 'warning' },
  ];
});

const salesChart = computed(() => {
  const series = data.value.series;
  return (c) => ({
    type: days.value > 30 ? 'line' : 'bar',
    data: {
      labels: series.map((s) => new Date(s.date + 'T12:00').toLocaleDateString('es-MX', { day: 'numeric', month: 'short' })),
      datasets: [{
        label: 'Ventas',
        data: series.map((s) => Number(s.total)),
        backgroundColor: c.primary + 'CC',
        borderColor: c.primary,
        borderRadius: 6,
        fill: true,
        tension: 0.35,
        pointRadius: 0,
      }],
    },
    options: {
      maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => money(ctx.parsed.y) } } },
      scales: {
        x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } },
        y: { grid: { color: c.grid }, border: { display: false }, ticks: { callback: (v) => money(v, true) } },
      },
    },
  });
});

const categoryChart = computed(() => {
  const cats = data.value.by_category;
  return (c) => ({
    type: 'doughnut',
    data: {
      labels: cats.map((x) => x.name),
      datasets: [{ data: cats.map((x) => Number(x.total)), backgroundColor: cats.map((x) => x.color), borderColor: c.surface, borderWidth: 2 }],
    },
    options: {
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => `${ctx.label}: ${money(ctx.parsed)}` } } },
    },
  });
});
</script>

<style scoped>
.dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; }
</style>
