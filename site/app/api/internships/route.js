import { listInternships, upsertInternship } from '@/lib/db';
import { json, guard, requireAdmin, isAdmin } from '@/lib/api';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export const GET = guard(async () => {
  const admin = await isAdmin();
  return json({ internships: await listInternships({ publishedOnly: !admin }) });
});

export const POST = requireAdmin(async (req) => {
  const body = await req.json();
  if (!body?.title?.trim()) return json({ error: 'Title is required' }, 400);
  if (!body.id) {
    body.id = body.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  }
  return json({ internship: await upsertInternship(body) });
});
