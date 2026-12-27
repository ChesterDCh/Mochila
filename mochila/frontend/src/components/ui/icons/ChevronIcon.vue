<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" :style="{ transform: direction === 'left' ? 'rotate(180deg)' : 'none' }">
    <polyline points="9 6 15 12 9 18" />
  </svg>
</template>

<script setup>
defineProps({ size: { type: [Number, String], default: 20 }, direction: { type: String, default: 'right' } })
</script>
