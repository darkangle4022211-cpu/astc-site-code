import { lms } from '@/lib/lms-data';
import { successResponse, errorResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request) {
  const url = new URL(request.url);
  const search = (url.searchParams.get('search') || '').toLowerCase();
  let students = lms.getStore().users.filter(u => u.role === 'student');

  if (search) {
    students = students.filter(s =>
      s.fullName.toLowerCase().includes(search) ||
      s.email.toLowerCase().includes(search) ||
      (s.rollNo || '').toLowerCase().includes(search)
    );
  }

  return successResponse({
    items: students,
    total: students.length,
    page: 1,
    perPage: 50
  });
}

export async function POST(request) {
  try {
    const body = await request.json();
    const newStudent = {
      _id: 'usr-stud-' + Date.now(),
      id: 'usr-stud-' + Date.now(),
      role: 'student',
      fullName: body.fullName || body.name,
      email: body.email,
      rollNo: body.rollNo || `2026-BSCS-${Math.floor(1000 + Math.random() * 9000)}`,
      departmentId: body.departmentId || 'dept-cs',
      programId: body.programId || 'prog-bscs',
      semester: Number(body.semester) || 1,
      section: body.section || 'A',
      phone: body.phone || '+92-300-0000000',
      status: 'active'
    };
    lms.getStore().users.push(newStudent);
    return successResponse(newStudent, 'Student registered successfully');
  } catch (err) {
    return errorResponse(err.message);
  }
}
