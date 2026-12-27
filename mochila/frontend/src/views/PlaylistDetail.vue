<template>
  <PlaylistView :id="id" />
</template>

<script setup>
import PlaylistView from '@/components/playlist/PlaylistView.vue'

defineProps({ id: { type: [String, Number], required: true } })
</script>
