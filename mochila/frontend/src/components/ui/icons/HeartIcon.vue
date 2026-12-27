<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" :fill="filled ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linejoin="round">
    <path d="M12 20.5s-7.6-4.6-10-9.3C.6 8 2 4.5 5.4 3.7 8 3 10.4 4.3 12 6.5c1.6-2.2 4-3.5 6.6-2.8C22 4.5 23.4 8 22 11.2c-2.4 4.7-10 9.3-10 9.3z" />
  </svg>
</template>

<script setup>
defineProps({ size: { type: [Number, String], default: 18 }, filled: { type: Boolean, default: false } })
</script>
