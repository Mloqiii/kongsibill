export const DEMO = Boolean(import.meta.env?.VITE_DEMO)

// Laravel puts a CSRF token in a cookie called XSRF-TOKEN. For every POST we must send it
// back in the X-XSRF-TOKEN header, otherwise Laravel answers "419 Page Expired".
function xsrf() {
  const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)
  return m ? decodeURIComponent(m[1]) : ''
}

export async function api(path, { method = 'GET', body } = {}) {
  if (import.meta.env.VITE_DEMO) return (await import('./demo.js')).handle(path, method, body)

  const res = await fetch(path, {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-XSRF-TOKEN': xsrf(),
    },
    body: body ? JSON.stringify(body) : undefined,
  })
  if (res.status === 204) return null
  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    const err = new Error(data.message || `Request failed (${res.status})`)
    err.status = res.status
    err.data = data
    throw err
  }
  return data
}
