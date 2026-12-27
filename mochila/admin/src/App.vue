<template>
  <router-view />
</template>

<script setup>
// La sesión se resuelve en el guard de router/index.js (beforeEach espera a
// auth.fetchCurrentUser antes de la primera navegación), así que aquí no
// hace falta duplicar esa espera.
</script>
