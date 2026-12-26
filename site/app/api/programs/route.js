import { lms } from '@/lib/lms-data';
import { successResponse, errorResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  const progs = lms.getStore().programs;
  return successResponse(progs);
}

export async function POST(request) {
  try {
    const body = await request.json();
    const newProg = {
      _id: 'prog-' + (body.code || Date.now()).toLowerCase(),
      id: 'prog-' + (body.code || Date.now()).toLowerCase(),
      departmentId: body.departmentId,
      code: body.code,
      name: body.name,
      durationYears: Number(body.durationYears) || 4,
      semesters: Number(body.semesters) || 8
    };
    lms.getStore().programs.push(newProg);
    return successResponse(newProg, 'Program created');
  } catch (err) {
    return errorResponse(err.message);
  }
}
