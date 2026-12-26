import { listSubmissions, createSubmission } from '@/lib/db';
import { json, guard, requireAdmin } from '@/lib/api';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

/** Admin-only: this is applicant PII. */
export const GET = requireAdmin(async () =>
  json({ submissions: await listSubmissions({ limit: 300 }) })
);

const str = (v, max) => String(v ?? '').trim().slice(0, max);
const EMAIL = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;

/** Public: this is what the enrolment and internship forms POST to.
 *  Everything is re-validated here — client-side checks are a convenience for
 *  the user, never a security boundary. */
export const POST = guard(async (req) => {
  const b = await req.json().catch(() => ({}));

  const kind = b.kind === 'internship' ? 'internship' : 'enrolment';
  const name = str(b.name, 160);
  const email = str(b.email, 200);
  const phone = str(b.phone, 60);

  const errors = [];
  if (name.length < 2) errors.push('name');
  if (!EMAIL.test(email)) errors.push('email');
  if (phone.replace(/\D/g, '').length < 10) errors.push('phone');
  if (errors.length) return json({ error: 'Invalid submission', fields: errors }, 400);

  // Cap the free-form payload so a form post can't be used to stuff the table.
  const payload = {};
  for (const [k, v] of Object.entries(b.payload || {}).slice(0, 40)) {
    payload[str(k, 40)] = str(v, 1000);
  }

  const saved = await createSubmission({
    kind,
    name,
    email,
    phone,
    targetId: str(b.targetId, 120),
    targetName: str(b.targetName, 240),
    fee: str(b.fee, 60),
    payload,
  });
  // Return only the reference — never echo the stored row back to a public caller.
  return json({ ok: true, id: saved.id });
});
