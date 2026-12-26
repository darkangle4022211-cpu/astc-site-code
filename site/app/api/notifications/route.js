import { successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  const store = lms.getStore();
  const notifs = (store.notifications || []).map(n => ({
    _id: n._id || n.id,
    title: n.title,
    body: n.message || n.body,
    createdAt: Date.now() - 3600000,
    read: n.read || false,
    meta: {}
  }));
  return successResponse(notifs);
}
