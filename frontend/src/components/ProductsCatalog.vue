<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '../api.js'
import { formatPrice } from '../utils/format.js'
import PaginationBar from './PaginationBar.vue'

const props = defineProps({
  editLoadingId: {
    type: Number,
    default: null,
  },
})

const emit = defineEmits(['edit'])

const products = ref([])
const meta = ref({
  page: 1,
  per_page: 10,
  total: 0,
  total_pages: 1,
})

const unassigned = ref('')
const loading = ref(false)
const error = ref('')
const notice = ref('')
const deleteLoadingId = ref(null)

async function loadProducts() {
  loading.value = true
  error.value = ''

  try {
    const res = await api('/products', {
      params: {
        page: meta.value.page,
        per_page: meta.value.per_page,
        unassigned: unassigned.value,
      },
    })
    products.value = res.data
    meta.value = res.meta
  } catch (err) {
    error.value = err.message || 'Failed to load products'
  } finally {
    loading.value = false
  }
}

async function deleteProduct(product) {
  if (deleteLoadingId.value !== null || props.editLoadingId !== null) {
    return
  }

  if (!window.confirm(`Delete product «${product.name}»?`)) {
    return
  }

  deleteLoadingId.value = product.id
  error.value = ''
  notice.value = ''

  try {
    await api(`/products/${product.id}`, {
      method: 'DELETE',
    })

    if (products.value.length === 1 && meta.value.page > 1) {
      meta.value.page -= 1
    }

    await loadProducts()
    notice.value = `Product «${product.name}» successfully deleted`
  } catch (err) {
    if (err.status === 409) {
      const message = err.message || 'Cannot delete product from a booked preset'
      await loadProducts()
      error.value = message
    } else {
      error.value = err.message || 'Failed to delete product'
    }
  } finally {
    deleteLoadingId.value = null
  }
}

defineExpose({
  loadProducts,
})

onMounted(() => {
  loadProducts()
})

function onFilterChange() {
  meta.value.page = 1
  loadProducts()
}

function onPageChange(newPage) {
  meta.value.page = newPage
  loadProducts()
}

function presetLabel(product) {
  if (product.preset_id === null || product.preset_id === undefined || product.preset_id === '') {
    return 'Free'
  }
  return `#${product.preset_id}`
}
</script>

<template>
  <div>
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label for="unassigned-filter" class="form-label small text-muted mb-1">
              Assignment
            </label>
            <select
              id="unassigned-filter"
              v-model="unassigned"
              class="form-select"
              :disabled="loading"
              @change="onFilterChange"
            >
              <option value="">All</option>
              <option value="1">Unassigned</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div v-if="notice" class="alert alert-success" role="alert">
      {{ notice }}
    </div>

    <div v-if="error" class="alert alert-danger" role="alert">
      {{ error }}
    </div>

    <div class="card">
      <div v-if="loading && products.length === 0" class="card-body text-muted">
        Loading Products...
      </div>

      <div v-else-if="products.length === 0" class="card-body text-muted">
        Products not found.
      </div>

      <div v-else class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Name</th>
              <th class="text-end">Sale price</th>
              <th>Preset</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="product in products" :key="product.id">
              <td>{{ product.name }}</td>
              <td class="text-end text-nowrap">
                {{ formatPrice(product.sale_price) }}
              </td>
              <td>
                <RouterLink
                  v-if="product.preset_id"
                  :to="{
                    name: 'client-preset',
                    params: { id: product.preset_id },
                    query: { from: 'products' },
                  }"
                  class="badge bg-secondary text-decoration-none"
                >
                  {{ presetLabel(product) }}
                </RouterLink>
                <span v-else class="badge bg-success">
                  Free
                </span>
              </td>
              <td class="text-end text-nowrap">
                <button
                  type="button"
                  class="btn btn-sm btn-warning me-2"
                  :disabled="loading || editLoadingId !== null || deleteLoadingId !== null"
                  @click="emit('edit', product)"
                >
                  {{ editLoadingId === product.id ? 'Loading...' : 'Edit' }}
                </button>
                <button
                  type="button"
                  class="btn btn-sm btn-danger"
                  :disabled="loading || editLoadingId !== null || deleteLoadingId !== null"
                  @click="deleteProduct(product)"
                >
                  {{ deleteLoadingId === product.id ? 'Deleting...' : 'Delete' }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <PaginationBar
      :page="meta.page"
      :total-pages="meta.total_pages"
      :total="meta.total"
      :disabled="loading"
      @change="onPageChange"
    />
  </div>
</template>
