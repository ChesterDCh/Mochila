<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" :fill="filled ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M17 14V3h4v11h-4z" />
    <path d="M17 14l-4 8c-1.7 0-3-1.3-3-3v-4H4.5c-1.2 0-2.2-1.1-2-2.3l1.4-8c.2-1 1-1.7 2-1.7H17" />
  </svg>
</template>

<script setup>
defineProps({ size: { type: [Number, String], default: 18 }, filled: { type: Boolean, default: false } })
</script>
