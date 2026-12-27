<template>
  <!-- Contadores de "Me gusta" / "No me gusta" (las mismas manitos que en el front) -->
  <span class="reaction-counts">
    <span class="count" title="Me gusta">
      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M7 10v11H3V10h4z" />
        <path d="M7 10l4-8c1.7 0 3 1.3 3 3v4h5.5c1.2 0 2.2 1.1 2 2.3l-1.4 8c-.2 1-1 1.7-2 1.7H7" />
      </svg>
      {{ format(likes) }}
    </span>
    <span class="count" title="No me gusta">
      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M17 14V3h4v11h-4z" />
        <path d="M17 14l-4 8c-1.7 0-3-1.3-3-3v-4H4.5c-1.2 0-2.2-1.1-2-2.3l1.4-8c.2-1 1-1.7 2-1.7H17" />
      </svg>
      {{ format(dislikes) }}
    </span>
  </span>
</template>

<script setup>
defineProps({
  likes: { type: Number, default: 0 },
  dislikes: { type: Number, default: 0 },
})

const format = (n) => (n ?? 0).toLocaleString()
</script>

<style scoped>
.reaction-counts {
  display: inline-flex;
  gap: 0.75rem;
  white-space: nowrap;
}

.count {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}
</style>
