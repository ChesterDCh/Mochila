<template>
  <div>
    <div class="header">
      <h1 class="title">Bitácora</h1>
    </div>

    <div class="filters">
      <el-input
        v-model="filters.search"
        placeholder="Buscar en la descripción"
        clearable
        class="filter-search"
        @keyup.enter="applyFilters"
        @clear="applyFilters"
      />
      <el-select v-model="filters.action" placeholder="Acción" clearable class="filter-select" @change="applyFilters">
        <el-option label="Creó" value="creó" />
        <el-option label="Actualizó" value="actualizó" />
        <el-option label="Eliminó" value="eliminó" />
        <el-option label="Aprobó" value="aprobó" />
      </el-select>
      <el-date-picker
        v-model="filters.from"
        type="date"
        placeholder="Desde"
        value-format="YYYY-MM-DD"
        class="filter-select"
        @change="applyFilters"
      />
      <el-date-picker
        v-model="filters.to"
        type="date"
        placeholder="Hasta"
        value-format="YYYY-MM-DD"
        class="filter-select"
        @change="applyFilters"
      />
      <el-button @click="applyFilters">Buscar</el-button>
    </div>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="logs" stripe>
        <el-table-column label="Fecha" width="170">
          <template #default="{ row }">{{ formatDate(row.created_at) }}</template>
        </el-table-column>
        <el-table-column label="Usuario" width="180">
          <template #default="{ row }">{{ row.causer_name || row.user?.name || '—' }}</template>
        </el-table-column>
        <el-table-column label="Acción" width="110">
          <template #default="{ row }">
            <el-tag size="small" :type="actionTagType(row.action)">{{ row.action }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="description" label="Descripción" show-overflow-tooltip />
        <el-table-column label="Ruta" width="220" show-overflow-tooltip>
          <template #default="{ row }">{{ row.method }} {{ row.path }}</template>
        </el-table-column>
        <el-table-column label="Detalle" width="90">
          <template #default="{ row }">
            <el-button v-if="row.properties" size="small" :icon="View" @click="openDetail(row)" />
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

    <el-dialog v-model="detailOpen" title="Detalle de la acción" width="520px">
      <pre class="detail-json">{{ detailJson }}</pre>
      <template #footer>
        <el-button @click="detailOpen = false">Cerrar</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { View } from '@element-plus/icons-vue'
import { activityLogService } from '@/services/activityLogService'

const logs = ref([])
const loading = ref(false)
const page = ref(1)
const total = ref(0)
const perPage = ref(20)

const filters = reactive({
  search: '',
  action: '',
  from: '',
  to: '',
})

const detailOpen = ref(false)
const detailJson = ref('')

function actionTagType(action) {
  if (action === 'creó') return 'success'
  if (action === 'eliminó') return 'danger'
  if (action === 'actualizó') return 'warning'
  return 'info'
}

function formatDate(value) {
  if (!value) return '—'
  return new Date(value).toLocaleString()
}

async function load() {
  loading.value = true
  try {
    const params = { page: page.value }
    if (filters.search) params.search = filters.search
    if (filters.action) params.action = filters.action
    if (filters.from) params.from = filters.from
    if (filters.to) params.to = filters.to
    const result = await activityLogService.list(params)
    logs.value = result.data
    total.value = result.total
    perPage.value = result.per_page
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  page.value = 1
  load()
}

function onPageChange(newPage) {
  page.value = newPage
  load()
}

function openDetail(row) {
  detailJson.value = JSON.stringify(row.properties, null, 2)
  detailOpen.value = true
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

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-bottom: 1rem;
}

.filter-search {
  flex: 1;
  min-width: 220px;
}

.filter-select {
  width: 160px;
}

.pagination {
  margin-top: 1rem;
  justify-content: center;
}

.detail-json {
  max-height: 50vh;
  overflow: auto;
  background: var(--el-fill-color-light, #f5f7fa);
  padding: 0.8rem;
  border-radius: 4px;
  font-size: 0.8rem;
  white-space: pre-wrap;
  word-break: break-word;
}

@media (max-width: 640px) {
  .filter-select {
    width: 100%;
  }
}
</style>
