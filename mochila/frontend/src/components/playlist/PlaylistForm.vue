<!-- @author yoandev -->
<template>
  <!-- Datos de una lista: sirve para crearla y para editarla -->
  <form class="list-form" @submit.prevent="submit">
    <div class="form-field">
      <label :for="`${uid}-nombre`">Nombre</label>
      <input :id="`${uid}-nombre`" v-model="title" required maxlength="255" autocomplete="off" />
    </div>
    <div class="form-field">
      <label :for="`${uid}-texto`">Descripción (opcional)</label>
      <textarea :id="`${uid}-texto`" v-model="description" rows="3" maxlength="500" />
    </div>
    <label class="public">
      <input v-model="isPublic" type="checkbox" />
      <span><strong>Lista pública</strong><br />Otros usuarios podrán verla y se mostrará tu nombre.</span>
    </label>
    <p v-if="error" class="form-error" role="alert">{{ error }}</p>
    <button type="submit" class="btn btn-primary" :disabled="saving || !title.trim()">{{ saving ? 'Guardando…' : playlist ? 'Guardar cambios' : 'Crear lista' }}</button>
  </form>
</template>

<script setup>
import { ref, useId } from 'vue'
import { playlistService } from '@/services/playlistService'

const props = defineProps({
  playlist: { type: Object, default: null }, // sin ella, se crea una nueva
  kind: { type: String, default: 'content' },
})
const emit = defineEmits(['saved'])

const uid = useId()
const title = ref(props.playlist?.title || '')
const description = ref(props.playlist?.description || '')
const isPublic = ref(Boolean(props.playlist?.is_public))
const saving = ref(false)
const error = ref('')

async function submit() {
  saving.value = true
  error.value = ''
  const payload = { title: title.value.trim(), description: description.value.trim(), is_public: isPublic.value }
  try {
    const { data } = props.playlist ? await playlistService.update(props.playlist.id, payload) : await playlistService.create({ ...payload, kind: props.kind })
    emit('saved', data)
  } catch (err) {
    error.value = err.response?.data?.message || 'No se pudo guardar la lista.'
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.list-form {
  display: grid;
  justify-items: start;
  gap: 1rem;
}

.form-field {
  width: 100%;
  margin: 0;
}

.public {
  display: flex;
  gap: 0.8rem;
  min-height: 44px;
  color: var(--text-dim);
  font-size: 0.92rem;
  cursor: pointer;
}

.public input {
  flex-shrink: 0;
  width: 20px;
  height: 20px;
  margin-top: 0.15rem;
  accent-color: var(--accent);
}

.public strong {
  color: var(--text);
}
</style>
