<template>
  <div>
    <h1 class="title">Dashboard</h1>
    <el-alert
      v-if="disk?.over_limit"
      type="error"
      show-icon
      :closable="false"
      class="error"
      :title="`El disco alcanzó el límite del ${disk.limit_percent}% de capacidad: las subidas de contenido están bloqueadas hasta liberar espacio.`"
    />
    <el-row :gutter="16" class="cards">
      <el-col :xs="24" :sm="12" :md="8">
        <el-card>
          <div class="stat-label">Géneros</div>
          <div class="stat-value">{{ genresCount }}</div>
        </el-card>
      </el-col>
      <el-col :xs="24" :sm="12" :md="8">
        <el-card>
          <div class="stat-label">Comentarios pendientes</div>
          <div class="stat-value">{{ pendingComments }}</div>
        </el-card>
      </el-col>
      <el-col v-if="auth.isAdmin" :xs="24" :sm="12" :md="8">
        <el-card>
          <div class="stat-label">Usuarios</div>
          <div class="stat-value">{{ usersCount }}</div>
        </el-card>
      </el-col>
      <el-col v-if="diskMain" :xs="24" :sm="12" :md="8">
        <el-card>
          <div class="stat-label">Almacenamiento (límite {{ disk.limit_percent }}%)</div>
          <div class="stat-value">{{ formatPercent(diskMain.percent) }}</div>
          <el-progress
            :percentage="Math.min(100, diskMain.percent)"
            :status="diskMain.percent >= disk.limit_percent ? 'exception' : diskMain.percent >= disk.limit_percent - 5 ? 'warning' : 'success'"
            :show-text="false"
          />
          <div class="stat-hint">{{ formatBytes(diskMain.free) }} libres de {{ formatBytes(diskMain.total) }}</div>
        </el-card>
      </el-col>
    </el-row>

    <section v-if="auth.isAdmin" class="playback">
      <!-- El periodo aplica a todas las estadísticas de abajo -->
      <div class="filters">
        <el-radio-group v-model="filters.period" @change="loadAllStats">
          <el-radio-button v-for="p in RANGE_PRESETS" :key="p.value" :value="p.value">{{ p.label }}</el-radio-button>
        </el-radio-group>
        <el-select
          v-if="filters.period === 'year'"
          v-model="filters.year"
          class="year-select"
          aria-label="Año"
          @change="loadAllStats"
        >
          <el-option v-for="year in yearOptions" :key="year" :label="String(year)" :value="year" />
        </el-select>
        <el-date-picker
          v-if="filters.period === 'custom'"
          v-model="filters.range"
          type="daterange"
          value-format="YYYY-MM-DD"
          format="DD/MM/YYYY"
          range-separator="a"
          start-placeholder="Desde"
          end-placeholder="Hasta"
          :clearable="false"
          :disabled-date="isFutureDate"
          class="range-picker"
          @change="loadAllStats"
        />
        <el-button
          class="export-button"
          type="primary"
          :loading="exporting"
          :disabled="!stats && !collectionStats && !downloadStats && !radioStats"
          @click="exportPdf"
        >
          Exportar PDF
        </el-button>
      </div>

      <div class="section-header">
        <h2 class="section-title">Reproducciones</h2>
        <el-select v-model="filters.type" placeholder="Todos los tipos" clearable class="filter-select" @change="loadStats">
          <el-option v-for="value in PLAYBACK_TYPES" :key="value" :label="TYPE_LABELS[value]" :value="value" />
        </el-select>
      </div>

      <el-alert v-if="statsError" type="error" :title="statsError" show-icon :closable="false" class="error" />

      <div v-if="stats" class="stats-body" :class="{ 'is-refreshing': statsLoading }">
        <el-row :gutter="16" class="cards">
          <el-col v-for="tile in tiles" :key="tile.label" :xs="12" :md="6">
            <el-card class="tile">
              <div class="stat-label">{{ tile.label }}</div>
              <div class="stat-value">{{ tile.value }}</div>
              <div v-if="tile.hint" class="stat-hint">{{ tile.hint }}</div>
            </el-card>
          </el-col>
        </el-row>

        <el-card class="chart-card">
          <template #header>
            <div class="card-header">
              <span>Reproducciones por {{ bucketNoun }}</span>
              <el-button size="small" text @click="showDailyTable = !showDailyTable">
                {{ showDailyTable ? 'Ver gráfica' : 'Ver tabla' }}
              </el-button>
            </div>
          </template>
          <div v-if="showDailyTable" class="table-scroll">
            <el-table :data="dailyRows" size="small" max-height="260">
              <el-table-column prop="fullLabel" :label="bucketHeader" />
              <el-table-column prop="plays" label="Reproducciones" align="right" />
              <el-table-column label="Tiempo reproducido" align="right">
                <template #default="{ row }">{{ formatDuration(row.seconds_watched) }}</template>
              </el-table-column>
            </el-table>
          </div>
          <ColumnChart v-else :points="dailyPoints" :max-labels="isMonthly ? 12 : 7" :aria-label="`Reproducciones por ${bucketNoun}`" />
        </el-card>

        <el-row :gutter="16" class="cards">
          <el-col :xs="24" :lg="14">
            <el-card class="chart-card">
              <template #header>Contenidos más reproducidos</template>
              <BarList :items="topContentItems" />
            </el-card>
          </el-col>
          <el-col :xs="24" :lg="10">
            <el-card class="chart-card">
              <template #header>Reproducciones por tipo</template>
              <BarList :items="byTypeItems" />
            </el-card>
          </el-col>
        </el-row>

        <el-row :gutter="16" class="cards">
          <el-col :xs="24">
            <el-card class="chart-card">
              <template #header>Usuarios más activos</template>
              <div class="table-scroll">
                <el-table :data="stats.top_users" size="small" empty-text="Sin datos en este periodo">
                  <el-table-column label="Usuario" min-width="160" show-overflow-tooltip>
                    <template #default="{ row }">{{ row.name }} <span class="dim">· {{ row.email }}</span></template>
                  </el-table-column>
                  <el-table-column prop="plays" label="Reprod." width="80" align="right" />
                  <el-table-column label="Tiempo" width="100" align="right">
                    <template #default="{ row }">{{ formatDuration(row.seconds_watched) }}</template>
                  </el-table-column>
                </el-table>
              </div>
            </el-card>
          </el-col>
        </el-row>
      </div>
      <el-skeleton v-else-if="statsLoading" :rows="6" animated />

      <div class="section-header collections-header">
        <h2 class="section-title">Visitas a colecciones</h2>
      </div>

      <el-alert
        v-if="collectionStatsError"
        type="error"
        :title="collectionStatsError"
        show-icon
        :closable="false"
        class="error"
      />

      <div v-if="collectionStats" class="stats-body" :class="{ 'is-refreshing': collectionStatsLoading }">
        <el-row :gutter="16" class="cards">
          <el-col v-for="tile in collectionTiles" :key="tile.label" :xs="12" :md="6">
            <el-card class="tile">
              <div class="stat-label">{{ tile.label }}</div>
              <div class="stat-value">{{ tile.value }}</div>
            </el-card>
          </el-col>
        </el-row>

        <el-row :gutter="16" class="cards">
          <el-col :xs="24" :lg="14">
            <el-card class="chart-card">
              <template #header>
                <div class="card-header">
                  <span>Visitas por {{ bucketNoun }}</span>
                  <el-button size="small" text @click="showVisitsTable = !showVisitsTable">
                    {{ showVisitsTable ? 'Ver gráfica' : 'Ver tabla' }}
                  </el-button>
                </div>
              </template>
              <div v-if="showVisitsTable" class="table-scroll">
                <el-table :data="visitRows" size="small" max-height="260">
                  <el-table-column prop="fullLabel" :label="bucketHeader" />
                  <el-table-column prop="visits" label="Visitas" align="right" />
                </el-table>
              </div>
              <ColumnChart v-else :points="visitPoints" :max-labels="isMonthly ? 12 : 7" :aria-label="`Visitas a colecciones por ${bucketNoun}`" />
            </el-card>
          </el-col>
          <el-col :xs="24" :lg="10">
            <el-card class="chart-card">
              <template #header>Colecciones más visitadas</template>
              <BarList :items="topCollectionItems" />
            </el-card>
          </el-col>
        </el-row>
      </div>
      <el-skeleton v-else-if="collectionStatsLoading" :rows="4" animated />

      <div class="section-header collections-header">
        <h2 class="section-title">Descargas</h2>
        <el-select v-model="filters.downloadType" placeholder="Todos los tipos" clearable class="filter-select" @change="loadDownloadStats">
          <el-option v-for="(label, value) in TYPE_LABELS" :key="value" :label="label" :value="value" />
        </el-select>
      </div>

      <el-alert v-if="downloadStatsError" type="error" :title="downloadStatsError" show-icon :closable="false" class="error" />

      <div v-if="downloadStats" class="stats-body" :class="{ 'is-refreshing': downloadStatsLoading }">
        <el-row :gutter="16" class="cards">
          <el-col v-for="tile in downloadTiles" :key="tile.label" :xs="12" :md="6">
            <el-card class="tile">
              <div class="stat-label">{{ tile.label }}</div>
              <div class="stat-value">{{ tile.value }}</div>
            </el-card>
          </el-col>
        </el-row>

        <el-card class="chart-card">
          <template #header>
            <div class="card-header">
              <span>Descargas por {{ bucketNoun }}</span>
              <el-button size="small" text @click="showDownloadsTable = !showDownloadsTable">
                {{ showDownloadsTable ? 'Ver gráfica' : 'Ver tabla' }}
              </el-button>
            </div>
          </template>
          <div v-if="showDownloadsTable" class="table-scroll">
            <el-table :data="downloadRows" size="small" max-height="260">
              <el-table-column prop="fullLabel" :label="bucketHeader" />
              <el-table-column prop="downloads" label="Descargas" align="right" />
            </el-table>
          </div>
          <ColumnChart v-else :points="downloadPoints" :max-labels="isMonthly ? 12 : 7" :aria-label="`Descargas por ${bucketNoun}`" />
        </el-card>

        <el-row :gutter="16" class="cards">
          <el-col :xs="24" :lg="14">
            <el-card class="chart-card">
              <template #header>Descargas por contenido</template>
              <BarList :items="downloadContentItems" />
            </el-card>
          </el-col>
          <el-col :xs="24" :lg="10">
            <el-card class="chart-card">
              <template #header>Descargas por tipo</template>
              <BarList :items="downloadTypeItems" />
            </el-card>
          </el-col>
        </el-row>

        <el-row :gutter="16" class="cards">
          <el-col :xs="24" :lg="10">
            <el-card class="chart-card">
              <template #header>Descargas por género</template>
              <BarList :items="downloadGenreItems" />
            </el-card>
          </el-col>
          <el-col :xs="24" :lg="14">
            <el-card class="chart-card">
              <template #header>Descargas por colección</template>
              <BarList :items="downloadCollectionItems" />
            </el-card>
          </el-col>
        </el-row>

        <el-row :gutter="16" class="cards">
          <el-col :xs="24">
            <el-card class="chart-card">
              <template #header>Descargas por usuario</template>
              <div class="table-scroll">
                <el-table :data="downloadStats.top_users" size="small" empty-text="Sin datos en este periodo">
                  <el-table-column label="Usuario" min-width="160" show-overflow-tooltip>
                    <template #default="{ row }">{{ row.name }} <span class="dim">· {{ row.email }}</span></template>
                  </el-table-column>
                  <el-table-column prop="downloads" label="Descargas" width="100" align="right" />
                  <el-table-column label="Volumen" width="100" align="right">
                    <template #default="{ row }">{{ formatBytes(row.bytes) }}</template>
                  </el-table-column>
                </el-table>
              </div>
            </el-card>
          </el-col>
        </el-row>

        <el-card class="chart-card">
          <template #header>Últimas descargas</template>
          <div class="table-scroll">
            <el-table :data="downloads" size="small" empty-text="Sin datos en este periodo">
              <el-table-column label="Fecha" width="150">
                <template #default="{ row }">{{ formatDateTime(row.downloaded_at) }}</template>
              </el-table-column>
              <el-table-column label="Usuario" min-width="140" show-overflow-tooltip>
                <template #default="{ row }">{{ row.user?.name || '—' }}</template>
              </el-table-column>
              <el-table-column label="Contenido" min-width="180" show-overflow-tooltip>
                <template #default="{ row }">{{ row.content?.title || '—' }}</template>
              </el-table-column>
              <el-table-column label="Tamaño" width="100" align="right">
                <template #default="{ row }">{{ formatBytes(row.file_size || 0) }}</template>
              </el-table-column>
            </el-table>
          </div>
          <el-pagination
            v-if="downloadsTotal > SESSIONS_PER_PAGE"
            class="pagination"
            layout="prev, pager, next"
            size="small"
            :total="downloadsTotal"
            :page-size="SESSIONS_PER_PAGE"
            :current-page="downloadsPage"
            @current-change="loadDownloads"
          />
        </el-card>
      </div>
      <el-skeleton v-else-if="downloadStatsLoading" :rows="6" animated />

      <div class="section-header collections-header">
        <h2 class="section-title">Radio</h2>
      </div>

      <el-alert v-if="radioStatsError" type="error" :title="radioStatsError" show-icon :closable="false" class="error" />

      <div v-if="radioStats" class="stats-body" :class="{ 'is-refreshing': radioStatsLoading }">
        <el-row :gutter="16" class="cards">
          <el-col v-for="tile in radioTiles" :key="tile.label" :xs="12" :md="6">
            <el-card class="tile">
              <div class="stat-label">{{ tile.label }}</div>
              <div class="stat-value">{{ tile.value }}</div>
              <div v-if="tile.hint" class="stat-hint">{{ tile.hint }}</div>
            </el-card>
          </el-col>
        </el-row>

        <el-card class="chart-card">
          <template #header>
            <div class="card-header">
              <span>Tiempo escuchado por {{ bucketNoun }}</span>
              <el-button size="small" text @click="showRadioTable = !showRadioTable">
                {{ showRadioTable ? 'Ver gráfica' : 'Ver tabla' }}
              </el-button>
            </div>
          </template>
          <div v-if="showRadioTable" class="table-scroll">
            <el-table :data="radioRows" size="small" max-height="260">
              <el-table-column prop="fullLabel" :label="bucketHeader" />
              <el-table-column label="Tiempo escuchado" align="right">
                <template #default="{ row }">{{ formatDuration(row.listening_seconds) }}</template>
              </el-table-column>
              <el-table-column prop="peak_listeners" label="Pico de oyentes" align="right" />
            </el-table>
          </div>
          <ColumnChart
            v-else
            :points="radioPoints"
            :max-labels="isMonthly ? 12 : 7"
            :format-value="formatMinutes"
            :aria-label="`Tiempo escuchado de la radio por ${bucketNoun}`"
          />
        </el-card>

        <el-row :gutter="16" class="cards">
          <el-col :xs="24" :lg="14">
            <el-card class="chart-card">
              <template #header>Media de oyentes por hora del día</template>
              <ColumnChart
                :points="radioHourPoints"
                :max-labels="12"
                :format-value="formatListeners"
                aria-label="Media de oyentes de la radio por hora del día"
              />
            </el-card>
          </el-col>
          <el-col :xs="24" :lg="10">
            <el-card class="chart-card">
              <template #header>Pistas más escuchadas</template>
              <BarList :items="radioTrackItems" :format-value="formatMinutes" />
            </el-card>
          </el-col>
        </el-row>
      </div>
      <el-skeleton v-else-if="radioStatsLoading" :rows="6" animated />
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { useAuthStore } from '@/stores/auth'
import { genreService } from '@/services/genreService'
import { commentService } from '@/services/commentService'
import { userService } from '@/services/userService'
import { playbackStatsService } from '@/services/playbackStatsService'
import { collectionService } from '@/services/collectionService'
import { downloadStatsService } from '@/services/downloadStatsService'
import { radioStatsService } from '@/services/radioStatsService'
import { diskUsageService } from '@/services/diskUsageService'
import ColumnChart from '@/components/charts/ColumnChart.vue'
import BarList from '@/components/charts/BarList.vue'

