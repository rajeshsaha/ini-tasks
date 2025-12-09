import axios from 'axios'
import Cookies from 'js-cookie'; 

const API_BASE = (typeof import.meta !== 'undefined' && import.meta.env && import.meta.env.VITE_API_BASE_URL)
  ? import.meta.env.VITE_API_BASE_URL
  : 'http://localhost:8000'

const API_VERSION = 'v1'
const API_PREFIX = `/api/${API_VERSION}`

// Axios instance
const api = axios.create({
  baseURL: API_BASE,
  withCredentials: true,
  xsrfCookieName: 'XSRF-TOKEN',
  xsrfHeaderName: 'X-XSRF-TOKEN',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
})

// Fetch CSRF cookie ONCE
let csrfCookieFetched = false
const fetchCsrfCookie = async (currentUrl = '') => {
  // Only apply csrfCookieFetched check for login/register route
  if (!(currentUrl.includes('/login') || currentUrl.includes('/register')) && csrfCookieFetched) {
    return;
  }

  try {
    await api.get('/sanctum/csrf-cookie');
    csrfCookieFetched = true;

    const token = Cookies.get('XSRF-TOKEN');
    if (token) {
      api.defaults.headers.common['X-XSRF-TOKEN'] = token;
    } else {
      console.warn('Intercept XSRF-TOKEN cookie not found!');
    }
  } catch (err) {
    console.error('Failed to fetch CSRF cookie:', err.response?.data || err.message);
    throw err;
  }
};

// Single helper to return a versioned `newUrl` when appropriate
const UNVERSIONED_PATHS = ['/register', '/login', '/sanctum/csrf-cookie']
const unsafeMethods = ['post', 'put', 'patch', 'delete']

const buildNewUrl = (rawUrl = '') => {
  if (!rawUrl) return rawUrl

  // Don't modify absolute URLs
  if (/^(https?:)?\/\//i.test(rawUrl)) return rawUrl

  // Already contains api version
  if (rawUrl.startsWith(API_PREFIX) || rawUrl.includes(API_PREFIX)) return rawUrl

  // Explicitly unversioned paths
  if (UNVERSIONED_PATHS.some(p => rawUrl === p || rawUrl.startsWith(p + '/'))) return rawUrl

  // Build newUrl with /api/version prefix
  const newUrl = rawUrl.startsWith('/') ? `${API_PREFIX}${rawUrl}` : `${API_PREFIX}/${rawUrl}`
  return newUrl
}

// Request Interceptor
api.interceptors.request.use(async (config) => {
  try {
    const rawUrl = config.url || ''
    config.url = buildNewUrl(rawUrl)
  } catch (e) {
    console.warn('Error while prepping request URL versioning:', e)
  }

  // Ensure CSRF cookie for unsafe methods
  if (unsafeMethods.includes(config.method)) {
    await fetchCsrfCookie(config.url)
  }

  // Ensure XSRF header is present
  if (config.headers['X-XSRF-TOKEN'] !== Cookies.get('XSRF-TOKEN')) {
    config.headers['X-XSRF-TOKEN'] = Cookies.get('XSRF-TOKEN')
  }

  return config
}, (error) => Promise.reject(error))


// Handle Unauthorized
const handleUnauthorized = () => {
  console.warn('Session expired or unauthorized.')

  // Optionally redirect:
  // window.location.href = '/login'
}

// Response Interceptor
api.interceptors.response.use(res => res,
  err => {
    if ([401, 419].includes(err.response?.status)) {
      handleUnauthorized()
    }

    return Promise.reject(err)
  }
)

export default api
