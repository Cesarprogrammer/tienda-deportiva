<template>
  <div>
    <div v-if="loadingProduct" class="d-flex justify-center pa-16"><v-progress-circular indeterminate color="primary" /></div>

    <template v-else>
      <div class="page-header">
        <v-btn icon="mdi-arrow-left" variant="text" to="/admin/productos" title="Volver a productos" />
        <h1>{{ isNew ? 'Nuevo producto' : form.name || 'Editar producto' }}</h1>
        <v-btn v-if="!isNew && product?.is_active" variant="text" prepend-icon="mdi-open-in-new" :href="`/producto/${product.slug}`" target="_blank">Ver en la tienda</v-btn>
      </div>

      <v-row>
        <v-col cols="12" lg="8">
          <!-- General -->
          <v-card class="pa-5 mb-4">
            <div class="section-head"><v-icon icon="mdi-information-outline" /> Información general</div>
            <v-text-field v-model="form.name" label="Nombre del producto *" :error-messages="errors.name" placeholder="Ej. Tenis Velox Air Run 3" />
            <v-row dense>
              <v-col cols="12" sm="6">
                <v-select v-model="form.category_id" :items="categories" item-title="name" item-value="id" label="Categoría *" :error-messages="errors.category_id">
                  <template #item="{ props, item }">
                    <v-list-item v-bind="props" :prepend-icon="item.raw.icon" :base-color="item.raw.is_active ? undefined : 'grey'" />
                  </template>
                </v-select>
              </v-col>
              <v-col cols="12" sm="6">
                <v-select v-model="form.brand_id" :items="brands" item-title="name" item-value="id" label="Marca" clearable :error-messages="errors.brand_id" />
              </v-col>
              <v-col cols="12" sm="6">
                <v-combobox v-model="form.sport" :items="sports" label="Deporte" clearable :error-messages="errors.sport" />
              </v-col>
              <v-col cols="12" sm="6">
                <v-select v-model="form.gender" :items="genderItems" label="Para *" :error-messages="errors.gender" />
              </v-col>
            </v-row>
            <v-textarea v-model="form.description" label="Descripción" :error-messages="errors.description" rows="5"
              hint="Usa líneas que empiecen con • para enlistar características" persistent-hint />
          </v-card>

          <!-- Variantes -->
          <v-card class="pa-5 mb-4">
            <div class="section-head">
              <v-icon icon="mdi-format-list-checks" /> Tallas, colores e inventario
              <v-spacer />
              <span class="text-body-2 text-medium-emphasis font-weight-regular">Total: <strong>{{ totalStock }}</strong> pzas</span>
            </div>

            <v-expansion-panels v-model="genPanel" class="mb-4" variant="accordion">
              <v-expansion-panel value="gen" elevation="0" class="border rounded-lg">
                <v-expansion-panel-title><v-icon icon="mdi-auto-fix" class="mr-2" color="primary" /> Generar tallas automáticamente</v-expansion-panel-title>
                <v-expansion-panel-text>
                  <div class="d-flex flex-wrap gap-2 mb-3">
                    <v-chip v-for="p in presets" :key="p.name" :color="gen.preset === p.name ? 'primary' : undefined" :variant="gen.preset === p.name ? 'flat' : 'outlined'"
                      @click="gen.preset = p.name">{{ p.name }}</v-chip>
                  </div>
                  <v-row dense>
                    <v-col cols="12" sm="7">
                      <v-combobox v-model="gen.colors" label="Colores (opcional)" multiple chips closable-chips hide-details
                        placeholder="Escribe y presiona Enter" />
                    </v-col>
                    <v-col cols="6" sm="2">
                      <v-text-field v-model.number="gen.stock" type="number" min="0" label="Existencia c/u" hide-details />
                    </v-col>
                    <v-col cols="6" sm="3" class="d-flex align-center">
                      <v-btn color="primary" variant="tonal" block prepend-icon="mdi-plus" @click="generate">Agregar {{ genCount }}</v-btn>
                    </v-col>
                  </v-row>
                </v-expansion-panel-text>
              </v-expansion-panel>
            </v-expansion-panels>

            <v-alert v-if="errors.variants" type="error" variant="tonal" density="compact" class="mb-3">{{ errors.variants }}</v-alert>

            <div class="variants">
              <div class="vrow vhead text-caption text-medium-emphasis font-weight-bold">
                <span>Talla</span><span>Color</span><span>SKU</span><span>Existencia</span><span />
              </div>
              <div v-for="(v, i) in form.variants" :key="v._key" class="vrow">
                <v-text-field v-model="v.size" density="compact" hide-details placeholder="Única" :error-messages="errors[`variants.${i}.size`]" />
                <v-text-field v-model="v.color" density="compact" hide-details placeholder="—" />
                <v-text-field v-model="v.sku" density="compact" hide-details placeholder="—" />
                <div class="d-flex align-center">
                  <v-btn icon="mdi-minus" size="x-small" variant="tonal" @click="v.stock = Math.max(0, (Number(v.stock) || 0) - 1)" />
                  <v-text-field v-model.number="v.stock" type="number" min="0" density="compact" hide-details class="mx-1 stock-input"
                    :error-messages="errors[`variants.${i}.stock`]" :base-color="Number(v.stock) === 0 ? 'error' : undefined" />
                  <v-btn icon="mdi-plus" size="x-small" variant="tonal" @click="v.stock = (Number(v.stock) || 0) + 1" />
                </div>
                <v-btn icon="mdi-close" size="small" variant="text" color="error" title="Quitar" :disabled="form.variants.length === 1" @click="form.variants.splice(i, 1)" />
              </div>
            </div>
            <v-btn variant="text" color="primary" prepend-icon="mdi-plus" class="mt-2" @click="addVariant()">Agregar variante</v-btn>
          </v-card>

          <!-- Imágenes -->
          <v-card class="pa-5 mb-4">
            <div class="section-head"><v-icon icon="mdi-image-multiple-outline" /> Fotos</div>
            <v-alert v-if="isNew" type="info" variant="tonal" density="compact" icon="mdi-information-outline">
              Guarda el producto primero y después podrás subir sus fotos.
            </v-alert>
            <template v-else>
              <div class="images-grid">
                <div v-for="(img, i) in images" :key="img.id" class="img-tile"
                  draggable="true" :class="{ dragging: dragIndex === i }"
                  @dragstart="dragIndex = i" @dragover.prevent @drop="drop(i)" @dragend="dragIndex = null">
                  <v-img :src="img.url" cover aspect-ratio="1" class="rounded-lg" />
                  <v-chip v-if="i === 0" size="x-small" color="primary" variant="flat" class="cover-chip">Portada</v-chip>
                  <div class="img-actions">
                    <v-btn icon="mdi-chevron-left" size="x-small" variant="flat" :disabled="i === 0" title="Mover a la izquierda" @click="move(i, -1)" />
                    <v-btn icon="mdi-chevron-right" size="x-small" variant="flat" :disabled="i === images.length - 1" title="Mover a la derecha" @click="move(i, 1)" />
                    <v-btn icon="mdi-delete" size="x-small" variant="flat" color="error" title="Eliminar foto" @click="removeImage(img)" />
                  </div>
                </div>
                <label class="img-tile upload-tile" :class="{ over: dropOver }"
                  @dragover.prevent="dropOver = true" @dragleave="dropOver = false" @drop.prevent="onDropFiles">
                  <input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden @change="onPick">
                  <v-progress-circular v-if="uploading" indeterminate color="primary" />
                  <template v-else>
                    <v-icon icon="mdi-cloud-upload-outline" size="34" color="primary" />
                    <div class="text-caption mt-1 text-center">Subir fotos<br><span class="text-medium-emphasis">JPG, PNG o WEBP · 4 MB</span></div>
                  </template>
                </label>
              </div>
              <div class="text-caption text-medium-emphasis mt-2">Arrastra las fotos para cambiar el orden. La primera es la portada.</div>
            </template>
          </v-card>
        </v-col>

        <v-col cols="12" lg="4">
          <div class="side-sticky">
            <!-- Precio -->
            <v-card class="pa-5 mb-4">
              <div class="section-head"><v-icon icon="mdi-cash" /> Precio</div>
              <v-text-field v-model="form.price" type="number" min="0" step="0.01" label="Precio de venta *" prefix="$" :error-messages="errors.price" />
              <v-text-field v-model="form.compare_price" type="number" min="0" step="0.01" label="Precio anterior (opcional)" prefix="$" clearable
                :error-messages="errors.compare_price" hint="Si es mayor al precio de venta, el producto se muestra en oferta" persistent-hint />
              <v-alert v-if="discount > 0" color="success" variant="tonal" density="compact" class="mt-3" icon="mdi-sale">
                En oferta: <strong>−{{ discount }}%</strong> (ahorro de {{ money(form.compare_price - form.price) }})
              </v-alert>
              <v-text-field v-model="form.sku" label="SKU / clave" class="mt-4" :error-messages="errors.sku" />
            </v-card>

            <!-- Visibilidad -->
            <v-card class="pa-5 mb-4">
              <div class="section-head"><v-icon icon="mdi-eye-outline" /> Visibilidad</div>
              <v-switch v-model="form.is_active" label="Visible en la tienda" color="success" />
              <v-switch v-model="form.is_featured" label="Destacado en la portada" color="warning" />
            </v-card>

            <!-- Vista previa -->
            <v-card class="pa-4 d-none d-lg-block">
              <div class="stat-label mb-3">Vista previa</div>
              <ProductImage :product="preview" ratio="1" />
              <div class="text-caption text-medium-emphasis mt-3">{{ brandName }}</div>
              <div class="font-weight-bold">{{ form.name || 'Nombre del producto' }}</div>
              <div class="d-flex align-center gap-2 mt-1">
                <span class="text-h6 font-weight-bold money">{{ money(form.price || 0) }}</span>
                <span v-if="discount > 0" class="text-decoration-line-through text-medium-emphasis money">{{ money(form.compare_price) }}</span>
                <v-chip v-if="discount > 0" color="primary" variant="flat" size="x-small">−{{ discount }}%</v-chip>
              </div>
            </v-card>
          </div>
        </v-col>
      </v-row>

      <!-- Barra de guardado -->
      <div class="save-bar">
        <div class="save-inner">
          <span class="text-body-2 text-medium-emphasis d-none d-sm-inline">{{ dirty ? 'Tienes cambios sin guardar' : 'Sin cambios' }}</span>
          <v-spacer />
          <v-btn variant="text" to="/admin/productos">Cancelar</v-btn>
          <v-btn color="primary" size="large" prepend-icon="mdi-content-save" :loading="saving" :disabled="!dirty && !isNew" @click="save">
            {{ isNew ? 'Crear producto' : 'Guardar cambios' }}
          </v-btn>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router';
