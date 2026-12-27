<template>
  <div class="file-picker">
    <button type="button" class="file-picker-btn" @click="trigger">{{ label }}</button>
    <span class="file-picker-name" :class="{ placeholder: !fileName }">{{ fileName || placeholder }}</span>
    <input
      ref="input"
      type="file"
      :accept="accept"
      :webkitdirectory="directory || undefined"
      class="file-picker-input"
      @change="onChange"
    />
  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  accept: { type: String, default: '' },
  label: { type: String, default: 'Seleccionar archivo' },
  placeholder: { type: String, default: 'Ningún archivo seleccionado' },
  // Selecciona una carpeta entera y emite el array de archivos que contiene
  directory: { type: Boolean, default: false },
})

const emit = defineEmits(['change'])

const input = ref(null)
const fileName = ref('')

function trigger() {
  input.value?.click()
}

function onChange(e) {
  if (props.directory) {
    const files = Array.from(e.target.files)
    const folder = files[0]?.webkitRelativePath.split('/')[0] || ''
    fileName.value = folder ? `${folder} (${files.length} archivos)` : ''
    emit('change', files)
    return
  }
  const file = e.target.files[0] || null
  fileName.value = file?.name || ''
  emit('change', file)
}

function clear() {
  fileName.value = ''
  if (input.value) input.value.value = ''
}

defineExpose({ clear })
</script>

<style scoped>
.file-picker {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  min-width: 0;
}

.file-picker-btn {
  flex-shrink: 0;
  padding: 0.45rem 0.9rem;
  font-size: 0.85rem;
  font-weight: 500;
  line-height: 1.2;
  border-radius: 4px;
  border: 1px solid var(--el-border-color, #dcdfe6);
  background: var(--el-fill-color-blank, #fff);
  color: var(--el-text-color-regular, #606266);
  cursor: pointer;
  transition: border-color 0.2s, color 0.2s;
}

.file-picker-btn:hover {
  border-color: var(--el-color-primary, #409eff);
  color: var(--el-color-primary, #409eff);
}

.file-picker-btn:active {
  border-color: var(--el-color-primary, #409eff);
}

.file-picker-name {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 0.85rem;
  color: var(--el-text-color-regular, #606266);
}

.file-picker-name.placeholder {
  color: var(--el-text-color-placeholder, #a8abb2);
}

.file-picker-input {
  display: none;
}
</style>
