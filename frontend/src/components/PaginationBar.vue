<script setup>
const props = defineProps({
  page: {
    type: Number,
    required: true,
  },
  totalPages: {
    type: Number,
    required: true,
  },
  total: {
    type: Number,
    required: true,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['change'])

function goToPage(newPage) {
  if (props.disabled || newPage < 1 || newPage > props.totalPages || newPage === props.page) {
    return
  }

  emit('change', newPage)
}
</script>

<template>
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
    <div class="text-muted small">
      Total: {{ total }}
    </div>

    <nav v-if="totalPages > 1" aria-label="Пагинация" class="d-flex align-items-center gap-2">
      <button
        type="button"
        class="btn btn-sm btn-outline-secondary"
        :disabled="disabled || page <= 1"
        @click="goToPage(page - 1)"
      >
        Back
      </button>

      <span class="small text-muted">
        Page {{ page }} of {{ totalPages }}
      </span>

      <button
        type="button"
        class="btn btn-sm btn-outline-secondary"
        :disabled="disabled || page >= totalPages"
        @click="goToPage(page + 1)"
      >
        Forward
      </button>
    </nav>
  </div>
</template>
