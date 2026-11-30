<script setup>
import { ref } from 'vue'
import { api } from '../api.js'
import ProductFormModal from './ProductFormModal.vue'
import ProductsCatalog from './ProductsCatalog.vue'

const catalogRef = ref(null)
const formOpen = ref(false)
const formProduct = ref(null)
const editLoadingId = ref(null)
const error = ref('')

function addProduct() {
  error.value = ''
  formProduct.value = null
  formOpen.value = true
}

async function onEdit(product) {
  if (editLoadingId.value !== null) {
    return
  }

  error.value = ''
  editLoadingId.value = product.id

  try {
    formProduct.value = await api(`/products/${product.id}`)
    formOpen.value = true
  } catch (err) {
    error.value = err.message || 'Failed to load product'
  } finally {
    editLoadingId.value = null
  }
}

function onCloseForm() {
  formOpen.value = false
  formProduct.value = null
}

async function onSaved() {
  formOpen.value = false
  formProduct.value = null
  await catalogRef.value?.loadProducts()
}
</script>

<template>
  <div>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <button
        type="button"
        class="btn btn-sm btn-primary"
        :disabled="editLoadingId !== null"
        @click="addProduct"
      >
        Add Product
      </button>
    </div>

    <div v-if="error" class="alert alert-danger" role="alert">
      {{ error }}
    </div>

    <ProductsCatalog
      ref="catalogRef"
      :edit-loading-id="editLoadingId"
      @edit="onEdit"
    />

    <ProductFormModal
      :open="formOpen"
      :product="formProduct"
      @close="onCloseForm"
      @saved="onSaved"
    />
  </div>
</template>
