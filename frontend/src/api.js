const config = () => window.__APP_CONFIG__ || { apiBaseUrl: '/api/v1', apiToken: '' }

function buildQuery(params) {
  if (!params) {
    return ''
  }

  const searchParams = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== null) {
      searchParams.set(key, String(value))
    }
  }

  const query = searchParams.toString()
  return query ? `?${query}` : ''
}

export async function api(path, options = {}) {
  const { apiBaseUrl, apiToken } = config()
  const { params, body, headers, ...fetchOptions } = options

  const requestHeaders = {
    Accept: 'application/json',
    Authorization: `Bearer ${apiToken}`,
    ...(headers || {}),
  }

  let requestBody
  if (body !== undefined) {
    requestHeaders['Content-Type'] = 'application/json'
    requestBody = JSON.stringify(body)
  }

  const response = await fetch(`${apiBaseUrl}${path}${buildQuery(params)}`, {
    ...fetchOptions,
    headers: requestHeaders,
    body: requestBody,
  })

  const payload = response.status === 204
    ? null
    : await response.json().catch(() => ({}))

  if (!response.ok) {
    const message = payload?.error?.message || `HTTP ${response.status}`
    const error = new Error(message)
    error.status = response.status
    error.payload = payload
    throw error
  }

  return payload
}
