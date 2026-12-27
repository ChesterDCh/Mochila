<template>
  <div>
    <div class="header">
      <h1 class="title">Comentarios</h1>
      <el-radio-group v-model="status" @change="load">
        <el-radio-button label="pending">Pendientes</el-radio-button>
        <el-radio-button label="approved">Aprobados</el-radio-button>
        <el-radio-button label="all">Todos</el-radio-button>
      </el-radio-group>
    </div>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="comments" stripe>
        <el-table-column label="Usuario" width="180">
          <template #default="{ row }">{{ row.user?.name }}</template>
        </el-table-column>
        <el-table-column label="Contenido" width="200">
          <template #default="{ row }">{{ row.content?.title }}</template>
        </el-table-column>
        <el-table-column prop="comment_text" label="Comentario" show-overflow-tooltip />
        <el-table-column label="Estado" width="120">
          <template #default="{ row }">
            <el-tag :type="row.is_approved ? 'success' : 'warning'">
              {{ row.is_approved ? 'Aprobado' : 'Pendiente' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="Acciones" width="130">
          <template #default="{ row }">
            <el-tooltip v-if="!row.is_approved" content="Aprobar" placement="top">
              <el-button size="small" type="success" :icon="Check" @click="approve(row)" />
            </el-tooltip>
            <el-tooltip content="Eliminar" placement="top">
              <el-button size="small" type="danger" :icon="Delete" @click="remove(row)" />
            </el-tooltip>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <el-pagination
      v-if="total > perPage"
      class="pagination"
      layout="prev, pager, next"
      :total="total"
      :page-size="perPage"
      :current-page="page"
      @current-change="onPageChange"
    />
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Check, Delete } from '@element-plus/icons-vue'
import { commentService } from '@/services/commentService'

const comments = ref([])
const loading = ref(false)
const status = ref('pending')
const page = ref(1)
const total = ref(0)
const perPage = ref(20)

async function load() {
  loading.value = true
  try {
    const result = await commentService.list(status.value, page.value)
    comments.value = result.data
    total.value = result.total
    perPage.value = result.per_page
  } finally {
    loading.value = false
  }
}

function onPageChange(newPage) {
  page.value = newPage
  load()
}

async function approve(row) {
  await commentService.approve(row.id)
  ElMessage.success('Comentario aprobado')
  await load()
}

async function remove(row) {
  try {
    await ElMessageBox.confirm('¿Eliminar este comentario?', 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  await commentService.remove(row.id)
  ElMessage.success('Comentario eliminado')
  await load()
}

onMounted(load)
</script>

<style scoped>
.header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 1.2rem;
}

.pagination {
  margin-top: 1rem;
  justify-content: center;
}
</style>
