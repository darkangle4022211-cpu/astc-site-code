import { successResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  return successResponse([
    {
      chat: { _id: 'conv-1' },
      contact: { fullName: 'Dr. Ahmed Raza', role: 'teacher', email: 'ahmed.raza@ptut.edu.pk' },
      lastMessage: { text: 'Your lab report for CS201 was received.', createdAt: 'Yesterday' },
      unread: 0
    }
  ]);
}
