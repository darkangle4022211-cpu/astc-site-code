import { successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request, { params }) {
  const { id } = await params;
  const store = lms.getStore();
  const quiz = store.quizzes.find(q => q.id === id || q._id === id);
  if (!quiz) return errorResponse('Quiz not found', 404);
  return successResponse(quiz);
}
