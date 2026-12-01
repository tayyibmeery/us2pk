// src/utils/chartFormat.ts
// Number formatting shared by the dashboard and the chart components.

export type ValueFormat = 'number' | 'currency' | 'compact' | 'percent'

const trimZero = (s: string) => s.replace(/\.0$/, '')

/** 1250 -> 1.3K, 4200000 -> 4.2M */
export function compact(value: number): string {
  const n = Number(value) || 0
  const abs = Math.abs(n)
  if (abs >= 1e9) return trimZero((n / 1e9).toFixed(1)) + 'B'
  if (abs >= 1e6) return trimZero((n / 1e6).toFixed(1)) + 'M'
  if (abs >= 1e3) return trimZero((n / 1e3).toFixed(1)) + 'K'
  return String(Math.round(n))
}

export function number(value: number): string {
  return (Number(value) || 0).toLocaleString('en-PK', { maximumFractionDigits: 0 })
}

/** Rs 1,234,567 */
export function pkr(value: number): string {
  const n = Number(value) || 0
  const sign = n < 0 ? '-' : ''
  return `${sign}Rs ${Math.abs(Math.round(n)).toLocaleString('en-PK')}`
}

/** Rs 4.2M */
export function compactPKR(value: number): string {
  const n = Number(value) || 0
  return `${n < 0 ? '-' : ''}Rs ${compact(Math.abs(n))}`
}

/** Short labels for chart axes. */
export function axisFormatter(format: ValueFormat) {
  return (val: number | string) => {
    const n = Number(val)
    if (Number.isNaN(n)) return String(val)
    if (format === 'currency') return compactPKR(n)
    if (format === 'compact') return compact(n)
    if (format === 'percent') return `${Math.round(n)}%`
    return number(n)
  }
}

/** Full values for tooltips. */
export function tooltipFormatter(format: ValueFormat) {
  return (val: number | string) => {
    const n = Number(val)
    if (Number.isNaN(n)) return String(val)
    if (format === 'currency') return pkr(n)
    if (format === 'percent') return `${n.toFixed(1)}%`
    return number(n)
  }
}