// Con "Año" (o un rango personalizado largo) se agrupa por mes en lugar de por día
const RANGE_PRESETS = [
  { value: 7, label: '7 días' },
  { value: 30, label: '30 días' },
  { value: 90, label: '90 días' },
  { value: 'year', label: 'Año' },
  { value: 'custom', label: 'Rango' },
]

// Mismo umbral que BuildsStatsTimeline::MAX_DAILY_RANGE_DAYS en el backend
const MAX_DAILY_RANGE_DAYS = 92

const TYPE_LABELS = {
  movie: 'Películas',
  serie: 'Series',
  album: 'Álbumes',
  music: 'Música',
  document: 'Documentos',
  archive: 'Compactados',
}

// Documentos y compactados no se reproducen: solo aparecen en las descargas
const PLAYBACK_TYPES = ['movie', 'serie', 'album', 'music']

const SESSIONS_PER_PAGE = 10
// El PDF lista todos los contenidos del periodo, no solo el top 10 del dashboard
const EXPORT_CONTENT_LIMIT = 1000

const auth = useAuthStore()
const genresCount = ref('—')
const pendingComments = ref('—')
const disk = ref(null)
// Si se vigilan varios discos, se muestra el más lleno
const diskMain = computed(() =>
  disk.value?.disks.reduce((max, d) => (!max || d.percent > max.percent ? d : max), null),
)
const usersCount = ref('—')

