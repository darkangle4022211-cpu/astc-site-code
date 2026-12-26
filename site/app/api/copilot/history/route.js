import { successResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  return successResponse([
    { role: 'assistant', text: 'Welcome to PAI-Class Subject Copilot! Ask anything about course outlines, lectures, or attendance.', time: 'Today 09:00' }
  ]);
}

export async function DELETE() {
  return successResponse(null, 'History cleared');
}
