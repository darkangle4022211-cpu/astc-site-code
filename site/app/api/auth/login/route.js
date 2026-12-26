import { lms } from '@/lib/lms-data';
import { successResponse, errorResponse } from '@/lib/lms-session';
import { cookies } from 'next/headers';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function POST(request) {
  try {
    const body = await request.json();
    const { email, password, role } = body || {};

    if (!email) {
      return errorResponse('Email is required', 422);
    }

    let user = lms.findUser(email);
    
    // Auto-create or resolve user for demo convenience if not found
    if (!user) {
      const selectedRole = role || (email.includes('teacher') ? 'teacher' : email.includes('admin') ? 'admin' : 'student');
      const users = lms.getStore().users;
      user = users.find(u => u.role === selectedRole);
    }

    if (!user) {
      return errorResponse('Invalid credentials', 401);
    }

    const cookieStore = await cookies();
    cookieStore.set('ptut_user_id', user.id, {
      path: '/',
      httpOnly: false,
      maxAge: 60 * 60 * 24 * 7, // 7 days
      sameSite: 'lax'
    });

    return successResponse({
      user,
      redirect: `/${user.role}`
    }, 'Login successful');
  } catch (err) {
    return errorResponse(err.message, 500);
  }
}
