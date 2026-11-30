const priceFormatter = new Intl.NumberFormat('ru-RU', {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

const dateFormatter = new Intl.DateTimeFormat('ru-RU', {
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  hour: '2-digit',
  minute: '2-digit',
})

export function formatPrice(value) {
  if (value === null || value === undefined || value === '') {
    return '—'
  }

  const number = Number(value)
  if (Number.isNaN(number)) {
    return '—'
  }

  return priceFormatter.format(number)
}

export function formatDate(value) {
  if (!value) {
    return '—'
  }

  const normalized = typeof value === 'string' ? value.replace(' ', 'T') : value
  const date = new Date(normalized)
  if (Number.isNaN(date.getTime())) {
    return String(value)
  }

  return dateFormatter.format(date)
}

export function extractFieldErrors(err) {
  const details = err?.payload?.error?.details
  if (!details || typeof details !== 'object' || Array.isArray(details)) {
    return {}
  }

  return details
}
