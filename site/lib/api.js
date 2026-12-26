/**
 * Shared helpers for the API routes: JSON responses, the admin guard, and a
 * single place where a missing database turns into an honest error instead of
 * a stack trace.
 */
import { cookies } from 'next/headers';
import { COOKIE, verifySession, authConfigured } from './auth';
import { dbConfigured } from './db';

export const json = (data, status = 200) =>
  new Response(JSON.stringify(data), {
    status,
    headers: { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' },
  });

/** Resolve the admin session from the request cookie. */
export async function isAdmin() {
  const store = await cookies();
  return verifySession(store.get(COOKIE)?.value);
}

/** Wrap an admin-only handler. Returns 401 rather than leaking why. */
export function requireAdmin(handler) {
  return async (req, ctx) => {
    if (!(await isAdmin())) return json({ error: 'Unauthorized' }, 401);
    return guard(handler)(req, ctx);
  };
}

/** Turn thrown errors into clean JSON, and name the two setup failures
 *  explicitly so a half-configured deployment is diagnosable from the UI. */
export function guard(handler) {
  return async (req, ctx) => {
    try {
      return await handler(req, ctx);
    } catch (err) {
      const msg = String(err?.message || err);
      if (msg.includes('DB_NOT_CONFIGURED')) {
        return json({
          error: 'Database not configured',
          detail: 'Set SUPABASE_URL and SUPABASE_SERVICE_KEY, then redeploy.',
          setup: true,
        }, 503);
      }
      if (msg.includes('SESSION_SECRET')) {
        return json({
          error: 'Auth not configured',
          detail: 'Set SESSION_SECRET (16+ chars) and ADMIN_PASSWORD, then redeploy.',
          setup: true,
        }, 503);
      }
      console.error('[api]', msg);
      return json({ error: 'Server error', detail: msg.slice(0, 300) }, 500);
    }
  };
}

export const setupState = () => ({ db: dbConfigured, auth: authConfigured() });