const CURRENT_YEAR = new Date().getFullYear()
const yearOptions = Array.from({ length: 5 }, (_, i) => CURRENT_YEAR - i)

const filters = reactive({ period: 30, year: CURRENT_YEAR, range: lastDaysRange(30), type: '', downloadType: '' })
const stats = ref(null)
const statsLoading = ref(false)
const statsError = ref('')
const showDailyTable = ref(false)

const collectionStats = ref(null)
const collectionStatsLoading = ref(false)
const collectionStatsError = ref('')
const showVisitsTable = ref(false)

const downloadStats = ref(null)
const downloadStatsLoading = ref(false)
const downloadStatsError = ref('')
const showDownloadsTable = ref(false)
const downloads = ref([])
const downloadsTotal = ref(0)
const downloadsPage = ref(1)

const radioStats = ref(null)
const radioStatsLoading = ref(false)
const radioStatsError = ref('')
const showRadioTable = ref(false)
const exporting = ref(false)

const tiles = computed(() => {
  const s = stats.value.summary
  return [
    { label: 'Reproducciones', value: s.plays.toLocaleString() },
    { label: 'Usuarios únicos', value: s.unique_viewers.toLocaleString() },
    { label: 'Tiempo reproducido', value: formatDuration(s.seconds_watched) },
    {
      label: 'Completadas',
      value: `${s.completion_rate.toLocaleString()} %`,
      hint: `${s.completed.toLocaleString()} de ${s.plays.toLocaleString()}`,
    },
  ]
})

