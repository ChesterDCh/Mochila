<template>
  <div class="wrap">
    <el-result icon="info" title="404" sub-title="Página no encontrada.">
      <template #extra>
        <el-button type="primary" @click="$router.push('/')">Volver al dashboard</el-button>
      </template>
    </el-result>
  </div>
</template>

<style scoped>
.wrap {
  display: flex;
  justify-content: center;
  padding-top: 3rem;
}
</style>
