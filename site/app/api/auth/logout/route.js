import { successResponse } from '@/lib/lms-session';
import { cookies } from 'next/headers';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function POST() {
  const cookieStore = await cookies();
  cookieStore.delete('ptut_user_id');
  return successResponse({ redirect: '/login' }, 'Logged out');
}
