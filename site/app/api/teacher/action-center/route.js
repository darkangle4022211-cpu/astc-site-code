import { successResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  return successResponse({
    clear: false,
    actions: [
      {
        urgency: 'high',
        icon: '📝',
        label: '2 Student Submissions Pending Review',
        hint: 'Data Structures Assignment 1 submitted by students',
        route: 'assignments',
        params: {}
      },
      {
        urgency: 'medium',
        icon: '📅',
        label: "Mark Today's Attendance",
        hint: 'CS201 Data Structures · Lab 3 (09:00 - 10:30)',
        route: 'attendance',
        params: {}
      },
      {
        urgency: 'low',
        icon: '🤖',
        label: 'AI Capstone Projects Ready',
        hint: '3 student capstone models awaiting evaluation',
        route: 'resources',
        params: {}
      }
    ]
  });
}