import api, { errorMessage, fieldErrors, toast } from '@/api';
import { useUiStore } from '@/stores/ui';
import { money, GENDERS } from '@/utils/format';
import ProductImage from '@/components/ProductImage.vue';

const route = useRoute();
const router = useRouter();
const ui = useUiStore();

const isNew = computed(() => !route.params.id);
const product = ref(null);
const loadingProduct = ref(!isNew.value);
const saving = ref(false);
const errors = ref({});
const categories = ref([]);
const brands = ref([]);
const images = ref([]);
const uploading = ref(false);
const dragIndex = ref(null);
const dropOver = ref(false);
const genPanel = ref(null);
let keySeq = 0;

const sports = ['Running', 'Fútbol', 'Básquetbol', 'Entrenamiento', 'Yoga', 'Trail', 'Tenis', 'Pádel', 'Ciclismo', 'Natación', 'Voleibol', 'Box', 'Béisbol'];
const genderItems = Object.entries(GENDERS).map(([value, title]) => ({ value, title }));
const presets = [
  { name: 'Calzado adulto (22–29)', sizes: ['22', '23', '24', '25', '25.5', '26', '26.5', '27', '28', '29'] },
  { name: 'Calzado niños (16–22)', sizes: ['16', '17', '18', '19', '20', '21', '22'] },
  { name: 'Ropa (CH–XG)', sizes: ['CH', 'M', 'G', 'XG'] },
  { name: 'Ropa niños (4–14)', sizes: ['4', '6', '8', '10', '12', '14'] },
  { name: 'S / M / L', sizes: ['S', 'M', 'L'] },
  { name: 'Talla única', sizes: [null] },
];
const gen = reactive({ preset: presets[0].name, colors: [], stock: 5 });

