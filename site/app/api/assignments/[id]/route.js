import { getCurrentLmsUser, successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request, { params }) {
  const { id } = await params;
  const store = lms.getStore();
  const assignment = store.assignments.find(a => a.id === id || a._id === id);
  if (!assignment) return errorResponse('Assignment not found', 404);

  const user = await getCurrentLmsUser(request);
  const mySubmission = store.submissions.find(s => s.assignmentId === id && s.studentId === user?.id);
  const course = store.courses.find(c => c.id === assignment.courseId) || store.courses[0];

  const asgObj = {
    _id: assignment.id || assignment._id,
    id: assignment.id || assignment._id,
    title: assignment.title,
    description: assignment.description,
    deadline: assignment.dueDate || assignment.deadline || '2026-09-30 23:59',
    maxMarks: assignment.totalMarks || 50,
    instructions: assignment.instructions || 'Submit clean, well-commented code and project documentation.',
    attachments: assignment.attachments || [],
    courseId: course?._id || assignment.courseId
  };

  return successResponse({
    ...assignment,
    assignment: asgObj,
    course: {
      _id: course?._id || assignment.courseId,
      id: course?.id || assignment.courseId,
      code: course?.code || course?.courseCode || 'CS201',
      courseCode: course?.code || course?.courseCode || 'CS201',
      title: course?.title || 'Data Structures & Algorithms'
    },
    teacher: {
      _id: 'usr-teach-1',
      fullName: course?.teacherName || 'Dr. Ahmed Raza'
    },
    submission: mySubmission || null
  });
}
