import { successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request, { params }) {
  const { id } = await params;
  const store = lms.getStore();
  const course = store.courses.find(c => c.id === id || c._id === id) || store.courses[0];
  if (!course) return errorResponse('Course not found', 404);

  const students = store.users.filter(u => u.role === 'student');
  const results = store.results || [];

  const rows = students.map(s => {
    const res = results.find(r => r.courseId === (course.id || course._id) && (r.studentId === s.id || r.studentId === s._id));
    return {
      student: {
        id: s.id || s._id,
        _id: s.id || s._id,
        fullName: s.fullName,
        avatar: s.avatar || '',
        rollNumber: s.rollNo || s.rollNumber || '2026-BSCS'
      },
      result: res || {
        _id: 'res-new-' + (s.id || s._id),
        id: 'res-new-' + (s.id || s._id),
        components: [
          { name: 'Midterm Exam', marks: 22, maxMarks: 25 },
          { name: 'Lab Assignments', marks: 23, maxMarks: 25 },
          { name: 'Final Exam', marks: 44, maxMarks: 50 }
        ],
        totalMarks: 89,
        maxMarks: 100,
        percentage: 89,
        grade: 'A-',
        status: 'published'
      }
    };
  });

  return successResponse({
    course: {
      _id: course._id || course.id,
      id: course._id || course.id,
      courseCode: course.code || course.courseCode || 'CS201',
      title: course.title
    },
    rows
  });
}
