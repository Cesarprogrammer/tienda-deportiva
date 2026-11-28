<template>
  <div class="store-container pt-4">
    <div v-if="loading" class="py-6">
      <v-row><v-col cols="12" md="7"><v-skeleton-loader type="image" height="520" /></v-col><v-col cols="12" md="5"><v-skeleton-loader type="article, actions" /></v-col></v-row>
    </div>

    <div v-else-if="!product" class="text-center py-16">
      <v-icon icon="mdi-emoticon-sad-outline" size="64" class="mb-3" />
      <div class="text-h6 font-weight-bold">Este producto ya no está disponible</div>
      <v-btn color="primary" variant="flat" class="mt-4" :to="{ name: 'catalog' }">Ir a la tienda</v-btn>
    </div>

    <template v-else>
      <v-breadcrumbs :items="crumbs" class="pa-0 mb-4 text-body-2" density="compact" />
      <v-row>
        <!-- Galería -->
        <v-col cols="12" md="7">
          <div class="gallery">
            <div v-if="images.length > 1" class="thumbs no-scrollbar">
              <button v-for="(img, i) in images" :key="img.id" type="button" class="thumb" :class="{ on: i === current }" @click="current = i">
                <ProductImage :product="product" :index="i" :icon-size="24" rounded="8px" :show-brand="false" />
              </button>
            </div>
            <div class="main-img">
              <ProductImage :product="product" :index="current" :icon-size="180" rounded="18px" ratio="1">
                <span v-if="pct" class="sale-tag">-{{ pct }}%</span>
                <template v-if="images.length > 1">
                  <v-btn class="nav nav-l" icon="mdi-chevron-left" size="small" @click="current = (current - 1 + images.length) % images.length" />
                  <v-btn class="nav nav-r" icon="mdi-chevron-right" size="small" @click="current = (current + 1) % images.length" />
                </template>
              </ProductImage>
              <!-- Atribución que piden las licencias Creative Commons -->
              <div v-if="images[current]?.credit" class="text-caption text-medium-emphasis mt-2 text-right">
                Foto:
                <a v-if="images[current].credit_url" :href="images[current].credit_url" target="_blank" rel="noopener noreferrer" class="text-medium-emphasis">{{ images[current].credit }}</a>
                <span v-else>{{ images[current].credit }}</span>
              </div>
            </div>
          </div>
        </v-col>

        <!-- Información y compra -->
        <v-col cols="12" md="5">
          <div class="buybox">
            <div class="d-flex align-center gap-2 mb-2">
              <router-link v-if="product.brand" :to="{ name: 'catalog', query: { brands: product.brand.slug } }" class="brand-link">{{ product.brand.name }}</router-link>
              <v-chip v-if="product.sport" size="small" variant="tonal">{{ product.sport }}</v-chip>
              <v-chip size="small" variant="tonal">{{ GENDERS[product.gender] }}</v-chip>
            </div>
            <h1 class="text-h4 font-weight-bold" style="line-height: 1.15">{{ product.name }}</h1>

            <div class="d-flex align-center flex-wrap gap-3 mt-4">
              <span class="text-h4 font-weight-bold money" :class="{ 'text-primary': pct }">{{ money(product.price) }}</span>
              <template v-if="pct">
                <span class="text-h6 text-medium-emphasis text-decoration-line-through money">{{ money(product.compare_price) }}</span>
                <v-chip color="primary" variant="flat" size="small" class="font-weight-bold">Ahorras {{ money(product.compare_price - product.price, true) }}</v-chip>
              </template>
            </div>
            <div class="text-body-2 text-medium-emphasis mt-1">IVA incluido · {{ product.price >= shop.freeShippingFrom ? 'Envío gratis' : `Envío gratis desde ${money(shop.freeShippingFrom, true)}` }}</div>

            <!-- Color -->
            <div v-if="colors.length > 1 || (colors.length === 1 && colors[0])" class="mt-6">
              <div class="opt-title">Color: <strong>{{ color || 'Elige uno' }}</strong></div>
              <div class="d-flex flex-wrap gap-2">
                <v-chip v-for="c in colors" :key="c" :variant="color === c ? 'flat' : 'outlined'" :color="color === c ? 'secondary' : undefined"
                  size="large" :disabled="!colorHasStock(c)" @click="pickColor(c)">{{ c }}</v-chip>
              </div>
            </div>

            <!-- Talla -->
            <div v-if="sizes.length" class="mt-6">
              <div class="d-flex align-center">
                <div class="opt-title">Talla: <strong>{{ size || 'Elige una' }}</strong></div>
                <v-spacer />
                <v-btn variant="text" size="small" prepend-icon="mdi-ruler" @click="guide = true">Guía de tallas</v-btn>
              </div>
              <div class="sizes" :class="{ shake: needSize }">
                <button v-for="s in sizes" :key="s.size" type="button" class="size" :class="{ on: size === s.size, out: s.stock <= 0 }"
                  :disabled="s.stock <= 0" :title="s.stock <= 0 ? 'Agotada' : ''" @click="size = s.size; needSize = false">{{ s.size }}</button>
              </div>
              <div v-if="needSize" class="text-caption text-error mt-2">Elige tu talla para agregar al carrito</div>
            </div>

            <!-- Existencia -->
            <div class="mt-5 text-body-2">
              <span v-if="!totalStock" class="text-error font-weight-medium"><v-icon icon="mdi-close-circle" size="18" class="mr-1" />Agotado</span>
              <span v-else-if="variant && variant.stock <= 3" class="text-warning font-weight-medium"><v-icon icon="mdi-fire" size="18" class="mr-1" />¡Solo quedan {{ variant.stock }}!</span>
              <span v-else-if="variant" class="text-success font-weight-medium"><v-icon icon="mdi-check-circle" size="18" class="mr-1" />Disponible</span>
            </div>

            <!-- Cantidad y botones -->
            <div class="d-flex align-center gap-3 mt-4">
              <div class="qty">
                <v-btn icon="mdi-minus" variant="text" size="small" :disabled="qty <= 1" @click="qty--" />
                <span class="font-weight-bold" style="min-width: 28px; text-align: center">{{ qty }}</span>
                <v-btn icon="mdi-plus" variant="text" size="small" :disabled="qty >= maxQty" @click="qty++" />
              </div>
              <v-btn class="flex-grow-1" size="x-large" color="primary" variant="flat" prepend-icon="mdi-shopping-outline" :disabled="!totalStock" @click="addToCart">
                {{ totalStock ? 'Agregar al carrito' : 'Agotado' }}
              </v-btn>
              <v-btn :icon="fav ? 'mdi-heart' : 'mdi-heart-outline'" :color="fav ? 'primary' : undefined" variant="outlined" size="large"
                :title="fav ? 'Quitar de favoritos' : 'Agregar a favoritos'" @click="favs.toggle(product.slug)" />
            </div>

            <div class="perks mt-6">
              <div><v-icon icon="mdi-truck-fast-outline" class="mr-2" />Envío de 2 a 5 días hábiles</div>
              <div><v-icon icon="mdi-swap-horizontal" class="mr-2" />Cambio de talla gratis en 30 días</div>
              <div><v-icon icon="mdi-shield-check-outline" class="mr-2" />Compra 100% segura</div>
            </div>

            <v-expansion-panels class="mt-6" variant="accordion" :model-value="[0]" multiple>
              <v-expansion-panel title="Descripción" elevation="0">
                <v-expansion-panel-text><div style="white-space: pre-line" class="text-body-2">{{ product.description || 'Sin descripción.' }}</div></v-expansion-panel-text>
              </v-expansion-panel>
              <v-expansion-panel title="Detalles" elevation="0">
                <v-expansion-panel-text>
                  <div class="text-body-2">
                    <div v-if="product.sku"><strong>SKU:</strong> {{ product.sku }}</div>
                    <div><strong>Categoría:</strong> {{ product.category?.name }}</div>
                    <div v-if="product.brand"><strong>Marca:</strong> {{ product.brand.name }}</div>
                    <div v-if="product.sport"><strong>Deporte:</strong> {{ product.sport }}</div>
                    <div><strong>Para:</strong> {{ GENDERS[product.gender] }}</div>
                  </div>
                </v-expansion-panel-text>
              </v-expansion-panel>
            </v-expansion-panels>
          </div>
        </v-col>
      </v-row>

      <ProductRow v-if="related.length" class="mt-16 px-0" title="También te puede gustar" :items="related" :to="{ name: 'category', params: { slug: product.category.slug } }" />
    </template>

    <!-- Guía de tallas -->
    <v-dialog v-model="guide" max-width="520">
      <v-card>
        <v-card-title class="pt-5 px-6 d-flex align-center">Guía de tallas<v-spacer /><v-btn icon="mdi-close" variant="text" size="small" @click="guide = false" /></v-card-title>
        <v-card-text class="px-6">
          <v-table density="compact">
            <thead><tr><th>Talla</th><th>Pecho (cm)</th><th>Cintura (cm)</th><th>Pie (cm)</th></tr></thead>
            <tbody>
              <tr><td>CH</td><td>86–91</td><td>71–76</td><td>22–23</td></tr>
              <tr><td>M</td><td>96–101</td><td>81–86</td><td>24–25</td></tr>
              <tr><td>G</td><td>106–111</td><td>91–96</td><td>26–27</td></tr>
              <tr><td>XG</td><td>116–121</td><td>101–106</td><td>28–29</td></tr>
            </tbody>
          </v-table>
          <div class="text-caption text-medium-emphasis mt-3">En calzado la talla equivale al largo del pie en centímetros (talla mexicana). Si estás entre dos tallas, elige la mayor.</div>
        </v-card-text>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { toast } from '@/api';
