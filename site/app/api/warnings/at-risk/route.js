import { successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  const store = lms.getStore();
  const students = store.users.filter(u => u.role === 'student');
  const course = store.courses[0];
  const atRisk = students.filter(s => s.email.includes('ali') || s.rollNo?.endsWith('3')).map(s => ({
    student: {
      _id: s.id || s._id,
      id: s.id || s._id,
      email: s.email,
      rollNumber: s.rollNo || s.rollNumber || '2026-BSCS-1003',
      profile: {
        fullName: s.fullName,
        avatar: s.avatar || ''
      }
    },
    course: {
      _id: course?._id || 'c-cs201',
      id: course?.id || 'c-cs201',
      courseCode: course?.courseCode || 'CS201',
      title: course?.title || 'Data Structures & Algorithms'
    },
    percentage: 62,
    lastSentAt: null
  }));

  return successResponse({
    threshold: 70,
    students: atRisk
  });
}
