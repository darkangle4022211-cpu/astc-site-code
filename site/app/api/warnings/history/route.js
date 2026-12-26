import { successResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  return successResponse([
    {
      _id: 'w-1',
      id: 'w-1',
      student: { fullName: 'Ali Ahmed' },
      to: 'ali.ahmed@student.ptut.edu.pk',
      course: { code: 'CS201', title: 'Data Structures' },
      percentage: 62,
      createdAt: Date.now() - 86400000 * 3,
      status: 'sent'
    }
  ]);
}
