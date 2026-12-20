let csrfToken = typeof document !== 'undefined'
  ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
  : null;

const gamesCache = new Map();
const memoryCache = new Map();

export function getCachedCSRFToken() {
  if (!csrfToken && typeof document !== 'undefined') {
    csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  }
  return csrfToken;
}

export function invalidateCache(prefix) {
  if (!prefix) {
    memoryCache.clear();
    gamesCache.clear();
    return;
  }
  for (const key of memoryCache.keys()) {
    if (key.includes(prefix)) {
      memoryCache.delete(key);
    }
  }
  for (const key of gamesCache.keys()) {
    if (key.includes(prefix)) {
      gamesCache.delete(key);
    }
  }
}

async function cachedGet(url, ttlMs = 60000) {
  const now = Date.now();
  // Responses carry language-specific labels, so cache per selected language
  const lang = (typeof localStorage !== 'undefined' && localStorage.getItem('lak44_lang')) === 'en' ? 'en' : 'bn';
  const key = `${url}|${lang}`;
  if (memoryCache.has(key)) {
    const item = memoryCache.get(key);
    if (now - item.timestamp < ttlMs) {
      return item.data;
    }
  }
  const data = await apiRequest(url);
  memoryCache.set(key, { data, timestamp: now });
  return data;
}

