import { getCurrentLmsUser, successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request) {
  const user = await getCurrentLmsUser(request);
  const store = lms.getStore();
  const assignments = store.assignments.map(a => {
    const course = store.courses.find(c => c.id === a.courseId);
    const submission = store.submissions.find(s => s.assignmentId === a.id && s.studentId === user?.id);
    const deadlineTs = Math.floor(new Date(a.dueDate || a.deadline || '2026-09-30').getTime() / 1000);
    const isLate = (Date.now() / 1000 > deadlineTs) && !submission;

    return {
      ...a,
      _id: a.id || a._id,
      deadlineTimestamp: deadlineTs,
      isLate,
      assignment: {
        _id: a.id || a._id,
        id: a.id || a._id,
        title: a.title,
        description: a.description,
        deadline: a.dueDate || a.deadline || '2026-09-30',
        maxMarks: a.totalMarks || 50,
        instructions: a.instructions || 'Submit clean, well-commented source code and documentation.',
        attachments: a.attachments || []
      },
      course: {
        _id: course?._id || a.courseId,
        id: course?.id || a.courseId,
        code: course?.code || course?.courseCode || 'CS201',
        courseCode: course?.code || course?.courseCode || 'CS201',
        title: course?.title || 'Data Structures'
      },
      teacher: {
        _id: 'usr-teach-1',
        fullName: course?.teacherName || 'Dr. Ahmed Raza'
      },
      submission: submission ? {
        _id: submission.id || submission._id,
        graded: submission.status === 'graded',
        marks: submission.marks || 48,
        content: submission.content || '',
        status: submission.status || 'submitted',
        submittedAt: submission.submittedAt || new Date().toISOString(),
        feedback: submission.feedback || 'Well-structured implementation.'
      } : null,
      status: submission ? (submission.status || 'submitted') : 'pending'
    };
  });
  return successResponse(assignments);
}

export async function POST(request) {
  try {
    const body = await request.json();
    const newAss = {
      _id: 'ass-' + Date.now(),
      id: 'ass-' + Date.now(),
      title: body.title,
      courseId: body.courseId,
      dueDate: body.dueDate || body.deadline,
      deadline: body.deadline || body.dueDate,
      totalMarks: Number(body.totalMarks) || 50,
      description: body.description || '',
      files: body.files || [],
      rubric: body.rubric || []
    };
    lms.getStore().assignments.push(newAss);
    return successResponse(newAss, 'Assignment created');
  } catch (err) {
    return errorResponse(err.message);
  }
}
