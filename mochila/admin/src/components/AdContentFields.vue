<template>
  <!-- Solo el administrador gestiona los anuncios -->
  <el-form-item v-if="auth.isAdmin" label="Anuncios">
    <div class="ad-fields">
      <el-switch
        :model-value="adsEnabled !== false"
        active-text="Mostrar anuncios durante el video"
        @change="(v) => emit('update:adsEnabled', v ? null : false)"
      />
      <el-select
        v-if="adsEnabled !== false"
        :model-value="adId"
        clearable
        placeholder="Rotar entre los anuncios activos"
        style="width: 100%"
        @update:model-value="(v) => emit('update:adId', v || null)"
      >
        <el-option v-for="ad in ads" :key="ad.id" :label="optionLabel(ad)" :value="ad.id" />
      </el-select>
    </div>
  </el-form-item>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { adService } from '@/services/adService'
import { useAuthStore } from '@/stores/auth'

// adsEnabled: null = hereda el ajuste global, false = sin anuncios en este video
defineProps({
  adsEnabled: { type: Boolean, default: null },
  adId: { type: Number, default: null },
})

const emit = defineEmits(['update:adsEnabled', 'update:adId'])

const auth = useAuthStore()
const ads = ref([])

function optionLabel(ad) {
  return ad.is_active ? ad.title : `${ad.title} (inactivo)`
}

onMounted(async () => {
  if (!auth.isAdmin) return
  try {
    ads.value = await adService.list()
  } catch {
    ads.value = []
  }
})
</script>

<style scoped>
.ad-fields {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  width: 100%;
}
</style>
