import axios from 'axios'

const api = axios.create({
  baseURL: '/api',
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

// Request interceptor - token ekle
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('token')
    if (token) {
      config.headers['Authorization'] = `Bearer ${token}`
    }
    return config
  },
  (error) => Promise.reject(error)
)

// Response interceptor - 401, 429 ve bağlantı hatalarını yönet
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status

    if (status === 401) {
      localStorage.removeItem('token')
      localStorage.removeItem('emlakci')
      if (window.location.pathname.startsWith('/panel')) {
        window.location.href = '/giris'
      }
    } else if (status === 429) {
      error.response.data = {
        ...error.response.data,
        mesaj: error.response.data?.mesaj || 'Çok fazla istek gönderildi. Lütfen birkaç dakika sonra tekrar deneyin.',
      }
    } else if (!error.response) {
      error.response = {
        status: 0,
        data: { mesaj: 'Sunucuya bağlanılamadı. İnternet bağlantınızı kontrol edin.' },
      }
    }

    return Promise.reject(error)
  }
)

export default api
