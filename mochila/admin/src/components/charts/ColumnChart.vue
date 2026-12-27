<template>
  <div ref="root" class="column-chart" :style="{ height: `${height}px` }">
    <svg :width="width" :height="height" role="img" :aria-label="ariaLabel">
      <g v-for="tick in ticks" :key="tick">
        <line class="grid" :x1="pad.left" :x2="width - pad.right" :y1="y(tick)" :y2="y(tick)" />
        <text class="tick" :x="pad.left - 8" :y="y(tick)" text-anchor="end" dominant-baseline="middle">
          {{ formatTick(tick) }}
        </text>
      </g>

      <path
        v-for="(point, i) in points"
        :key="point.key"
        class="bar"
        :class="{ 'is-active': i === activeIndex }"
        :d="barPath(i, point.value)"
      />

      <text
        v-for="i in labelIndexes"
        :key="`label-${i}`"
        class="tick"
        :x="bandCenter(i)"
        :y="height - pad.bottom + 18"
        text-anchor="middle"
      >
        {{ points[i].label }}
      </text>

      <!-- La banda completa es el área de hover, no solo la barra pintada -->
      <rect
        v-for="(point, i) in points"
        :key="`hit-${point.key}`"
        class="hit"
        :x="pad.left + i * band"
        :y="pad.top"
        :width="band"
        :height="plotHeight"
        tabindex="0"
        @pointerenter="activeIndex = i"
        @pointerleave="activeIndex = null"
        @focus="activeIndex = i"
        @blur="activeIndex = null"
      />
    </svg>

    <div
      v-if="active"
      class="tooltip"
      :style="{ left: `${bandCenter(activeIndex)}px`, top: `${y(active.value)}px` }"
    >
      <strong>{{ formatValue(active.value) }}</strong>
      <span>{{ active.tooltipLabel || active.label }}</span>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

// Columnas de una sola serie (p. ej. reproducciones por día), en SVG y sin
// dependencias. points: [{ key, label, tooltipLabel?, value }]
const props = defineProps({
  points: { type: Array, required: true },
  height: { type: Number, default: 240 },
  ariaLabel: { type: String, default: '' },
  formatValue: { type: Function, default: (v) => v.toLocaleString() },
  maxLabels: { type: Number, default: 7 },
})

const pad = { top: 16, right: 8, bottom: 28, left: 44 }
const root = ref(null)
const width = ref(600)
const activeIndex = ref(null)
let observer = null

const plotWidth = computed(() => Math.max(0, width.value - pad.left - pad.right))
const plotHeight = computed(() => props.height - pad.top - pad.bottom)
const band = computed(() => (props.points.length ? plotWidth.value / props.points.length : 0))
const barWidth = computed(() => Math.max(2, Math.min(24, band.value - 2)))

// Máximo "redondo" del eje para que las marcas queden en 0 / 5 / 10…
const niceMax = computed(() => {
  const max = Math.max(0, ...props.points.map((p) => p.value))
  if (max <= 4) return 4
  const magnitude = 10 ** Math.floor(Math.log10(max))
  const step = [1, 2, 2.5, 5, 10].find((s) => (s * magnitude * 4) >= max) * magnitude
  return step * 4
})
const ticks = computed(() => [0, 1, 2, 3, 4].map((i) => (niceMax.value / 4) * i))

const labelIndexes = computed(() => {
  const n = props.points.length
  if (!n) return []
  const every = Math.max(1, Math.ceil(n / props.maxLabels))
  return [...Array(n).keys()].filter((i) => i % every === 0)
})

const active = computed(() => (activeIndex.value === null ? null : props.points[activeIndex.value]))

function y(value) {
  return pad.top + plotHeight.value - (value / niceMax.value) * plotHeight.value
}

function bandCenter(i) {
  return pad.left + i * band.value + band.value / 2
}

function formatTick(value) {
  return Number.isInteger(value) ? value.toLocaleString() : ''
}

// Extremo superior redondeado (4px) y base recta sobre el eje
function barPath(i, value) {
  if (value <= 0) return ''
  const x = bandCenter(i) - barWidth.value / 2
  const base = y(0)
  const top = y(value)
  const r = Math.min(4, barWidth.value / 2, base - top)
  const w = barWidth.value
  return `M${x},${base} V${top + r} Q${x},${top} ${x + r},${top} H${x + w - r} Q${x + w},${top} ${x + w},${top + r} V${base} Z`
}

onMounted(() => {
  observer = new ResizeObserver(([entry]) => {
    width.value = entry.contentRect.width
  })
  observer.observe(root.value)
})

onBeforeUnmount(() => observer?.disconnect())
</script>

<style scoped>
.column-chart {
  position: relative;
  width: 100%;
}

svg {
  display: block;
  overflow: visible;
}

.grid {
  stroke: var(--chart-grid);
  stroke-width: 1;
}

.tick {
  fill: var(--text-dim);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
}

.bar {
  fill: var(--chart-series-1);
  transition: opacity 0.15s ease;
}

.bar.is-active {
  opacity: 0.8;
}

.hit {
  fill: transparent;
  outline: none;
  cursor: default;
}

.tooltip {
  position: absolute;
  transform: translate(-50%, calc(-100% - 8px));
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 0.35rem 0.6rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 6px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  font-size: 0.75rem;
  color: var(--text-dim);
  white-space: nowrap;
  pointer-events: none;
}

.tooltip strong {
  font-size: 0.9rem;
  color: var(--text);
}
</style>
