<template>
  <div>
    <!-- Hero -->
    <section class="hero">
      <div class="hero-stripes" />
      <div class="store-container position-relative">
        <v-row align="center" class="py-10 py-md-16">
          <v-col cols="12" md="6">
            <v-chip color="accent" variant="flat" class="mb-5 font-weight-bold text-black" prepend-icon="mdi-lightning-bolt">Nueva temporada</v-chip>
            <h1 class="display hero-title">{{ shop.settings.hero_title || 'Supera tus límites' }}</h1>
            <p class="hero-sub mt-5 mb-8">{{ shop.settings.hero_subtitle }}</p>
            <div class="d-flex flex-wrap gap-3">
              <v-btn size="x-large" color="primary" variant="flat" append-icon="mdi-arrow-right" :to="{ name: 'catalog' }">Comprar ahora</v-btn>
              <v-btn size="x-large" variant="outlined" color="white" prepend-icon="mdi-fire" :to="{ name: 'catalog', query: { sale: 1 } }">Ver ofertas</v-btn>
            </div>
          </v-col>
          <v-col cols="12" md="6" class="d-none d-md-block">
            <div v-if="heroProducts.length" class="hero-collage">
              <router-link v-for="(p, i) in heroProducts" :key="p.id" :to="{ name: 'product', params: { slug: p.slug } }" :class="`hc hc-${i}`">
                <ProductImage :product="p" :icon-size="i === 0 ? 140 : 72" rounded="18px" ratio="1" />
                <div class="hc-tag">
                  <div class="text-caption text-truncate">{{ p.name }}</div>
                  <div class="font-weight-bold money">{{ money(p.price, true) }}</div>
                </div>
              </router-link>
            </div>
          </v-col>
        </v-row>
      </div>
    </section>

    <!-- Beneficios -->
    <section class="store-container">
      <div class="perks">
        <div v-for="b in perks" :key="b.title" class="perk">
          <v-avatar color="primary" variant="tonal" rounded="lg" size="44"><v-icon :icon="b.icon" /></v-avatar>
          <div>
            <div class="font-weight-bold text-body-2">{{ b.title }}</div>
            <div class="text-caption text-medium-emphasis">{{ b.text }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Categorías -->
    <section class="store-container mt-12">
      <div class="d-flex align-end mb-5">
        <h2 class="section-title">Compra por categoría</h2>
        <v-spacer />
        <v-btn variant="text" append-icon="mdi-arrow-right" :to="{ name: 'catalog' }">Ver todo</v-btn>
      </div>
      <div class="cats">
        <router-link v-for="c in shop.categories" :key="c.id" :to="{ name: 'category', params: { slug: c.slug } }" class="cat hover-lift"
          :style="{ '--c': c.color }">
          <v-icon :icon="c.icon" size="44" color="white" class="cat-icon" />
          <div class="cat-name">{{ c.name }}</div>
          <div class="cat-count">{{ c.products_count }} productos</div>
        </router-link>
      </div>
    </section>

    <!-- Destacados -->
    <ProductRow class="mt-14" title="Destacados" subtitle="Lo que más recomendamos esta temporada" :items="data?.featured" :loading="loading"
      :to="{ name: 'catalog' }" />

    <!-- Banner de ofertas -->
    <section class="store-container mt-14">
      <div class="promo">
        <div class="promo-stripes" />
        <div class="position-relative">
          <div class="text-overline text-accent font-weight-bold">Ofertas de temporada</div>
          <div class="display promo-title">Hasta {{ maxDiscount }}% de descuento</div>
          <p class="mt-3 mb-6" style="opacity: .8; max-width: 460px">Calzado, ropa y equipo con precio especial por tiempo limitado. ¡Aprovecha antes de que se agoten!</p>
          <v-btn color="accent" variant="flat" size="large" class="text-black" append-icon="mdi-arrow-right" :to="{ name: 'catalog', query: { sale: 1 } }">Comprar ofertas</v-btn>
        </div>
        <div class="promo-items d-none d-md-flex">
          <router-link v-for="p in (data?.sale || []).slice(0, 3)" :key="p.id" :to="{ name: 'product', params: { slug: p.slug } }" class="promo-item">
            <ProductImage :product="p" :icon-size="56" rounded="14px" :show-brand="false" />
            <span class="promo-pct">-{{ discountPct(p) }}%</span>
          </router-link>
        </div>
      </div>
    </section>

    <ProductRow class="mt-14" title="Lo más vendido" subtitle="Los favoritos de nuestros clientes" :items="data?.best" :loading="loading"
      :to="{ name: 'catalog', query: { sort: 'popular' } }" />

    <ProductRow class="mt-14" title="Novedades" subtitle="Recién llegados a la tienda" :items="data?.new" :loading="loading"
      :to="{ name: 'catalog', query: { sort: 'newest' } }" />

    <!-- Marcas -->
    <section v-if="shop.brands.length" class="store-container mt-14">
      <h2 class="section-title mb-5">Nuestras marcas</h2>
      <div class="brands">
        <router-link v-for="b in shop.brands" :key="b.id" :to="{ name: 'catalog', query: { brands: b.slug } }" class="brand">{{ b.name }}</router-link>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/api';
import { useShopStore } from '@/stores/shop';
import ProductImage from '@/components/ProductImage.vue';
import ProductRow from '@/components/store/ProductRow.vue';
import { discountPct, money } from '@/utils/format';

const shop = useShopStore();
const data = ref(null);
const loading = ref(true);

const heroProducts = computed(() => (data.value?.featured || []).slice(0, 3));
const maxDiscount = computed(() => Math.max(10, ...(data.value?.sale || []).map(discountPct)));
const perks = computed(() => [
  { icon: 'mdi-truck-fast-outline', title: 'Envío gratis', text: `En compras desde ${money(shop.freeShippingFrom, true)}` },
  { icon: 'mdi-swap-horizontal', title: 'Cambios sin costo', text: 'Tienes 30 días para cambiar tu talla' },
  { icon: 'mdi-shield-check-outline', title: 'Pago seguro', text: 'Tarjeta, transferencia o contra entrega' },
  { icon: 'mdi-headset', title: 'Te asesoramos', text: shop.settings.phone || 'Escríbenos cuando quieras' },
]);

onMounted(async () => {
  try { data.value = (await api.get('/store/home')).data; } finally { loading.value = false; }
});
</script>

<style scoped>
.hero { position: relative; overflow: hidden; background: rgb(var(--v-theme-ink)); color: #fff; }
.hero::after { content: ''; position: absolute; right: -10%; top: -30%; width: 60%; height: 160%; background: radial-gradient(circle, rgba(255, 90, 31, .35), transparent 60%); pointer-events: none; }
.hero-stripes, .promo-stripes {
  position: absolute; inset: 0; opacity: .06; pointer-events: none;
  background: repeating-linear-gradient(-60deg, #fff 0 2px, transparent 2px 26px);
}
.hero-title { font-size: clamp(3rem, 8vw, 6.2rem); }
.hero-sub { font-size: 1.15rem; max-width: 520px; color: rgba(255, 255, 255, .78); }
.hero-collage { position: relative; height: 460px; }
.hc { position: absolute; display: block; text-decoration: none; color: inherit; transition: transform .25s ease; }
.hc:hover { transform: translateY(-6px) rotate(0deg) !important; }
.hc-0 { width: 58%; left: 18%; top: 6%; transform: rotate(-3deg); z-index: 2; }
.hc-1 { width: 34%; left: 0; bottom: 0; transform: rotate(4deg); z-index: 3; }
.hc-2 { width: 34%; right: 0; top: 0; transform: rotate(5deg); z-index: 1; }
.hc :deep(.pimg) { box-shadow: 0 30px 60px -20px rgba(0, 0, 0, .6); }
.hc-2 .hc-tag { display: none; }
.hc-0 .hc-tag { left: auto; max-width: 62%; }
.hc-tag { position: absolute; left: 10px; right: 10px; bottom: 10px; background: rgba(255, 255, 255, .95); color: #111; border-radius: 10px; padding: 6px 10px; }
.perks { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: -28px; position: relative; z-index: 2; }
.perk { display: flex; align-items: center; gap: 12px; padding: 16px; background: rgb(var(--v-theme-surface)); border-radius: 14px; box-shadow: 0 10px 30px -18px rgba(0, 0, 0, .35); }
@media (max-width: 960px) { .perks { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 520px) { .perks { grid-template-columns: 1fr; } }
.cats { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px; }
.cat {
  position: relative; overflow: hidden; border-radius: 16px; padding: 18px; min-height: 150px; text-decoration: none; color: #fff; display: flex; flex-direction: column; justify-content: flex-end;
  background: linear-gradient(150deg, var(--c), color-mix(in srgb, var(--c) 55%, #000));
}
.cat-icon { position: absolute; right: 12px; top: 12px; opacity: .9; transform: rotate(-10deg); }
.cat-name { font-family: 'Barlow Condensed', sans-serif; font-weight: 800; font-size: 1.5rem; text-transform: uppercase; line-height: 1; }
.cat-count { font-size: .78rem; opacity: .85; margin-top: 4px; }
.promo { position: relative; overflow: hidden; border-radius: 20px; background: linear-gradient(120deg, rgb(var(--v-theme-ink)) 40%, #2a1208); color: #fff; padding: 40px; display: flex; align-items: center; gap: 24px; }
.promo-title { font-size: clamp(2.2rem, 5vw, 3.6rem); }
.promo-items { margin-left: auto; gap: 14px; position: relative; }
.promo-item { width: 150px; position: relative; display: block; transition: transform .2s; }
.promo-item:hover { transform: translateY(-4px); }
.promo-item:nth-child(2) { margin-top: 40px; }
.promo-pct { position: absolute; top: 8px; left: 8px; background: rgb(var(--v-theme-primary)); color: #fff; font-weight: 800; font-size: .8rem; padding: 2px 8px; border-radius: 6px; }
.brands { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; }
.brand {
  display: flex; align-items: center; justify-content: center; height: 76px; border-radius: 14px; text-decoration: none;
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity)); background: rgb(var(--v-theme-surface)); color: rgb(var(--v-theme-on-surface));
  font-family: 'Barlow Condensed', sans-serif; font-weight: 800; font-size: 1.4rem; text-transform: uppercase; letter-spacing: .06em; opacity: .8; transition: all .2s;
}
.brand:hover { opacity: 1; border-color: rgb(var(--v-theme-primary)); color: rgb(var(--v-theme-primary)); }
</style>
