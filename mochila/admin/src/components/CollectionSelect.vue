<template>
  <el-select
    :model-value="modelValue"
    filterable
    placeholder="Elige la colección"
    style="width: 100%"
    :loading="loading"
    no-data-text="No hay colecciones activas. Créala en Colecciones."
    @update:model-value="emit('update:modelValue', $event)"
  >
    <el-option v-for="c in options" :key="c.id" :label="c.name" :value="c.id" />
  </el-select>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { collectionService } from '@/services/collectionService'

// Cada contenido va en una sola colección (backend CollectionAssignmentService).
// Solo se ofrecen las activas: si la elegida no tenía la sección de este tipo,
// el backend se la agrega. Si el contenido estaba en una colección que ahora
// está inactiva, el campo queda vacío y hay que elegir otra para guardar.
const props = defineProps({
  modelValue: { type: Number, default: null },
  // movie | serie | music | document | archive (sección de colección)
  contentType: { type: String, default: null },
})

const emit = defineEmits(['update:modelValue'])

const collections = ref([])
const loading = ref(false)
const loaded = ref(false)

const options = computed(() => collections.value.filter((c) => c.is_active))

// El diálogo se monta una vez y se reutiliza para cada edición: se revisa en
// cada cambio. Sin esto el select mostraría el id suelto de una colección inactiva.
watch([() => props.modelValue, options, loaded], () => {
  if (loaded.value && props.modelValue && !options.value.some((c) => c.id === props.modelValue)) {
    emit('update:modelValue', null)
  }
})

onMounted(async () => {
  loading.value = true
  try {
    // Sin include_inactive: el backend devuelve solo las activas
    const result = await collectionService.list({ per_page: 200, order_by: 'name', include_inactive: 0 })
    collections.value = result.data
    loaded.value = true
  } finally {
    loading.value = false
  }
})
</script>
