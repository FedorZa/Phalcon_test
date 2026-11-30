<script setup>
import { computed, ref, watch } from 'vue'
import { api } from '../api.js'
import { extractFieldErrors } from '../utils/format.js'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  product: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close', 'saved'])

const name = ref('')
const salePrice = ref('')
const saving = ref(false)
const error = ref('')
const fieldErrors = ref({})

const isEdit = computed(() => props.product !== null)

function resetForm() {
  error.value = ''
  fieldErrors.value = {}

  if (props.product) {
    name.value = props.product.name || ''
    salePrice.value = props.product.sale_price ?? ''
  } else {
    name.value = ''
    salePrice.value = ''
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
    sale_price: Number(salePrice.value),
  }

  try {
    if (props.product) {
      await api(`/products/${props.product.id}`, {
        method: 'PUT',
        body,
      })
    } else {
      await api('/products', {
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
    } else {
      error.value = err.message || 'Failed to save product'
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
      <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title h5 mb-0">
              {{ isEdit ? 'Edit product' : 'Add product' }}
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
                <label for="product-name" class="form-label">Name</label>
                <input
                  id="product-name"
                  v-model="name"
                  type="text"
                  class="form-control"
                  :class="{ 'is-invalid': fieldErrors.name }"
                  required
                  maxlength="255"
                  :disabled="saving"
                >
                <div v-if="fieldErrors.name" class="invalid-feedback">
                  {{ fieldErrors.name }}
                </div>
              </div>

              <div class="mb-3">
                <label for="product-sale-price" class="form-label">Sale price</label>
                <input
                  id="product-sale-price"
                  v-model="salePrice"
                  type="number"
                  class="form-control"
                  :class="{ 'is-invalid': fieldErrors.sale_price }"
                  min="0"
                  step="0.01"
                  required
                  :disabled="saving"
                >
                <div v-if="fieldErrors.sale_price" class="invalid-feedback">
                  {{ fieldErrors.sale_price }}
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
                :disabled="saving"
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
