<template>
  <div class="container not-found">
    <p class="code text-gradient">404</p>
    <h1>Esta página no existe</h1>
    <p class="hint">El título o la ruta que buscas no está disponible.</p>
    <router-link to="/" class="btn btn-primary">Volver al inicio</router-link>
  </div>
</template>

<style scoped>
.not-found {
  text-align: center;
  padding: 6rem 1rem;
}

.code {
  font-size: 5rem;
  font-weight: 900;
  line-height: 1;
}

.hint {
  color: var(--text-dim);
  margin: 0.6rem 0 1.8rem;
}
</style>
