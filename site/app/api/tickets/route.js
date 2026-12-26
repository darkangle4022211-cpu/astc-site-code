import { getCurrentLmsUser, successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  const store = lms.getStore();
  return successResponse(store.tickets);
}

export async function POST(request) {
  const user = await getCurrentLmsUser(request);
  const body = await request.json();
  const newTicket = {
    _id: 't-' + Date.now(),
    id: 't-' + Date.now(),
    userId: user?.id || 'usr-stud-1',
    userName: user?.fullName || 'Tayyab Aslam',
    subject: body.subject,
    department: body.department || 'General Admin',
    priority: body.priority || 'medium',
    status: 'open',
    createdAt: new Date().toISOString().split('T')[0],
    messages: [
      { sender: user?.fullName || 'Tayyab Aslam', text: body.message || body.text, time: 'Just now' }
    ]
  };
  lms.getStore().tickets.push(newTicket);
  return successResponse(newTicket, 'Ticket created');
}