import { useCartStore } from '@/stores/cart';
import { useFavoritesStore } from '@/stores/favorites';
import { useShopStore } from '@/stores/shop';
import ProductImage from '@/components/ProductImage.vue';
import ProductRow from '@/components/store/ProductRow.vue';
import { GENDERS, discountPct, money } from '@/utils/format';

const route = useRoute();
const router = useRouter();
const cart = useCartStore();
const favs = useFavoritesStore();
const shop = useShopStore();

const product = ref(null);
const related = ref([]);
const loading = ref(true);
const current = ref(0);
const color = ref(null);
const size = ref(null);
const qty = ref(1);
const needSize = ref(false);
const guide = ref(false);

const images = computed(() => product.value?.images?.length ? product.value.images : [{ id: 0 }]);
const pct = computed(() => discountPct(product.value));
const fav = computed(() => favs.has(product.value?.slug));
const variants = computed(() => product.value?.variants || []);
const colors = computed(() => [...new Set(variants.value.map((v) => v.color))]);
const totalStock = computed(() => variants.value.reduce((a, v) => a + v.stock, 0));
const hasSizes = computed(() => variants.value.some((v) => v.size));

/** Tallas del color elegido (o todas si no hay colores), con su existencia. */
const sizes = computed(() => {
  if (!hasSizes.value) return [];
  return variants.value.filter((v) => v.color === color.value).map((v) => ({ size: v.size, stock: v.stock }));
});
const variant = computed(() => variants.value.find((v) => v.color === color.value && (hasSizes.value ? v.size === size.value : true)) || null);
const maxQty = computed(() => Math.max(1, Math.min(10, variant.value?.stock || 10)));
watch(maxQty, (m) => { if (qty.value > m) qty.value = m; });

