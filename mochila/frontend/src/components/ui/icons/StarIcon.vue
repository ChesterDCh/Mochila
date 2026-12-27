<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" :fill="filled ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
    <path d="M12 2.5l2.9 6.3 6.85.7-5.15 4.7 1.45 6.8L12 17.9l-6.05 3.1 1.45-6.8-5.15-4.7 6.85-.7z" />
  </svg>
</template>

<script setup>
defineProps({ size: { type: [Number, String], default: 16 }, filled: { type: Boolean, default: true } })
</script>