const blank = () => ({
  name: '', category_id: null, brand_id: null, sport: null, gender: 'unisex', description: '', sku: '',
  price: '', compare_price: null, is_active: true, is_featured: false,
  variants: [newVariant()],
});
const form = reactive(blank());
const snapshot = ref('');
const dirty = computed(() => JSON.stringify(payload()) !== snapshot.value);

function newVariant(attrs = {}) {
  return { _key: ++keySeq, id: null, size: '', color: '', sku: '', stock: 0, ...attrs };
}
function addVariant() {
  form.variants.push(newVariant());
}

const genCount = computed(() => {
  const p = presets.find((x) => x.name === gen.preset);
  return p.sizes.length * Math.max(1, gen.colors.length);
});
function generate() {
  const p = presets.find((x) => x.name === gen.preset);
  const colors = gen.colors.length ? gen.colors : [null];
  // Si solo hay una fila vacía (formulario nuevo), se reemplaza
  if (form.variants.length === 1 && !form.variants[0].id && !form.variants[0].size && !form.variants[0].color && !Number(form.variants[0].stock)) {
    form.variants = [];
  }
  let added = 0;
  for (const color of colors) {
    for (const size of p.sizes) {
      const exists = form.variants.some((v) => (v.size || null) === size && (v.color || null) === color);
      if (!exists) { form.variants.push(newVariant({ size: size || '', color: color || '', stock: Number(gen.stock) || 0 })); added++; }
    }
  }
  toast(added ? `Se agregaron ${added} variantes` : 'Esas variantes ya existen', added ? 'success' : 'info');
  genPanel.value = null;
}

