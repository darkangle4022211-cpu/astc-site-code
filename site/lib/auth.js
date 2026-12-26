/**
 * Admin session — HMAC-signed cookie, zero dependencies.
 *
 * Uses Web Crypto (`crypto.subtle`) rather than node:crypto because Next.js
 * middleware runs on the Edge runtime where node:crypto is unavailable. Web
 * Crypto exists in both, so one implementation covers the API routes and the
 * middleware guard.
 *
 * The cookie carries `expiry.signature` and nothing else — there is no user
 * record to leak and no session store to keep. Verification recomputes the HMAC
 * and compares in constant time, so a forged cookie cannot be brute-forced by
 * timing the response.
 */

export const COOKIE = 'astc_admin';
const MAX_AGE = 60 * 60 * 8; // 8 hours — a working day, then re-auth

const enc = new TextEncoder();

function secret() {
  const s = process.env.SESSION_SECRET;
  if (!s || s.length < 16) {
    throw new Error('SESSION_SECRET missing or too short (needs 16+ characters)');
  }
  return s;
}

async function hmac(message) {
  const key = await crypto.subtle.importKey(
    'raw', enc.encode(secret()), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']
  );
  const sig = await crypto.subtle.sign('HMAC', key, enc.encode(message));
  return Array.from(new Uint8Array(sig))
    .map((b) => b.toString(16).padStart(2, '0'))
    .join('');
}

/** Constant-time string compare. Length is compared first but the loop always
 *  runs to completion over the longer input, so timing does not reveal where
 *  the mismatch was. */
function safeEqual(a, b) {
  const len = Math.max(a.length, b.length);
  let diff = a.length ^ b.length;
  for (let i = 0; i < len; i++) {
    diff |= (a.charCodeAt(i) || 0) ^ (b.charCodeAt(i) || 0);
  }
  return diff === 0;
}

/** Check a submitted passcode against ADMIN_PASSWORD. */
export function passwordOk(input) {
  const expected = process.env.ADMIN_PASSWORD || '';
  if (!expected) return false;
  return safeEqual(String(input || ''), expected);
}

export async function createSession() {
  const exp = String(Date.now() + MAX_AGE * 1000);
  return `${exp}.${await hmac(exp)}`;
}

export async function verifySession(token) {
  if (!token || typeof token !== 'string') return false;
  const dot = token.lastIndexOf('.');
  if (dot < 1) return false;
  const exp = token.slice(0, dot);
  const sig = token.slice(dot + 1);
  if (!/^\d+$/.test(exp)) return false;
  if (Number(exp) < Date.now()) return false;
  try {
    return safeEqual(sig, await hmac(exp));
  } catch {
    return false;
  }
}

export function cookieOptions() {
  return {
    httpOnly: true,                                   // never readable from JS
    secure: process.env.NODE_ENV === 'production',
    sameSite: 'lax',
    path: '/',
    maxAge: MAX_AGE,
  };
}

/** Whether auth is usable at all. Surfaced in the UI so a half-configured
 *  deployment says so instead of just rejecting every password. */
export function authConfigured() {
  return Boolean(process.env.ADMIN_PASSWORD && process.env.SESSION_SECRET);
}
