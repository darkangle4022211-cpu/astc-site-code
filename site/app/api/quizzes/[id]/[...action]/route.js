import { successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request, { params }) {
  const { id, action } = await params;
  const act = (action && action[0]) || '';
  const store = lms.getStore();

  if (act === 'results') {
    return successResponse({
      quizTitle: 'Quiz Assessment Results',
      attempts: [
        {
          _id: 'att-q1',
          studentName: 'Tayyab Aslam',
          rollNo: '2026-BSCS-1001',
          score: 14.5,
          totalMarks: 15,
          status: 'graded',
          submittedAt: '2026-09-02T16:00:00Z'
        },
        {
          _id: 'att-q2',
          studentName: 'Fatima Khan',
          rollNo: '2026-BSCS-1002',
          score: 15,
          totalMarks: 15,
          status: 'graded',
          submittedAt: '2026-09-02T16:05:00Z'
        }
      ]
    });
  }

  return successResponse({});
}

export async function POST(request, { params }) {
  const { id, action } = await params;
  const act = (action && action[0]) || '';
  const store = lms.getStore();
  const quiz = store.quizzes.find(q => q.id === id || q._id === id);

  if (act === 'start') {
    return successResponse({
      attemptId: 'att-' + Date.now(),
      quiz: quiz || store.quizzes[0],
      durationSeconds: (quiz?.timeLimitMinutes || 15) * 60,
      answers: {}
    });
  }

  if (act === 'publish') {
    if (quiz) quiz.published = true;
    return successResponse(quiz, 'Quiz published');
  }

  if (act === 'close') {
    if (quiz) quiz.published = false;
    return successResponse(quiz, 'Quiz closed');
  }

  return successResponse({});
}
