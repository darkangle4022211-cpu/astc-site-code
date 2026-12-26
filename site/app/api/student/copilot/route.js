import { successResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function POST(request) {
  const body = await request.json();
  const msg = body.message || '';
  return successResponse({
    reply: `PTUT Copilot: I received your question "${msg}". Your current course materials for CS201 and CS403 are indexed. You have Quiz 1 due in 5 days and Assignment 1 has already been graded (48/50).`,
    time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
  });
}
