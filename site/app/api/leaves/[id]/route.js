import { successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function PUT(request, { params }) {
  const { id } = await params;
  const body = await request.json();
  const store = lms.getStore();
  const leaves = store.leaves || [];
  const leave = leaves.find(l => l.id === id || l._id === id);

  if (leave) {
    leave.status = body.status || leave.status;
    return successResponse(leave, 'Leave status updated');
  }

  return errorResponse('Leave request not found', 404);
}
