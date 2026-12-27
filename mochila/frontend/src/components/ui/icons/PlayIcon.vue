<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" fill="currentColor">
    <path d="M8 5.5v13l11-6.5-11-6.5z" />
  </svg>
</template>

<script setup>
defineProps({ size: { type: [Number, String], default: 20 } })
</script>
