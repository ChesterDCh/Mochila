<template>
  <div class="wrap">
    <el-result icon="warning" title="Sin permiso" sub-title="Tu rol no tiene acceso a esta sección.">
      <template #extra>
        <el-button type="primary" @click="$router.push({ name: 'Dashboard' })">Volver al dashboard</el-button>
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
