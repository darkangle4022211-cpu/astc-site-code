import { getCurrentLmsUser, successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function POST(request) {
  try {
    const user = await getCurrentLmsUser(request);
    const body = await request.json();
    const { courseId, date, slot, records } = body || {};

    const store = lms.getStore();
    const newSession = {
      _id: 'att-' + Date.now(),
      courseId: courseId || 'c-cs201',
      teacherId: user?.id || 'usr-teach-1',
      date: date || new Date().toISOString().split('T')[0],
      slot: slot || '09:00 - 10:30',
      status: 'saved',
      records: records || []
    };

    store.attendance.push(newSession);
    return successResponse({ sessionId: newSession._id }, 'Attendance saved');
  } catch (err) {
    return errorResponse(err.message);
  }
}
