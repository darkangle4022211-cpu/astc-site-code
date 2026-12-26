import { successResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  return successResponse({ unread: 0 });
}
