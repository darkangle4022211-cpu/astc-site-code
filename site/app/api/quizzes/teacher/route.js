import { successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  const store = lms.getStore();
  const formatted = store.quizzes.map(q => ({
    ...q,
    attemptCount: 3,
    status: q.published ? 'published' : 'draft'
  }));
  return successResponse(formatted);
}
