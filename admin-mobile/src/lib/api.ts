import * as SecureStore from 'expo-secure-store';

export const API_URL = process.env.EXPO_PUBLIC_ADMIN_API_URL ?? 'https://pradeepsarang.in/api/admin-mobile.php';
const SESSION_KEY = 'pradeep_admin_session_v1';

export type AdminUser = { id: number; name: string; email: string; role: 'admin' | 'super_admin' };
export type StoredSession = { token: string; expires_at: string; user: AdminUser };

async function request<T>(path: string, options: { method?: 'GET' | 'POST'; token?: string; body?: Record<string, unknown> } = {}): Promise<T> {
  const url = new URL(API_URL);
  if (path) url.search = path;
  const response = await fetch(url.toString(), {
    method: options.method ?? 'GET',
    headers: {
      Accept: 'application/json',
      ...(options.body ? { 'Content-Type': 'application/json' } : {}),
      ...(options.token ? { Authorization: `Bearer ${options.token}` } : {}),
    },
    ...(options.body ? { body: JSON.stringify(options.body) } : {}),
  });
  let result: Record<string, unknown>;
  try { result = await response.json() as Record<string, unknown>; }
  catch { throw new Error('The admin server returned an unreadable response.'); }
  if (!response.ok || result.ok !== true) throw new Error(typeof result.message === 'string' ? result.message : `Request failed (${response.status}).`);
  return result as T;
}

export async function signIn(email: string, password: string): Promise<StoredSession> {
  const result = await request<{ ok: true; token: string; expires_at: string; user: AdminUser }>('', { method: 'POST', body: { action: 'login', email, password } });
  const session = { token: result.token, expires_at: result.expires_at, user: result.user };
  await SecureStore.setItemAsync(SESSION_KEY, JSON.stringify(session));
  return session;
}

export async function readSession(): Promise<StoredSession | null> {
  const raw = await SecureStore.getItemAsync(SESSION_KEY);
  if (!raw) return null;
  try {
    const session = JSON.parse(raw) as StoredSession;
    if (new Date(session.expires_at).getTime() <= Date.now()) { await SecureStore.deleteItemAsync(SESSION_KEY); return null; }
    return session;
  } catch { await SecureStore.deleteItemAsync(SESSION_KEY); return null; }
}

export async function signOut(token: string): Promise<void> {
  try { await request('', { method: 'POST', token, body: { action: 'logout' } }); } finally { await SecureStore.deleteItemAsync(SESSION_KEY); }
}

export function getModule<T>(token: string, module: string, query = ''): Promise<T> {
  return request<T>(`?module=${encodeURIComponent(module)}${query ? `&${query}` : ''}`, { token });
}

export function postAction<T = { ok: true }>(token: string, action: string, body: Record<string, unknown> = {}): Promise<T> {
  return request<T>('', { method: 'POST', token, body: { ...body, action } });
}

export async function uploadBlogImage(token: string, uri: string, fileName?: string | null, mimeType?: string | null): Promise<{ ok: true; path: string; url: string }> {
  const form = new FormData();
  form.append('action', 'upload_blog_image');
  form.append('image', {
    uri,
    name: fileName || `featured-${Date.now()}.jpg`,
    type: mimeType || 'image/jpeg',
  } as unknown as Blob);
  const response = await fetch(API_URL, { method: 'POST', headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, body: form });
  let result: Record<string, unknown>;
  try { result = await response.json() as Record<string, unknown>; }
  catch { throw new Error('The image upload returned an unreadable response.'); }
  if (!response.ok || result.ok !== true) throw new Error(typeof result.message === 'string' ? result.message : `Image upload failed (${response.status}).`);
  return result as unknown as { ok: true; path: string; url: string };
}

export async function uploadAdminMedia(token: string, target: 'gallery' | 'newspaper' | 'stickers', uri: string, fileName?: string | null, mimeType?: string | null): Promise<{ ok: true; path: string; url: string }> {
  const form = new FormData();
  form.append('action', 'upload_admin_media');
  form.append('target', target);
  form.append('image', {
    uri,
    name: fileName || `${target}-${Date.now()}.jpg`,
    type: mimeType || 'image/jpeg',
  } as unknown as Blob);
  const response = await fetch(API_URL, { method: 'POST', headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, body: form });
  let result: Record<string, unknown>;
  try { result = await response.json() as Record<string, unknown>; }
  catch { throw new Error('The image upload returned an unreadable response.'); }
  if (!response.ok || result.ok !== true) throw new Error(typeof result.message === 'string' ? result.message : `Image upload failed (${response.status}).`);
  return result as unknown as { ok: true; path: string; url: string };
}
