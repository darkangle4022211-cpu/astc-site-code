import { successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  const users = lms.getStore().users.map(u => ({
    _id: u.id,
    id: u.id,
    fullName: u.fullName,
    email: u.email,
    role: u.role
  }));
  return successResponse(users);
}
