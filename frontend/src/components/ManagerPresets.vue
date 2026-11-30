<script setup>
import { ref } from 'vue'
import { api } from '../api.js'
import PresetFormModal from './PresetFormModal.vue'
import PresetsCatalog from './PresetsCatalog.vue'

const catalogRef = ref(null)
const formOpen = ref(false)
const formPreset = ref(null)
const editLoadingId = ref(null)
const error = ref('')

function addPreset() {
  error.value = ''
  formPreset.value = null
  formOpen.value = true
}

async function onEdit(preset) {
  if (editLoadingId.value !== null) {
    return
  }

  error.value = ''
  editLoadingId.value = preset.id

  try {
    formPreset.value = await api(`/presets/${preset.id}`)
    formOpen.value = true
  } catch (err) {
    error.value = err.message || 'Failed to load preset'
  } finally {
    editLoadingId.value = null
  }
}

function onCloseForm() {
  formOpen.value = false
  formPreset.value = null
}

async function onSaved() {
  formOpen.value = false
  formPreset.value = null
  await catalogRef.value?.loadPresets()
}
</script>

<template>
  <div>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <button
        type="button"
        class="btn btn-sm btn-primary"
        :disabled="editLoadingId !== null"
        @click="addPreset"
      >
        Add Preset
      </button>
    </div>

    <div v-if="error" class="alert alert-danger" role="alert">
      {{ error }}
    </div>

    <PresetsCatalog
      ref="catalogRef"
      :is-manager="true"
      :edit-loading-id="editLoadingId"
      @edit="onEdit"
    />

    <PresetFormModal
      :open="formOpen"
      :preset="formPreset"
      @close="onCloseForm"
      @saved="onSaved"
    />
  </div>
</template>
