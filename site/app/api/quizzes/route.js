import { successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  const store = lms.getStore();
  const quizzes = (store.quizzes || []).map(q => ({
    ...q,
    _id: q.id || q._id,
    status: q.status || 'published',
    attempt: q.attempt || null,
    timeLimitMinutes: q.timeLimitMinutes || 15,
    totalMarks: q.totalMarks || 10,
    questionCount: (q.questions || []).length || 5,
    courseTitle: q.courseName || q.courseCode || 'Data Structures'
  }));
  return successResponse(quizzes);
}

export async function POST(request) {
  const body = await request.json();
  const newQuiz = {
    _id: 'q-' + Date.now(),
    id: 'q-' + Date.now(),
    title: body.title,
    courseId: body.courseId,
    courseName: body.courseName || 'Computer Science Course',
    courseCode: body.courseCode || 'CS',
    timeLimitMinutes: Number(body.timeLimitMinutes) || 15,
    totalMarks: Number(body.totalMarks) || 10,
    questions: body.questions || [],
    published: true
  };
  lms.getStore().quizzes.push(newQuiz);
  return successResponse(newQuiz, 'Quiz created');
}
