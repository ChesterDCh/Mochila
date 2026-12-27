<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" :fill="filled ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M7 10v11H3V10h4z" />
    <path d="M7 10l4-8c1.7 0 3 1.3 3 3v4h5.5c1.2 0 2.2 1.1 2 2.3l-1.4 8c-.2 1-1 1.7-2 1.7H7" />
  </svg>
</template>

<script setup>
defineProps({ size: { type: [Number, String], default: 18 }, filled: { type: Boolean, default: false } })
</script>
