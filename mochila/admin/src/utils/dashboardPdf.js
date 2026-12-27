import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'
import logoUrl from '@/assets/logo.png'

// Informe PDF del dashboard: se dibuja con jsPDF a partir de los datos (no es
// una captura de pantalla), así el texto es seleccionable y las tablas se paginan.

const MARGIN = 14
const BRAND = [107, 45, 145]
const TEXT = [33, 33, 33]
const DIM = [120, 120, 120]
const BORDER = [225, 225, 230]
const LOGO_HEIGHT = 14

function loadImage(url) {
  return new Promise((resolve, reject) => {
    const img = new Image()
    img.onload = () => resolve(img)
    img.onerror = reject
    img.src = url
  })
}

/**
 * @param {object} report
 * @param {string} report.periodLabel           Texto del periodo filtrado
 * @param {Array<{label, value, hint?}>} report.overview   Tarjetas generales
 * @param {Array<{title, tiles?, chart?, tables?}>} report.sections
 *   chart: { title, points: [{label, value}] }
 *   tables: [{ title, head: string[], body: string[][], align?: ('left'|'right')[], note? }]
 * @param {string} report.fileName
 */
export async function exportDashboardPdf(report) {
  const doc = new jsPDF({ unit: 'mm', format: 'a4' })
  const pageWidth = doc.internal.pageSize.getWidth()
  const pageHeight = doc.internal.pageSize.getHeight()
  const contentWidth = pageWidth - MARGIN * 2
  const logo = await loadImage(logoUrl).catch(() => null)

  let y = MARGIN

  const ensureSpace = (height) => {
    if (y + height > pageHeight - MARGIN - 6) {
      doc.addPage()
      y = MARGIN
    }
  }

  // Cabecera
  if (logo) {
    const logoWidth = (logo.width / logo.height) * LOGO_HEIGHT
    doc.addImage(logo, 'PNG', MARGIN, y, logoWidth, LOGO_HEIGHT)
  }
  doc.setFont('helvetica', 'bold')
  doc.setFontSize(16)
  doc.setTextColor(...TEXT)
  doc.text('Informe del dashboard', pageWidth - MARGIN, y + 5, { align: 'right' })
  doc.setFont('helvetica', 'normal')
  doc.setFontSize(9)
  doc.setTextColor(...DIM)
  doc.text(`Periodo: ${report.periodLabel}`, pageWidth - MARGIN, y + 10, { align: 'right' })
  doc.text(
    `Generado: ${new Date().toLocaleString('es', { dateStyle: 'long', timeStyle: 'short' })}`,
    pageWidth - MARGIN,
    y + 14,
    { align: 'right' },
  )
  y += LOGO_HEIGHT + 4
  doc.setDrawColor(...BRAND)
  doc.setLineWidth(0.6)
  doc.line(MARGIN, y, pageWidth - MARGIN, y)
  y += 8

  const sectionTitle = (title) => {
    ensureSpace(14)
    doc.setFont('helvetica', 'bold')
    doc.setFontSize(13)
    doc.setTextColor(...BRAND)
    doc.text(title, MARGIN, y)
    y += 6
  }

  const subTitle = (title) => {
    doc.setFont('helvetica', 'bold')
    doc.setFontSize(10)
    doc.setTextColor(...TEXT)
    doc.text(title, MARGIN, y)
    y += 3
  }

  const tiles = (items) => {
    const perRow = 4
    const gap = 4
    const width = (contentWidth - gap * (perRow - 1)) / perRow
    const height = 18
    for (let i = 0; i < items.length; i += perRow) {
      ensureSpace(height + gap)
      items.slice(i, i + perRow).forEach((tile, j) => {
        const x = MARGIN + j * (width + gap)
        doc.setDrawColor(...BORDER)
        doc.setLineWidth(0.3)
        doc.roundedRect(x, y, width, height, 1.5, 1.5)
        doc.setFont('helvetica', 'normal')
        doc.setFontSize(7.5)
        doc.setTextColor(...DIM)
        doc.text(tile.label, x + 3, y + 5, { maxWidth: width - 6 })
        doc.setFont('helvetica', 'bold')
        doc.setFontSize(13)
        doc.setTextColor(...TEXT)
        doc.text(String(tile.value), x + 3, y + 12)
        if (tile.hint) {
          doc.setFont('helvetica', 'normal')
          doc.setFontSize(7)
          doc.setTextColor(...DIM)
          doc.text(tile.hint, x + 3, y + 16, { maxWidth: width - 6 })
        }
      })
      y += height + gap
    }
    y += 2
  }

  const columnChart = ({ title, points }) => {
    const height = 48
    ensureSpace(height + 14)
    subTitle(title)
    y += 2

    const left = MARGIN + 10
    const plotWidth = pageWidth - MARGIN - left
    const plotHeight = height - 8
    const max = Math.max(1, ...points.map((p) => p.value))

    doc.setFont('helvetica', 'normal')
    doc.setFontSize(6.5)
    doc.setTextColor(...DIM)
    doc.setDrawColor(...BORDER)
    doc.setLineWidth(0.2)
    for (const fraction of [0, 0.5, 1]) {
      const lineY = y + plotHeight - plotHeight * fraction
      doc.line(left, lineY, left + plotWidth, lineY)
      doc.text(formatTick(max * fraction), left - 2, lineY + 1, { align: 'right' })
    }

    const band = plotWidth / Math.max(1, points.length)
    const barWidth = Math.max(0.4, band * 0.7)
    const labelEvery = Math.ceil(points.length / 12)
    points.forEach((point, i) => {
      const barHeight = (point.value / max) * plotHeight
      const x = left + i * band + (band - barWidth) / 2
      // En PDF el color de texto es el de relleno: hay que fijarlo en cada barra
      doc.setFillColor(...BRAND)
      if (barHeight > 0) doc.rect(x, y + plotHeight - barHeight, barWidth, barHeight, 'F')
      if (i % labelEvery === 0) {
        doc.text(point.label, left + i * band + band / 2, y + plotHeight + 4, { align: 'center' })
      }
    })
    y += height + 4
  }

  const table = ({ title, head, body, align = [], note }) => {
    ensureSpace(22)
    subTitle(title)
    const columnStyles = Object.fromEntries(align.map((a, i) => [i, { halign: a }]))
    autoTable(doc, {
      startY: y,
      head: [head],
      body: body.length ? body : [[{ content: 'Sin datos en este periodo', colSpan: head.length, styles: { textColor: DIM } }]],
      margin: { left: MARGIN, right: MARGIN },
      styles: { font: 'helvetica', fontSize: 8, cellPadding: 1.6, textColor: TEXT, lineColor: BORDER, lineWidth: 0.1 },
      headStyles: { fillColor: BRAND, textColor: 255, fontStyle: 'bold' },
      alternateRowStyles: { fillColor: [248, 246, 251] },
      columnStyles,
      // Las cabeceras de columna se alinean igual que sus datos
      didParseCell: (data) => {
        if (data.section === 'head' && align[data.column.index]) data.cell.styles.halign = align[data.column.index]
      },
    })
    y = doc.lastAutoTable.finalY + 2
    if (note) {
      doc.setFont('helvetica', 'italic')
      doc.setFontSize(7.5)
      doc.setTextColor(...DIM)
      doc.text(note, MARGIN, y + 2)
      y += 4
    }
    y += 5
  }

  sectionTitle('Resumen general')
  tiles(report.overview)

  for (const section of report.sections) {
    y += 2
    sectionTitle(section.title)
    if (section.tiles?.length) tiles(section.tiles)
    if (section.chart) columnChart(section.chart)
    for (const t of section.tables || []) table(t)
  }

  // Pie con numeración en todas las páginas
  const pages = doc.getNumberOfPages()
  for (let page = 1; page <= pages; page++) {
    doc.setPage(page)
    doc.setFont('helvetica', 'normal')
    doc.setFontSize(7.5)
    doc.setTextColor(...DIM)
    doc.text('Mochila · Informe del dashboard', MARGIN, pageHeight - 8)
    doc.text(`Página ${page} de ${pages}`, pageWidth - MARGIN, pageHeight - 8, { align: 'right' })
  }

  doc.save(report.fileName)
}

function formatTick(value) {
  if (value >= 1000) return `${(value / 1000).toLocaleString('es', { maximumFractionDigits: 1 })}k`
  return Math.round(value).toLocaleString('es')
}
