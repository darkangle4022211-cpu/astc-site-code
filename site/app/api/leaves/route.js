import { successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

const initialLeaves = [
  {
    _id: 'l-1',
    id: 'l-1',
    student: {
      fullName: 'Ali Ahmed',
      avatar: '',
      rollNumber: '2026-BSCS-1003'
    },
    course: {
      code: 'CS201',
      title: 'Data Structures & Algorithms'
    },
    date: '2026-09-06',
    reason: 'Medical checkup and appointment',
    status: 'pending'
  },
  {
    _id: 'l-2',
    id: 'l-2',
    student: {
      fullName: 'Fatima Khan',
      avatar: '',
      rollNumber: '2026-BSCS-1002'
    },
    course: {
      code: 'CS403',
      title: 'Artificial Intelligence & Neural Networks'
    },
    date: '2026-09-08',
    reason: 'Attending IEEE AI Workshop in Islamabad',
    status: 'approved'
  }
];

export async function GET() {
  const store = lms.getStore();
  if (!store.leaves) {
    store.leaves = [...initialLeaves];
  }
  return successResponse(store.leaves);
}

export async function POST(request) {
  try {
    const body = await request.json();
    const store = lms.getStore();
    if (!store.leaves) store.leaves = [...initialLeaves];
    const newLeave = {
      _id: 'l-' + Date.now(),
      id: 'l-' + Date.now(),
      student: {
        fullName: body.studentName || 'Student',
        avatar: '',
        rollNumber: body.rollNo || ''
      },
      course: {
        code: body.courseCode || 'CS201',
        title: body.courseTitle || 'Data Structures'
      },
      date: body.date || new Date().toISOString().split('T')[0],
      reason: body.reason || 'Leave requested',
      status: 'pending'
    };
    store.leaves.push(newLeave);
    return successResponse(newLeave, 'Leave requested');
  } catch (err) {
    return errorResponse(err.message);
  }
}
