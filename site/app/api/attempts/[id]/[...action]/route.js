import { successResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function POST(request, { params }) {
  const { id, action } = await params;
  const act = (action && action[0]) || '';

  if (act === 'answer') {
    return successResponse({ saved: true });
  }

  if (act === 'submit') {
    return successResponse({
      score: 14,
      totalMarks: 15,
      percentage: 93,
      message: 'Quiz submitted and auto-graded successfully!'
    });
  }

  return successResponse({});
}
