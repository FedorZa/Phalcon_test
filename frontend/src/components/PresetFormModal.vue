<script setup>
import { computed, ref, watch } from 'vue'
import Multiselect from '@vueform/multiselect'
import { api } from '../api.js'
import { extractFieldErrors, formatPrice } from '../utils/format.js'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  preset: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close', 'saved'])

const name = ref('')
const price = ref('')
const products = ref([])
const selectedProducts = ref([])
const loadingProducts = ref(false)
const saving = ref(false)
const error = ref('')
const fieldErrors = ref({})

const isEdit = computed(() => props.preset !== null)

const selectedCount = computed(() => selectedProducts.value.length)

const selectedSum = computed(() => {
  return selectedProducts.value.reduce((sum, product) => {
    return sum + Number(product.sale_price || 0)
  }, 0)
})

function productLabel(product) {
  if (!product) {
    return ''
  }
  return `${product.name} (${formatPrice(product.sale_price)})`
}

const productOptions = computed(() => {
  return products.value.map((product) => ({
    ...product,
    id: Number(product.id),
    displayLabel: productLabel(product),
  }))
})

async function loadFreeProducts() {
  const all = []
  let page = 1
  let totalPages = 1

  do {
    const res = await api('/products', {
      params: {
        unassigned: '1',
        per_page: 1000,
        page,
      },
    })
    all.push(...(res.data || []))
    totalPages = res.meta?.total_pages || 1
    page += 1
  } while (page <= totalPages)

  return all
}

function mergeProducts(freeProducts, presetProducts) {
  const byId = new Map()

  for (const product of freeProducts) {
    byId.set(Number(product.id), product)
  }

  for (const product of presetProducts) {
    byId.set(Number(product.id), product)
  }

  return Array.from(byId.values()).sort((a, b) => Number(a.id) - Number(b.id))
}

async function resetForm() {
  error.value = ''
  fieldErrors.value = {}
  loadingProducts.value = true

  try {
    const freeProducts = await loadFreeProducts()
    const presetProducts = props.preset?.products || []

    if (props.preset) {
      name.value = props.preset.name || ''
      price.value = props.preset.price ?? ''
      products.value = mergeProducts(freeProducts, presetProducts)
      selectedProducts.value = presetProducts.map((product) => ({
        ...product,
        id: Number(product.id),
        displayLabel: productLabel(product),
      }))
    } else {
      name.value = ''
      price.value = ''
      products.value = freeProducts
      selectedProducts.value = []
    }
  } catch (err) {
    error.value = err.message || 'Failed to load products'
    products.value = props.preset?.products || []
    selectedProducts.value = (props.preset?.products || []).map((product) => ({
      ...product,
      id: Number(product.id),
      displayLabel: productLabel(product),
    }))
  } finally {
    loadingProducts.value = false
  }
}

function close() {
  if (saving.value) {
    return
  }
  emit('close')
}

async function submit() {
  if (saving.value) {
    return
  }

  saving.value = true
  error.value = ''
  fieldErrors.value = {}

  const body = {
    name: name.value.trim(),
    price: Number(price.value),
    products: selectedProducts.value.map((product) => Number(product.id)),
  }

  try {
    if (props.preset) {
      await api(`/presets/${props.preset.id}`, {
        method: 'PUT',
        body,
      })
    } else {
      await api('/presets', {
        method: 'POST',
        body,
      })
    }
    emit('saved')
  } catch (err) {
    if (err.status === 422) {
      const details = extractFieldErrors(err)
      const nextErrors = {}
      for (const [field, messages] of Object.entries(details)) {
        nextErrors[field] = Array.isArray(messages) ? messages[0] : String(messages)
      }
      fieldErrors.value = nextErrors
      error.value = err.message || 'Validation failed'
    } else if (err.status === 409) {
      error.value = err.message || 'Product conflict'
      try {
        const freeProducts = await loadFreeProducts()
        const presetProducts = props.preset?.products || []
        products.value = props.preset
          ? mergeProducts(freeProducts, presetProducts)
          : freeProducts
      } catch (reloadErr) {
        error.value = reloadErr.message || error.value
      }
    } else {
      error.value = err.message || 'Failed to save preset'
    }
  } finally {
    saving.value = false
  }
}

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      resetForm()
    }
  },
)
</script>

<template>
  <div v-if="open">
    <div
      class="modal fade show d-block"
      tabindex="-1"
      role="dialog"
      aria-modal="true"
      @click.self="close"
    >
      <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title h5 mb-0">
              {{ isEdit ? 'Edit preset' : 'Add preset' }}
            </h2>
            <button
              type="button"
              class="btn-close"
              aria-label="Close"
              :disabled="saving"
              @click="close"
            ></button>
          </div>

          <form @submit.prevent="submit">
            <div class="modal-body">
              <div v-if="error" class="alert alert-danger" role="alert">
                {{ error }}
              </div>

              <div class="mb-3">
                <label for="preset-name" class="form-label">Name</label>
                <input
                  id="preset-name"
                  v-model="name"
                  type="text"
                  class="form-control"
                  :class="{ 'is-invalid': fieldErrors.name }"
                  required
                  maxlength="255"
                  :disabled="saving || loadingProducts"
                >
                <div v-if="fieldErrors.name" class="invalid-feedback">
                  {{ fieldErrors.name }}
                </div>
              </div>

              <div class="mb-3">
                <label for="preset-price" class="form-label">Price</label>
                <input
                  id="preset-price"
                  v-model="price"
                  type="number"
                  class="form-control"
                  :class="{ 'is-invalid': fieldErrors.price }"
                  min="0"
                  step="0.01"
                  required
                  :disabled="saving || loadingProducts"
                >
                <div v-if="fieldErrors.price" class="invalid-feedback">
                  {{ fieldErrors.price }}
                </div>
              </div>

              <div class="mb-2">
                <div class="form-label">Products</div>
                <div class="text-muted small mb-2">
                  Selected products: {{ selectedCount }}, sum: {{ formatPrice(selectedSum) }}
                </div>

                <div
                  v-if="loadingProducts"
                  class="border rounded p-3 text-muted"
                >
                  Loading products...
                </div>

                <div
                  v-else-if="products.length === 0"
                  class="border rounded p-3 text-muted"
                >
                  No products available.
                </div>

                <div v-else :class="{ 'is-invalid': fieldErrors.products }">
                  <Multiselect
                    v-model="selectedProducts"
                    :options="productOptions"
                    mode="tags"
                    :required="true"
                    :searchable="true"
                    :close-on-select="true"
                    :object="true"
                    :append-to-body="true"
                    :can-clear="false"
                    :disabled="saving || loadingProducts"
                    value-prop="id"
                    label="displayLabel"
                    track-by="name"
                    placeholder="Search products by name"
                  />
                </div>
                <div v-if="fieldErrors.products" class="text-danger small mt-1">
                  {{ fieldErrors.products }}
                </div>
              </div>
            </div>

            <div class="modal-footer">
              <button
                type="button"
                class="btn btn-outline-secondary"
                :disabled="saving"
                @click="close"
              >
                Cancel
              </button>
              <button
                type="submit"
                class="btn btn-primary"
                :disabled="saving || loadingProducts"
              >
                {{ saving ? 'Saving...' : (isEdit ? 'Save' : 'Create') }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <div class="modal-backdrop fade show"></div>
  </div>
</template>
