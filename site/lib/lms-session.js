import { cookies } from 'next/headers';
import { lms } from './lms-data';

export async function getCurrentLmsUser(request) {
  const cookieStore = await cookies();
  const userId = cookieStore.get('ptut_user_id')?.value;
  
  if (userId) {
    const user = lms.getUserById(userId);
    if (user) return user;
  }

  // If header or referer indicates role, provide sensible fallback
  const referer = request?.headers?.get('referer') || '';
  if (referer.includes('/teacher')) {
    return lms.getUserById('usr-teach-1');
  } else if (referer.includes('/admin') || referer.includes('/lms-admin')) {
    return lms.getUserById('usr-admin-1');
  }

  // Default demo student
  return lms.getUserById('usr-stud-1');
}

export function jsonResponse(data, status = 200) {
  return Response.json(data, {
    status,
    headers: {
      'Content-Type': 'application/json',
      'Cache-Control': 'no-store'
    }
  });
}

export function successResponse(data = null, message = 'OK', status = 200) {
  return jsonResponse({ success: true, message, data }, status);
}

export function errorResponse(message = 'An error occurred', status = 400, errors = null) {
  return jsonResponse({ success: false, message, errors, code: status }, status);
}
