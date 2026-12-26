import { getCurrentLmsUser, successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function POST(request, { params }) {
  try {
    const { id } = await params;
    const user = await getCurrentLmsUser(request);
    const store = lms.getStore();

    let submission = store.submissions.find(s => s.assignmentId === id && s.studentId === user?.id);
    if (!submission) {
      submission = {
        _id: 'sub-' + Date.now(),
        assignmentId: id,
        studentId: user?.id || 'usr-stud-1',
        studentName: user?.fullName || 'Tayyab Aslam',
        submittedAt: new Date().toISOString(),
        fileName: 'submission.zip',
        fileUrl: '#',
        notes: 'Submitted via student portal',
        status: 'submitted',
        grade: null
      };
      store.submissions.push(submission);
    } else {
      submission.submittedAt = new Date().toISOString();
      submission.status = 'submitted';
    }

    return successResponse(submission, 'Assignment submitted successfully');
  } catch (err) {
    return errorResponse(err.message);
  }
}
