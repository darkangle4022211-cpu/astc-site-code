import { lms } from '@/lib/lms-data';
import { successResponse, errorResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  const teachers = lms.getStore().users.filter(u => u.role === 'teacher');
  return successResponse({
    items: teachers,
    total: teachers.length
  });
}

export async function POST(request) {
  try {
    const body = await request.json();
    const newTeacher = {
      _id: 'usr-teach-' + Date.now(),
      id: 'usr-teach-' + Date.now(),
      role: 'teacher',
      fullName: body.fullName || body.name,
      email: body.email,
      employeeId: body.employeeId || `T-${Math.floor(1000 + Math.random() * 9000)}`,
      departmentId: body.departmentId || 'dept-cs',
      designation: body.designation || 'Lecturer',
      qualification: body.qualification || 'MS Computer Science',
      phone: body.phone || '+92-300-0000000',
      status: 'active'
    };
    lms.getStore().users.push(newTeacher);
    return successResponse(newTeacher, 'Teacher registered successfully');
  } catch (err) {
    return errorResponse(err.message);
  }
}