const isMonthly = computed(
  () => filters.period === 'year' || (filters.period === 'custom' && rangeLengthDays(filters.range) > MAX_DAILY_RANGE_DAYS)
)
const bucketNoun = computed(() => (isMonthly.value ? 'mes' : 'día'))
const bucketHeader = computed(() => (isMonthly.value ? 'Mes' : 'Día'))

const dailyRows = computed(() => withPeriodLabels(stats.value.timeline))

const dailyPoints = computed(() =>
  dailyRows.value.map((d) => ({ key: d.period, label: d.shortLabel, tooltipLabel: d.fullLabel, value: d.plays }))
)

const topContentItems = computed(() =>
  stats.value.top_content.map((c) => ({
    key: c.id,
    label: c.title,
    value: c.plays,
    tooltip: `${c.title} · ${TYPE_LABELS[c.type] || c.type} · ${c.unique_viewers} usuarios · ${formatDuration(c.seconds_watched)}`,
  }))
)

const byTypeItems = computed(() =>
  stats.value.by_type.map((t) => ({ key: t.type, label: TYPE_LABELS[t.type] || t.type, value: t.plays }))
)

const collectionTiles = computed(() => {
  const s = collectionStats.value.summary
  return [
    { label: 'Visitas', value: s.visits.toLocaleString() },
    { label: 'Visitantes únicos', value: s.unique_visitors.toLocaleString() },
  ]
})

