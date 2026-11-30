<script setup>
import { onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '../api.js'
import { formatDate, formatPrice } from '../utils/format.js'

const props = defineProps({
  presetId: {
    type: Number,
    required: true,
  },
  backTo: {
    type: String,
    required: true,
  },
})

const preset = ref(null)
const loading = ref(false)
const booking = ref(false)
const error = ref('')
const notice = ref('')

async function loadPreset() {
  loading.value = true
  error.value = ''

  try {
    preset.value = await api(`/presets/${props.presetId}`)
  } catch (err) {
    error.value = err.message || 'Failed to load preset'
  } finally {
    loading.value = false
  }
}

async function bookPreset() {
  if (!preset.value || booking.value) {
    return
  }

  booking.value = true
  error.value = ''
  notice.value = ''

  try {
    preset.value = await api(`/presets/${props.presetId}/book`, {
      method: 'POST',
    })
    notice.value = 'Preset successfully booked'
  } catch (err) {
    if (err.status === 409) {
      const message = err.message || 'Preset already booked by another client'
      await loadPreset()
      error.value = message
    } else {
      error.value = err.message || 'Failed to book preset'
    }
  } finally {
    booking.value = false
  }
}

onMounted(() => {
  loadPreset()
})

watch(() => props.presetId, () => {
  notice.value = ''
  loadPreset()
})
</script>

<template>
  <div>
    <div class="mb-3">
      <RouterLink
        :to="{ name: backTo }"
        class="btn btn-link px-0 text-decoration-none"
      >
        &larr; Back
      </RouterLink>
    </div>

    <div v-if="notice" class="alert alert-success" role="alert">
      {{ notice }}
    </div>

    <div v-if="error" class="alert alert-danger" role="alert">
      {{ error }}
    </div>

    <div v-if="loading && !preset" class="text-muted py-4">
      Loading preset...
    </div>

    <template v-else-if="preset">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <h1 class="h3 mb-0">{{ preset.name }}</h1>
          <span
            class="badge"
            :class="preset.status === 'available' ? 'bg-success' : 'bg-secondary'"
          >
            {{ preset.status === 'available' ? 'Available' : 'Booked' }}
          </span>
        </div>

        <button
          v-if="preset.status === 'available' && backTo == 'client-catalog'"
          type="button"
          class="btn btn-primary"
          :disabled="booking || loading"
          @click="bookPreset"
        >
          {{ booking ? 'Booking...' : 'Book' }}
        </button>
      </div>

      <div class="card mb-4">
        <div class="card-body">
          <div class="row g-3">
            <div class="col-sm-6 col-md-3">
              <div class="text-muted small">Preset price</div>
              <div class="fw-semibold">{{ formatPrice(preset.price) }} ₽</div>
            </div>
            <div class="col-sm-6 col-md-3">
              <div class="text-muted small">Summary products price</div>
              <div class="fw-semibold">{{ formatPrice(preset.products_total_price) }}</div>
            </div>
            <div class="col-sm-6 col-md-3">
              <div class="text-muted small">Products count</div>
              <div class="fw-semibold">{{ preset.products_count }}</div>
            </div>
            <div v-if="preset.booked_at" class="col-sm-6 col-md-3">
              <div class="text-muted small">Booking date</div>
              <div class="fw-semibold">{{ formatDate(preset.booked_at) }}</div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="h4 mb-0">Products</h2>
        </div>

        <div v-if="!preset.products || preset.products.length === 0" class="card-body text-muted">
          There are no products in the preset.
        </div>

        <div v-else class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Name</th>
                <th class="text-end">Sale price</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="product in preset.products" :key="product.id">
                <td>{{ product.name }}</td>
                <td class="text-end text-nowrap">{{ formatPrice(product.sale_price) }} </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>