const totalStock = computed(() => form.variants.reduce((a, v) => a + (Number(v.stock) || 0), 0));
const discount = computed(() => {
  const p = Number(form.price), c = Number(form.compare_price);
  return c > p && p > 0 ? Math.round((1 - p / c) * 100) : 0;
});
const brandName = computed(() => brands.value.find((b) => b.id === form.brand_id)?.name || 'Sin marca');
const preview = computed(() => ({
  id: product.value?.id || 1,
  images: images.value,
  category: categories.value.find((c) => c.id === form.category_id) || null,
  brand: brands.value.find((b) => b.id === form.brand_id) || null,
}));

function payload() {
  return {
    name: form.name, category_id: form.category_id, brand_id: form.brand_id || null, sport: form.sport || null,
    gender: form.gender, description: form.description || null, sku: form.sku || null,
    price: form.price === '' ? null : Number(form.price),
    compare_price: form.compare_price === null || form.compare_price === '' ? null : Number(form.compare_price),
    is_active: form.is_active, is_featured: form.is_featured,
    variants: form.variants.map((v) => ({ id: v.id, size: v.size || null, color: v.color || null, sku: v.sku || null, stock: Number(v.stock) || 0 })),
  };
}

function fill(p) {
  product.value = p;
  Object.assign(form, {
    name: p.name, category_id: p.category_id, brand_id: p.brand_id, sport: p.sport, gender: p.gender, description: p.description || '',
    sku: p.sku || '', price: p.price, compare_price: p.compare_price, is_active: p.is_active, is_featured: p.is_featured,
    variants: p.variants.map((v) => newVariant({ id: v.id, size: v.size || '', color: v.color || '', sku: v.sku || '', stock: v.stock })),
  });
  images.value = p.images || [];
  snapshot.value = JSON.stringify(payload());
}

async function save() {
  errors.value = {};
  saving.value = true;
  try {
    if (isNew.value) {
      const { data } = await api.post('/admin/products', payload());
      snapshot.value = JSON.stringify(payload());
      toast('Producto creado. Ahora puedes agregar sus fotos.');
      router.replace(`/admin/productos/${data.id}`);
    } else {
      const { data } = await api.put(`/admin/products/${product.value.id}`, payload());
      fill(data);
      toast('Cambios guardados');
    }
  } catch (e) {
    errors.value = fieldErrors(e);
    // Un resumen de los errores de variantes arriba de la tabla
    const varErr = Object.keys(errors.value).find((k) => k.startsWith('variants.'));
    if (varErr && !errors.value.variants) errors.value.variants = errors.value[varErr];
    toast(errorMessage(e), 'error');
  } finally {
    saving.value = false;
  }
}