const visitRows = computed(() => withPeriodLabels(collectionStats.value.timeline))

const visitPoints = computed(() =>
  visitRows.value.map((d) => ({ key: d.period, label: d.shortLabel, tooltipLabel: d.fullLabel, value: d.visits }))
)

const topCollectionItems = computed(() =>
  collectionStats.value.top_collections.map((c) => ({
    key: c.id,
    label: c.name,
    value: c.visits,
    tooltip: `${c.name} · ${c.unique_visitors} visitantes únicos · ${c.total_visits.toLocaleString()} visitas en total`,
  }))
)

const downloadTiles = computed(() => {
  const s = downloadStats.value.summary
  return [
    { label: 'Descargas', value: s.downloads.toLocaleString() },
    { label: 'Usuarios únicos', value: s.unique_users.toLocaleString() },
    { label: 'Contenidos distintos', value: s.unique_contents.toLocaleString() },
    { label: 'Volumen descargado', value: formatBytes(s.bytes) },
  ]
})

const downloadRows = computed(() => withPeriodLabels(downloadStats.value.timeline))

const downloadPoints = computed(() =>
  downloadRows.value.map((d) => ({ key: d.period, label: d.shortLabel, tooltipLabel: d.fullLabel, value: d.downloads }))
)

const downloadContentItems = computed(() =>
  downloadStats.value.top_content.map((c) => ({
    key: c.id,
    label: c.title,
    value: c.downloads,
    tooltip: `${c.title} · ${TYPE_LABELS[c.type] || c.type} · ${c.unique_users} usuarios`,
  }))
)

const downloadTypeItems = computed(() =>
  downloadStats.value.by_type.map((t) => ({
    key: t.type,
    label: TYPE_LABELS[t.type] || t.type,
    value: t.downloads,
    tooltip: `${TYPE_LABELS[t.type] || t.type} · ${formatBytes(t.bytes)}`,
  }))
)

const downloadGenreItems = computed(() =>
  downloadStats.value.by_genre.map((g) => ({ key: g.id ?? 'none', label: g.name, value: g.downloads }))
)

const downloadCollectionItems = computed(() =>
  downloadStats.value.by_collection.map((c) => ({
    key: c.id,
    label: c.name,
    value: c.downloads,
    tooltip: `${c.name} · ${c.unique_users} usuarios`,
  }))
)

const radioTiles = computed(() => {
  const s = radioStats.value.summary
  return [
    {
      label: 'Oyentes ahora',
      value: s.live ? s.current_listeners.toLocaleString() : '—',
      hint: s.live ? 'En directo' : 'La emisora no está emitiendo',
    },
    { label: 'Pico de oyentes', value: s.peak_listeners.toLocaleString() },
    { label: 'Media de oyentes', value: formatListeners(s.avg_listeners), hint: 'Mientras la emisora está al aire' },
    { label: 'Tiempo escuchado', value: formatDuration(s.listening_seconds), hint: `${formatDuration(s.on_air_seconds)} al aire` },
  ]
})

const radioRows = computed(() => withPeriodLabels(radioStats.value.timeline))

// En minutos para que el eje de la gráfica muestre enteros
const radioPoints = computed(() =>
  radioRows.value.map((d) => ({
    key: d.period,
    label: d.shortLabel,
    tooltipLabel: `${d.fullLabel} · pico de ${d.peak_listeners} oyentes`,
    value: Math.round(d.listening_seconds / 60),
  }))
)

const radioHourPoints = computed(() =>
  radioStats.value.by_hour.map((h) => ({
    key: h.hour,
    label: `${h.hour}h`,
    tooltipLabel: `${String(h.hour).padStart(2, '0')}:00 – ${String(h.hour).padStart(2, '0')}:59`,
    value: h.avg_listeners,
  }))
)

