import { successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request, { params }) {
  const { id } = await params;
  const store = lms.getStore();
  const students = store.users.filter(u => u.role === 'student');

  const roster = students.map(s => ({
    studentId: s.id,
    studentName: s.fullName,
    rollNo: s.rollNo,
    avatar: s.avatar || '',
    status: 'present'
  }));

  return successResponse({
    courseId: id,
    date: new Date().toISOString().split('T')[0],
    students: roster
  });
}
