import { lms } from '@/lib/lms-data';
import { successResponse, errorResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET() {
  const depts = lms.getStore().departments;
  return successResponse(depts);
}

export async function POST(request) {
  try {
    const body = await request.json();
    const newDept = {
      _id: 'dept-' + (body.code || Date.now()).toLowerCase(),
      id: 'dept-' + (body.code || Date.now()).toLowerCase(),
      code: body.code,
      name: body.name,
      description: body.description || ''
    };
    lms.getStore().departments.push(newDept);
    return successResponse(newDept, 'Department created');
  } catch (err) {
    return errorResponse(err.message);
  }
}
