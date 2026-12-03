const tokenKey = 'bilhete_access_token';
export const getAccessToken = () => sessionStorage.getItem(tokenKey);
export function setAccessToken(token) {
  if (token) sessionStorage.setItem(tokenKey, token);
  else sessionStorage.removeItem(tokenKey);
}

async function request(path, data, method) {
  const token = getAccessToken();
  const options = {
    credentials: 'omit',
    headers: { Accept: 'application/json', ...(token ? { Authorization: 'Bearer ' + token } : {}) },
    method: method || (data ? 'POST' : 'GET'),
  };
  if (options.method !== 'GET') {
    if (data instanceof FormData) options.body = data;
    else {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(data || {});
    }
  }
  const res = await fetch('/api/' + path, options);
  if (!res.ok) {
    const body = await res.json().catch(() => ({}));
    if (res.status === 401) {
      setAccessToken(null);
      window.dispatchEvent(new Event('session-expired'));
    }
    throw Error(
      Object.values(body.errors || {})
        .flat()
        .join(' ') ||
        body.message ||
        'Falha ao comunicar com a API.',
    );
  }
  return res;
}

export async function api(path, data, method) {
  const res = await request(path, data, method);
  if (path === 'logout') setAccessToken(null);
  return res.status === 204 ? null : res.json();
}

export async function asset(path) {
  return (await request(path)).blob();
}

export async function downloadFile(path) {
  const response = await request(path);
  const disposition = response.headers.get('Content-Disposition') || '';
  const filename = /filename="?([^";]+)"?/i.exec(disposition)?.[1] || 'documento';
  const url = URL.createObjectURL(await response.blob());
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}
export const money = (cents) =>
  (Number(cents) / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
export const day = (value) => value?.slice(0, 10).split('-').reverse().join('/');
export const photos = (c) => (Array.isArray(c.photos) ? c.photos : JSON.parse(c.photos || '[]'));
export const nums = (value) => (Array.isArray(value) ? value : JSON.parse(value || '[]'));
