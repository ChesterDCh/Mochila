<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M5 9h14l-1.4 9.1a2 2 0 0 1-2 1.9H8.4a2 2 0 0 1-2-1.9L5 9zM9 9l3-5 3 5M3 9h18" />
  </svg>
</template>

<script setup>
defineProps({ size: { type: [Number, String], default: 20 } })
</script>