const crumbs = computed(() => [
  { title: 'Inicio', to: '/' },
  { title: product.value?.category?.name, to: { name: 'category', params: { slug: product.value?.category?.slug } } },
  { title: product.value?.name, disabled: true },
]);

const colorHasStock = (c) => variants.value.some((v) => v.color === c && v.stock > 0);
function pickColor(c) {
  color.value = c;
  // Si la talla elegida no existe en ese color se limpia
  if (size.value && !sizes.value.some((s) => s.size === size.value && s.stock > 0)) size.value = null;
}

function addToCart() {
  if (hasSizes.value && !size.value) { needSize.value = true; return; }
  const v = variant.value;
  if (!v || v.stock <= 0) { toast('Esa combinación está agotada', 'warning'); return; }
  const inCart = cart.items.find((i) => i.variant_id === v.id)?.qty || 0;
  if (inCart + qty.value > v.stock) { toast(`Solo hay ${v.stock} disponibles y ya tienes ${inCart} en el carrito`, 'warning'); return; }
  cart.add(product.value, v, qty.value);
  toast(`Agregaste ${product.value.name} (${v.label})`, 'success', [{ label: 'Ver carrito', onClick: () => { cart.drawer = true; } }]);
  cart.drawer = true;
}

onMounted(async () => {
  try {
    const { data } = await api.get(`/store/products/${route.params.slug}`);
    product.value = data.product;
    related.value = data.related;
    document.title = `${data.product.name} · ${shop.storeName}`;
    // Primer color con existencia
    color.value = colors.value.find(colorHasStock) ?? colors.value[0] ?? null;
    // Si solo hay una talla disponible, se preselecciona
    const avail = sizes.value.filter((s) => s.stock > 0);
    if (avail.length === 1) size.value = avail[0].size;
  } catch (e) {
    if (e.response?.status !== 404) router.replace({ name: 'catalog' });
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
.gallery { display: flex; gap: 12px; position: sticky; top: 90px; }
.thumbs { display: flex; flex-direction: column; gap: 10px; width: 76px; flex: 0 0 76px; max-height: 620px; overflow-y: auto; }
.thumb { border: 2px solid transparent; border-radius: 10px; padding: 0; background: none; cursor: pointer; opacity: .7; transition: all .15s; }
.thumb.on, .thumb:hover { border-color: rgb(var(--v-theme-primary)); opacity: 1; }
.main-img { flex: 1; min-width: 0; }
.sale-tag { position: absolute; top: 16px; left: 16px; background: rgb(var(--v-theme-primary)); color: #fff; font-weight: 800; padding: 4px 12px; border-radius: 8px; }
.nav { position: absolute !important; top: 50%; transform: translateY(-50%); background: rgba(255, 255, 255, .9) !important; color: #111 !important; }
.nav-l { left: 12px; } .nav-r { right: 12px; }
@media (max-width: 960px) {
  .gallery { flex-direction: column-reverse; position: static; }
  .thumbs { flex-direction: row; width: auto; flex: none; }
  .thumb { width: 64px; flex: 0 0 64px; }
}
.brand-link { font-weight: 800; text-transform: uppercase; letter-spacing: .08em; font-size: .85rem; color: rgb(var(--v-theme-primary)); text-decoration: none; }
.opt-title { font-size: .9rem; margin-bottom: 10px; }
.sizes { display: grid; grid-template-columns: repeat(auto-fill, minmax(64px, 1fr)); gap: 8px; }
.size { border: 1px solid rgba(var(--v-border-color), .3); border-radius: 10px; padding: 12px 0; font-weight: 600; background: transparent; color: inherit; cursor: pointer; transition: all .12s; }
.size:hover:not(:disabled) { border-color: rgb(var(--v-theme-on-surface)); }
.size.on { background: rgb(var(--v-theme-on-surface)); color: rgb(var(--v-theme-surface)); border-color: rgb(var(--v-theme-on-surface)); }
.size.out { opacity: .35; text-decoration: line-through; cursor: not-allowed; }
.shake { animation: shake .35s; }
@keyframes shake { 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }
.qty { display: inline-flex; align-items: center; border: 1px solid rgba(var(--v-border-color), .3); border-radius: 999px; height: 52px; padding: 0 4px; }
.perks { display: grid; gap: 10px; font-size: .9rem; padding: 16px; border-radius: 12px; background: rgba(var(--v-theme-on-surface), .04); }
</style>