const radioTrackItems = computed(() =>
  radioStats.value.top_tracks.map((t) => ({
    key: t.title,
    label: t.title,
    value: Math.round(t.listening_seconds / 60),
    tooltip: `${t.title} · pico de ${t.peak_listeners} oyentes`,
  }))
)

// period llega como 'YYYY-MM-DD' (por día) o 'YYYY-MM' (por mes)
function withPeriodLabels(timeline) {
  return timeline.map((d) => {
    const monthly = d.period.length === 7
    const date = new Date(`${monthly ? `${d.period}-01` : d.period}T00:00:00`)
    return {
      ...d,
      shortLabel: monthly
        ? date.toLocaleDateString('es', { month: 'short' })
        : date.toLocaleDateString('es', { day: '2-digit', month: '2-digit' }),
      fullLabel: monthly
        ? date.toLocaleDateString('es', { month: 'long', year: 'numeric' })
        : date.toLocaleDateString('es', { weekday: 'short', day: 'numeric', month: 'short' }),
    }
  })
}

function periodParams() {
  if (filters.period === 'year') return { year: filters.year }
  if (filters.period === 'custom') {
    const [from, to] = filters.range
    // group explícito para que el agrupado coincida con isMonthly
    return { from, to, group: isMonthly.value ? 'month' : 'day' }
  }
  const [from, to] = lastDaysRange(filters.period)
  return { from, to }
}

function lastDaysRange(days) {
  const to = new Date()
  const from = new Date()
  from.setDate(to.getDate() - (days - 1))
  return [toDateParam(from), toDateParam(to)]
}

function rangeLengthDays([from, to]) {
  return Math.round((new Date(`${to}T00:00:00`) - new Date(`${from}T00:00:00`)) / 86400000)
}

function isFutureDate(date) {
  return date > new Date()
}

function rangeParams() {
  const params = periodParams()
  if (filters.type) params.type = filters.type
  return params
}

function downloadParams() {
  const params = periodParams()
  if (filters.downloadType) params.type = filters.downloadType
  return params
}