export async function fetchCSRFToken() {
  try {
    const res = await fetch('/csrf-token', {
      credentials: 'include',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    if (res.ok) {
      const data = await res.json();
      csrfToken = data.csrf_token;
      return csrfToken;
    }
  } catch (err) {
    console.error('Failed to fetch CSRF token:', err);
  }
  return null;
}

export async function apiRequest(url, options = {}) {
  if (!csrfToken && typeof document !== 'undefined') {
    csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  }

  // Only non-GET requests need CSRF token; never delay GET calls
  if (!csrfToken && options.method && options.method !== 'GET') {
    await fetchCSRFToken();
  }

  const defaultHeaders = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    // Selected UI language, so server messages come back in that language only
    'X-Locale': (typeof localStorage !== 'undefined' && localStorage.getItem('lak44_lang')) === 'en' ? 'en' : 'bn',
  };

  if (csrfToken) {
    defaultHeaders['X-CSRF-TOKEN'] = csrfToken;
  }

  const headers = {
    ...defaultHeaders,
    ...(options.headers || {}),
  };

  if (options.body && !(options.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(options.body);
  }

  const timeoutMs = options.timeoutMs ?? 30000;
  const controller = !options.signal && typeof AbortController !== 'undefined' ? new AbortController() : null;
  const timeoutId = controller ? setTimeout(() => controller.abort(), timeoutMs) : null;

  let response;
  try {
    response = await fetch(url, {
      ...options,
      signal: options.signal || controller?.signal,
      headers,
      credentials: 'include',
    });
  } catch (err) {
    if (err?.name === 'AbortError') {
      const timeoutError = new Error('Request timed out. Please try again.');
      timeoutError.status = 408;
      throw timeoutError;
    }
    throw err;
  } finally {
    if (timeoutId) clearTimeout(timeoutId);
  }

  const contentType = response.headers.get('content-type');
  let data = null;
  if (contentType && contentType.includes('application/json')) {
    data = await response.json();
  } else {
    data = await response.text();
  }

  // Handle 419 Session / CSRF Token Mismatch with automatic recovery & retry
  if (response.status === 419 && !options._retried) {
    if (data && typeof data === 'object' && data.csrf_token) {
      csrfToken = data.csrf_token;
    } else {
      await fetchCSRFToken();
    }
    return apiRequest(url, { ...options, _retried: true });
  }

  if (!response.ok) {
    const errorMessage = data && typeof data === 'object' && (data.message || data.error)
      ? (data.message || data.error)
      : `Request failed with status ${response.status}`;
    const error = new Error(errorMessage);
    error.status = response.status;
    error.data = data;
    throw error;
  }

  return data;
}

export const api = {
  // Init bootstrap - always fresh to guarantee accurate live balance and user state
  getInit: () => apiRequest('/api/player/init'),
  
  // Auth
  login: async (credentials) => {
    const res = await apiRequest('/api/player/login', { method: 'POST', body: credentials });
    invalidateCache();
    return res;
  },
  register: async (data) => {
    const res = await apiRequest('/api/player/register', { method: 'POST', body: data });
    invalidateCache();
    return res;
  },
  logout: async () => {
    const res = await apiRequest('/api/player/logout', { method: 'POST' });
    invalidateCache();
    return res;
  },
  getBalance: () => apiRequest('/api/player/balance'),
  getCaptcha: () => apiRequest('/api/player/captcha'),

  // Profile - always fresh live balance, wallet and transactions
  getProfile: () => apiRequest('/api/player/profile'),
  getTransactions: (params = {}) => apiRequest('/api/player/transactions?' + new URLSearchParams(params).toString()),
  getBetHistory: (params = {}) => apiRequest('/api/player/bet-history?' + new URLSearchParams(params).toString()),
  getActiveAgents: () => cachedGet('/api/player/agents', 60000),
  updateProfile: async (data) => {
    const res = await apiRequest('/profile/update', { method: 'POST', body: data });
    invalidateCache('profile');
    return res;
  },
  updatePassword: (data) => apiRequest('/profile/password', { method: 'POST', body: data }),
  updatePin: (data) => apiRequest('/profile/pin', { method: 'POST', body: data }),
  claimDailyReward: async () => {
    const res = await apiRequest('/profile/reward/claim', { method: 'POST' });
    invalidateCache('profile');
    return res;
  },
  updateTheme: (mode) => apiRequest('/profile/theme', { method: 'POST', body: { theme_mode: mode } }),

  // Deposit (always live so external MHPay gateway/method changes reflect immediately)
  getDepositData: (force = true) => force ? apiRequest('/api/player/deposit-data', { cache: 'no-store' }) : cachedGet('/api/player/deposit-data', 5000),
  submitDeposit: async (formData) => {
    const res = await apiRequest('/api/player/deposit/submit', { method: 'POST', body: formData });
    invalidateCache('deposit');
    invalidateCache('profile');
    return res;
  },

  // Withdraw (always live so external MHPay method/limit/field changes reflect immediately)
  getWithdrawData: (force = true) => force ? apiRequest('/api/player/withdraw-data', { cache: 'no-store' }) : cachedGet('/api/player/withdraw-data', 5000),
  submitWithdraw: async (data) => {
    const res = await apiRequest('/api/player/withdraw/submit', { method: 'POST', body: data });
    invalidateCache('withdraw');
    invalidateCache('profile');
    return res;
  },
  // Automatic gateway (active only when admin turns the manual system OFF)
  createAutoDeposit: async (payload) => {
    const body = typeof payload === 'object' && payload !== null ? payload : { amount: payload };
    const res = await apiRequest('/api/player/auto-deposit/create', { method: 'POST', body });
    invalidateCache('deposit');
    return res;
  },
  reopenAutoDeposit: async (reference) => {
    const res = await apiRequest(`/api/player/auto-deposit/${encodeURIComponent(reference)}/reopen`, { method: 'POST', body: {} });
    invalidateCache('deposit');
    return res;
  },
  verifyAutoDeposit: async (reference) => {
    const res = await apiRequest(`/api/player/auto-deposit/${encodeURIComponent(reference)}/verify`, { method: 'POST', body: {} });
    invalidateCache('deposit');
    invalidateCache('profile');
    return res;
  },
  submitAutoWithdraw: async (data) => {
    const res = await apiRequest('/api/player/auto-withdraw/submit', { method: 'POST', body: data });
    invalidateCache('withdraw');
    invalidateCache('profile');
    return res;
  },
  verifyAgent: (identifier) => apiRequest('/agent/verify', { method: 'POST', body: { agent_identifier: identifier } }),
  submitAgentWithdraw: async (data) => {
    const res = await apiRequest('/withdraw/agent-request/store', { method: 'POST', body: data });
    invalidateCache('withdraw');
    invalidateCache('profile');
    return res;
  },
  cancelAgentWithdraw: async (id) => {
    const res = await apiRequest(`/withdraw/agent-request/${id}/cancel`, { method: 'POST' });
    invalidateCache('withdraw');
    invalidateCache('profile');
    return res;
  },

  // Promotions
  getPromotions: () => cachedGet('/api/player/promotions', 300000),

  // Games
  launchGame: (id, payload = {}) => apiRequest(`/games/${id}/launch`, { method: 'POST', body: payload }),
  demoGame: (id) => apiRequest(`/games/${id}/demo`, { method: 'POST' }),
  toggleFavorite: (id) => apiRequest(`/games/${id}/favorite`, { method: 'POST' }),
  getFavorites: () => apiRequest('/games/favorites'),
  fetchApiGames: async (params = {}) => {
    const qs = new URLSearchParams(params).toString();
    const cacheKey = `fetch_${qs}`;
    const now = Date.now();
    if (gamesCache.has(cacheKey)) {
      const cached = gamesCache.get(cacheKey);
      if (now - cached.timestamp < 300000) { // 5 minutes TTL
        return cached.data;
      }
    }
    const data = await apiRequest(`/api/games/fetch?${qs}`);
    gamesCache.set(cacheKey, { data, timestamp: now });
    return data;
  },

  // 9Wicket Sportsbook
  get9WicketTransactions: (params = {}) => {
    const qs = new URLSearchParams(params).toString();
    return apiRequest(`/9wicket/api/transactions?${qs}`);
  },

  // Banner
  closeBanner: () => apiRequest('/banner/close', { method: 'POST' }),

  // Daily Free Spin & Coupons
  getFreeSpinStatus: () => apiRequest('/api/player/free-spin/status'),
  submitFreeSpin: () => apiRequest('/api/player/free-spin/spin', { method: 'POST' }),
  getFreeSpinCoupons: () => apiRequest('/api/player/free-spin/coupons'),
  claimVoucher: async (code) => {
    const res = await apiRequest('/api/player/voucher/claim', { method: 'POST', body: { voucher_code: code } });
    invalidateCache('profile');
    invalidateCache('init');
    return res;
  },

  // VIP Cashback
  getVipCashback: () => apiRequest('/api/player/vip-cashback'),
  claimVipCashback: async () => {
    const res = await apiRequest('/api/player/vip-cashback/claim', { method: 'POST' });
    invalidateCache('profile');
    return res;
  },

  // Security & Phone OTP Verification
  getSecurityStatus: () => apiRequest('/api/player/security/status'),
  sendPhoneOtp: () => apiRequest('/api/player/phone/send-otp', { method: 'POST' }),
  verifyPhoneOtp: (otp) => apiRequest('/api/player/phone/verify-otp', { method: 'POST', body: { otp, code: otp } }),
  sendPasswordResetOtp: (phone) => apiRequest('/api/player/password-reset/send-otp', { method: 'POST', body: { phone } }),
  verifyPasswordResetOtp: (phone, otp) => apiRequest('/api/player/password-reset/verify-otp', { method: 'POST', body: { phone, otp, code: otp } }),
  completePasswordReset: (data) => apiRequest('/api/player/password-reset/reset', { method: 'POST', body: data }),
  sendRegistrationOtp: (phone) => apiRequest('/api/player/register/send-otp', { method: 'POST', body: { phone } }),
  verifyRegistrationOtp: (phone, code) => apiRequest('/api/player/register/verify-otp', { method: 'POST', body: { phone, code, otp: code } }),

  // Google Authenticator 2FA
  initTwoFactorSetup: () => apiRequest('/api/player/2fa/setup', { method: 'POST' }),
  confirmTwoFactorSetup: (data) => {
    const code = typeof data === 'string' ? data : (data?.code || data?.otp || data?.totp_code || '');
    return apiRequest('/api/player/2fa/confirm', {
      method: 'POST',
      body: typeof data === 'string' ? { code, otp: code } : { ...data, code, otp: code }
    });
  },
  disableTwoFactor: (data) => {
    const code = typeof data === 'string' ? data : (data?.code || data?.otp || data?.totp_code || '');
    return apiRequest('/api/player/2fa/disable', {
      method: 'POST',
      body: typeof data === 'string' ? { code, otp: code } : { ...data, code, otp: code }
    });
  },
  verifyLoginTwoFactor: (data) => {
    const code = typeof data === 'string' ? data : (data?.code || data?.otp || data?.totp_code || '');
    return apiRequest('/api/player/login/2fa', {
      method: 'POST',
      body: typeof data === 'string' ? { code, otp: code } : { ...data, code, otp: code }
    });
  },
};
