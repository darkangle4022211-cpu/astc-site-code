import { successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request, { params }) {
  const { id } = await params;
  const store = lms.getStore();
  const submissions = store.submissions.filter(s => s.assignmentId === id);
  return successResponse(submissions);
}