function toDateParam(date) {
  const pad = (n) => String(n).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

async function loadStats() {
  statsLoading.value = true
  statsError.value = ''
  try {
    stats.value = await playbackStatsService.summary(rangeParams())
  } catch {
    statsError.value = 'No se pudieron cargar las estadísticas de reproducción'
  } finally {
    statsLoading.value = false
  }
}

async function loadCollectionStats() {
  collectionStatsLoading.value = true
  collectionStatsError.value = ''
  try {
    collectionStats.value = await collectionService.stats(periodParams())
  } catch {
    collectionStatsError.value = 'No se pudieron cargar las visitas a colecciones'
  } finally {
    collectionStatsLoading.value = false
  }
}

async function loadDownloadStats() {
  downloadStatsLoading.value = true
  downloadStatsError.value = ''
  try {
    const [summary] = await Promise.all([downloadStatsService.summary(downloadParams()), loadDownloads(1)])
    downloadStats.value = summary
  } catch {
    downloadStatsError.value = 'No se pudieron cargar las estadísticas de descargas'
  } finally {
    downloadStatsLoading.value = false
  }
}

async function loadDownloads(page) {
  const result = await downloadStatsService.downloads({ ...downloadParams(), page, per_page: SESSIONS_PER_PAGE })
  downloads.value = result.data
  downloadsTotal.value = result.total
  downloadsPage.value = page
}

async function loadRadioStats() {
  radioStatsLoading.value = true
  radioStatsError.value = ''
  try {
    radioStats.value = await radioStatsService.summary(periodParams())
  } catch {
    radioStatsError.value = 'No se pudieron cargar las estadísticas de la radio'
  } finally {
    radioStatsLoading.value = false
  }
}

function loadAllStats() {
  loadStats()
  loadCollectionStats()
  loadDownloadStats()
  loadRadioStats()
}

function periodLabel() {
  if (filters.period === 'year') return `Año ${filters.year}`
  const [from, to] = filters.period === 'custom' ? filters.range : lastDaysRange(filters.period)
  const format = (d) => new Date(`${d}T00:00:00`).toLocaleDateString('es', { day: 'numeric', month: 'short', year: 'numeric' })
  return `${format(from)} – ${format(to)}`
}

async function exportPdf() {
  exporting.value = true
  try {
    // El informe es por contenido: no incluye listados de usuarios
    const [{ exportDashboardPdf }, playbackByContent, downloadsByContent] = await Promise.all([
      import('@/utils/dashboardPdf'),
      stats.value ? playbackStatsService.summary({ ...rangeParams(), content_limit: EXPORT_CONTENT_LIMIT }) : null,
      downloadStats.value ? downloadStatsService.summary({ ...downloadParams(), content_limit: EXPORT_CONTENT_LIMIT }) : null,
    ])

    const overview = [
      { label: 'Géneros', value: genresCount.value },
      { label: 'Comentarios pendientes', value: pendingComments.value },
      { label: 'Usuarios', value: usersCount.value },
    ]
    if (diskMain.value) {
      overview.push({
        label: `Almacenamiento (límite ${disk.value.limit_percent}%)`,
        value: formatPercent(diskMain.value.percent),
        hint: `${formatBytes(diskMain.value.free)} libres de ${formatBytes(diskMain.value.total)}`,
      })
    }

    const sections = []
    const typeSuffix = filters.type ? ` · ${TYPE_LABELS[filters.type]}` : ''

    if (stats.value) {
      const s = stats.value
      sections.push({
        title: `Reproducciones${typeSuffix}`,
        tiles: tiles.value,
        chart: { title: `Reproducciones por ${bucketNoun.value}`, points: dailyPoints.value },
        tables: [
          {
            title: `Detalle por ${bucketNoun.value}`,
            head: [bucketHeader.value, 'Reproducciones', 'Tiempo reproducido'],
            align: ['left', 'right', 'right'],
            body: dailyRows.value.map((d) => [d.fullLabel, d.plays.toLocaleString(), formatDuration(d.seconds_watched)]),
          },
          {
            title: 'Reproducciones por contenido',
            head: ['Contenido', 'Tipo', 'Reproducciones', 'Usuarios únicos', 'Tiempo'],
            align: ['left', 'left', 'right', 'right', 'right'],
            body: playbackByContent.top_content.map((c) => [
              c.title,
              TYPE_LABELS[c.type] || c.type,
              c.plays.toLocaleString(),
              c.unique_viewers.toLocaleString(),
              formatDuration(c.seconds_watched),
            ]),
          },
          {
            title: 'Reproducciones por tipo',
            head: ['Tipo', 'Reproducciones'],
            align: ['left', 'right'],
            body: s.by_type.map((t) => [TYPE_LABELS[t.type] || t.type, t.plays.toLocaleString()]),
          },
        ],
      })
    }

    if (collectionStats.value) {
      sections.push({
        title: 'Visitas a colecciones',
        tiles: collectionTiles.value,
        chart: { title: `Visitas por ${bucketNoun.value}`, points: visitPoints.value },
        tables: [
          {
            title: `Detalle por ${bucketNoun.value}`,
            head: [bucketHeader.value, 'Visitas'],
            align: ['left', 'right'],
            body: visitRows.value.map((d) => [d.fullLabel, d.visits.toLocaleString()]),
          },
          {
            title: 'Colecciones más visitadas',
            head: ['Colección', 'Visitas', 'Visitantes únicos', 'Visitas en total'],
            align: ['left', 'right', 'right', 'right'],
            body: collectionStats.value.top_collections.map((c) => [
              c.name,
              c.visits.toLocaleString(),
              c.unique_visitors.toLocaleString(),
              c.total_visits.toLocaleString(),
            ]),
          },
        ],
      })
    }

    if (downloadStats.value) {
      const d = downloadStats.value
      sections.push({
        title: `Descargas${filters.downloadType ? ` · ${TYPE_LABELS[filters.downloadType]}` : ''}`,
        tiles: downloadTiles.value,
        chart: { title: `Descargas por ${bucketNoun.value}`, points: downloadPoints.value },
        tables: [
          {
            title: `Detalle por ${bucketNoun.value}`,
            head: [bucketHeader.value, 'Descargas'],
            align: ['left', 'right'],
            body: downloadRows.value.map((r) => [r.fullLabel, r.downloads.toLocaleString()]),
          },
          {
            title: 'Descargas por contenido',
            head: ['Contenido', 'Tipo', 'Descargas', 'Usuarios únicos', 'Volumen'],
            align: ['left', 'left', 'right', 'right', 'right'],
            body: downloadsByContent.top_content.map((c) => [
              c.title,
              TYPE_LABELS[c.type] || c.type,
              c.downloads.toLocaleString(),
              c.unique_users.toLocaleString(),
              formatBytes(c.bytes),
            ]),
          },
          {
            title: 'Descargas por tipo',
            head: ['Tipo', 'Descargas', 'Volumen'],
            align: ['left', 'right', 'right'],
            body: d.by_type.map((t) => [TYPE_LABELS[t.type] || t.type, t.downloads.toLocaleString(), formatBytes(t.bytes)]),
          },
          {
            title: 'Descargas por género',
            head: ['Género', 'Descargas'],
            align: ['left', 'right'],
            body: d.by_genre.map((g) => [g.name, g.downloads.toLocaleString()]),
          },
          {
            title: 'Descargas por colección',
            head: ['Colección', 'Descargas', 'Usuarios'],
            align: ['left', 'right', 'right'],
            body: d.by_collection.map((c) => [c.name, c.downloads.toLocaleString(), c.unique_users.toLocaleString()]),
          },
        ],
      })
    }

    if (radioStats.value) {
      const r = radioStats.value
      sections.push({
        title: 'Radio',
        // "Oyentes ahora" no tiene sentido en un informe de un periodo
        tiles: radioTiles.value.slice(1),
        chart: { title: `Minutos escuchados por ${bucketNoun.value}`, points: radioPoints.value },
        tables: [
          {
            title: `Detalle por ${bucketNoun.value}`,
            head: [bucketHeader.value, 'Tiempo escuchado', 'Pico de oyentes'],
            align: ['left', 'right', 'right'],
            body: radioRows.value.map((d) => [d.fullLabel, formatDuration(d.listening_seconds), d.peak_listeners.toLocaleString()]),
          },
          {
            title: 'Media de oyentes por hora del día',
            head: ['Hora', 'Media de oyentes'],
            align: ['left', 'right'],
            body: r.by_hour.map((h) => [`${String(h.hour).padStart(2, '0')}:00`, formatListeners(h.avg_listeners)]),
          },
          {
            title: 'Pistas más escuchadas',
            head: ['Pista', 'Tiempo escuchado', 'Pico de oyentes'],
            align: ['left', 'right', 'right'],
            body: r.top_tracks.map((t) => [t.title, formatDuration(t.listening_seconds), t.peak_listeners.toLocaleString()]),
          },
        ],
      })
    }

    const [from, to] = periodParams().year ? [String(filters.year), ''] : [periodParams().from, periodParams().to]
    await exportDashboardPdf({
      periodLabel: periodLabel(),
      overview,
      sections,
      fileName: `dashboard-mochila_${to ? `${from}_${to}` : from}.pdf`,
    })
  } catch {
    ElMessage.error('No se pudo generar el PDF')
  } finally {
    exporting.value = false
  }
}

function formatDuration(totalSeconds) {
  if (totalSeconds < 60) return `${totalSeconds} s`
  const hours = Math.floor(totalSeconds / 3600)
  const minutes = Math.floor((totalSeconds % 3600) / 60)
  if (!hours) return `${minutes} min`
  return `${hours.toLocaleString()} h ${minutes} min`
}

function formatMinutes(minutes) {
  return formatDuration(minutes * 60)
}

function formatListeners(value) {
  return value.toLocaleString('es', { maximumFractionDigits: 1 })
}

function formatBytes(bytes) {
  if (bytes < 1024) return `${bytes} B`
  const units = ['KB', 'MB', 'GB', 'TB']
  let value = bytes / 1024
  let unit = 0
  while (value >= 1024 && unit < units.length - 1) {
    value /= 1024
    unit++
  }
  return `${value.toLocaleString('es', { maximumFractionDigits: 1 })} ${units[unit]}`
}

function formatPercent(value) {
  return `${value.toLocaleString('es', { maximumFractionDigits: 1 })}%`
}

function formatDateTime(value) {
  return new Date(value).toLocaleString('es', { dateStyle: 'short', timeStyle: 'short' })
}

onMounted(async () => {
  if (auth.isAdmin) loadAllStats()

  diskUsageService.get().then((data) => (disk.value = data)).catch(() => {})

  const genres = await genreService.list()
  genresCount.value = genres.length

  const comments = await commentService.list('pending')
  pendingComments.value = comments.total

  if (auth.isAdmin) {
    const users = await userService.list()
    usersCount.value = users.total
  }
})
</script>

<style scoped>
.title {
  margin-bottom: 1.2rem;
}

.cards {
  row-gap: 1rem;
}

.stat-label {
  color: var(--text-dim);
  font-size: 0.85rem;
}

.stat-value {
  font-size: 2rem;
  font-weight: 700;
  margin-top: 0.4rem;
}

.stat-hint {
  color: var(--text-dim);
  font-size: 0.8rem;
  margin-top: 0.2rem;
}

.playback {
  margin-top: 2rem;
}

.section-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 1rem;
}

.collections-header {
  margin-top: 2rem;
}

.section-title {
  font-size: 1.25rem;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-bottom: 1rem;
}

.filter-select {
  width: 180px;
}

.year-select {
  width: 110px;
}

.range-picker {
  max-width: 300px;
}

.export-button {
  margin-left: auto;
}

.error {
  margin-bottom: 1rem;
}

/* Al refrescar se conserva la vista anterior atenuada, sin saltos */
.stats-body {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  transition: opacity 0.15s ease;
}

.stats-body.is-refreshing {
  opacity: 0.55;
}

.tile,
.chart-card {
  height: 100%;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.dim {
  color: var(--text-dim);
}

.pagination {
  margin-top: 0.8rem;
  justify-content: center;
}

@media (max-width: 640px) {
  .stat-value {
    font-size: 1.5rem;
  }

  .filter-select {
    width: 100%;
  }
}
</style>
