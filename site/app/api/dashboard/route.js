import { getCurrentLmsUser, successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request) {
  const user = await getCurrentLmsUser(request);
  if (!user) return errorResponse('Unauthenticated', 401);
  const data = lms.getDashboard(user);
  return successResponse(data);
}
