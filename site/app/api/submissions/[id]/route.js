import { setSubmissionStatus, deleteSubmission } from '@/lib/db';
import { json, requireAdmin } from '@/lib/api';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export const PATCH = requireAdmin(async (req, { params }) => {
  const { id } = await params;
  const { status } = await req.json().catch(() => ({}));
  if (!['new', 'read', 'archived'].includes(status)) {
    return json({ error: 'Invalid status' }, 400);
  }
  return json({ submission: await setSubmissionStatus(id, status) });
});

export const DELETE = requireAdmin(async (_req, { params }) => {
  const { id } = await params;
  await deleteSubmission(id);
  return json({ ok: true });
});
