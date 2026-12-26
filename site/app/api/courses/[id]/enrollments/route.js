import { successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request, { params }) {
  const { id } = await params;
  const store = lms.getStore();
  const enrolledStudents = store.users.filter(u => u.role === 'student');

  return successResponse(enrolledStudents);
}

export async function POST(request, { params }) {
  const { id } = await params;
  const body = await request.json();
  const studentId = body.studentId;
  const store = lms.getStore();

  store.enrollments.push({
    _id: 'enr-' + Date.now(),
    courseId: id,
    studentId,
    enrolledAt: new Date().toISOString()
  });

  return successResponse(null, 'Student enrolled successfully');
}