// ---- Imágenes ----
function onPick(e) {
  upload([...e.target.files]);
  e.target.value = '';
}
function onDropFiles(e) {
  dropOver.value = false;
  upload([...e.dataTransfer.files].filter((f) => f.type.startsWith('image/')));
}
async function upload(files) {
  if (!files.length) return;
  const fd = new FormData();
  files.forEach((f) => fd.append('images[]', f));
  uploading.value = true;
  try {
    images.value = (await api.post(`/admin/products/${product.value.id}/images`, fd)).data;
    toast(files.length === 1 ? 'Foto agregada' : `${files.length} fotos agregadas`);
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    uploading.value = false;
  }
}
async function saveOrder() {
  try {
    images.value = (await api.put(`/admin/products/${product.value.id}/images/order`, { ids: images.value.map((i) => i.id) })).data;
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}
function move(i, dir) {
  const arr = images.value;
  [arr[i], arr[i + dir]] = [arr[i + dir], arr[i]];
  saveOrder();
}
function drop(i) {
  if (dragIndex.value === null || dragIndex.value === i) return;
  const [m] = images.value.splice(dragIndex.value, 1);
  images.value.splice(i, 0, m);
  dragIndex.value = null;
  saveOrder();
}
async function removeImage(img) {
  if (!(await ui.ask('¿Eliminar esta foto?', 'Se borrará del producto.', 'error', 'Eliminar'))) return;
  try {
    await api.delete(`/admin/products/${product.value.id}/images/${img.id}`);
    images.value = images.value.filter((i) => i.id !== img.id);
  } catch (e) {
    toast(errorMessage(e), 'error');
  }
}

onBeforeRouteLeave(async () => {
  if (dirty.value && !saving.value && !(await ui.ask('¿Salir sin guardar?', 'Perderás los cambios que hiciste.', 'warning', 'Salir'))) return false;
});

onMounted(async () => {
  try {
    const [c, b, p] = await Promise.all([
      api.get('/admin/categories'),
      api.get('/admin/brands'),
      isNew.value ? null : api.get(`/admin/products/${route.params.id}`),
    ]);
    categories.value = c.data;
    brands.value = b.data;
    if (p) fill(p.data);
    else {
      form.category_id = categories.value[0]?.id ?? null;
      snapshot.value = JSON.stringify(payload());
    }
  } catch (e) {
    toast(errorMessage(e), 'error');
  } finally {
    loadingProduct.value = false;
  }
});
</script>

<style scoped>
.section-head { display: flex; align-items: center; gap: 8px; font-weight: 700; margin-bottom: 16px; }
.variants { display: flex; flex-direction: column; gap: 8px; }
.vrow { display: grid; grid-template-columns: 1fr 1.3fr 1.2fr 150px 36px; gap: 8px; align-items: center; }
.vhead { padding: 0 4px; }
@media (max-width: 700px) {
  .vrow { grid-template-columns: 1fr 1fr 36px; }
  .vrow > :nth-child(3) { display: none; }
  .vrow > :nth-child(4) { grid-column: 1 / 3; }
  .vhead > :nth-child(4), .vhead > :nth-child(5) { display: none; }
}
.stock-input :deep(input) { text-align: center; }
.images-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 12px; }
.img-tile { position: relative; aspect-ratio: 1; border-radius: 12px; cursor: grab; }
.img-tile.dragging { opacity: .4; }
.cover-chip { position: absolute; top: 6px; left: 6px; }
.img-actions { position: absolute; bottom: 6px; left: 0; right: 0; display: flex; justify-content: center; gap: 4px; opacity: 0; transition: opacity .15s; }
.img-tile:hover .img-actions { opacity: 1; }
@media (hover: none) { .img-actions { opacity: 1; } }
.upload-tile {
  display: flex; flex-direction: column; align-items: center; justify-content: center; cursor: pointer;
  border: 2px dashed rgba(var(--v-theme-primary), .45); background: rgba(var(--v-theme-primary), .04);
}
.upload-tile.over, .upload-tile:hover { background: rgba(var(--v-theme-primary), .1); }
.side-sticky { position: sticky; top: 80px; }
.save-bar { position: sticky; bottom: 12px; z-index: 5; margin-top: 8px; }
.save-inner {
  display: flex; align-items: center; gap: 8px; padding: 10px 16px; border-radius: 14px;
  background: rgb(var(--v-theme-surface)); border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  box-shadow: 0 10px 30px -12px rgba(0, 0, 0, .35);
}
</style>
