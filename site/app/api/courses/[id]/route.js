import { deleteCourse } from '@/lib/db';
import { json, requireAdmin } from '@/lib/api';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export const DELETE = requireAdmin(async (_req, { params }) => {
  const { id } = await params;
  await deleteCourse(id);
  return json({ ok: true });
});
