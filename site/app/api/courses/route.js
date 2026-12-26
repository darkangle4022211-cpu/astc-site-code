import { listCourses, upsertCourse, dbConfigured } from '@/lib/db';
import { json, guard, requireAdmin, isAdmin } from '@/lib/api';
import { lms } from '@/lib/lms-data';
import fs from 'fs';
import path from 'path';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function getAstcFallbackCourses() {
  try {
    const file = path.join(process.cwd(), 'content', 'programs.json');
    if (fs.existsSync(file)) {
      const data = JSON.parse(fs.readFileSync(file, 'utf8'));
      return data.programs || [];
    }
  } catch (e) {
    // fallback
  }
  return [];
}

/**
 * Unified endpoint for both ASTC training programs and PAI-Class LMS courses.
 */
export const GET = guard(async (req) => {
  const url = new URL(req.url);
  const teacherId = url.searchParams.get('teacherId');
  const dept = url.searchParams.get('departmentId');

  // ASTC programs
  let astcCourses = [];
  try {
    if (dbConfigured) {
      const admin = await isAdmin();
      astcCourses = await listCourses({ publishedOnly: !admin });
    } else {
      astcCourses = getAstcFallbackCourses();
    }
  } catch (e) {
    astcCourses = getAstcFallbackCourses();
  }

  // PAI-Class LMS courses
  let lmsCourses = lms.getStore().courses;
  if (teacherId) {
    const matched = lmsCourses.filter(c => (c.teacherIds || []).includes(teacherId));
    if (matched.length > 0) lmsCourses = matched;
  }
  if (dept) {
    lmsCourses = lmsCourses.filter(c => c.departmentId === dept);
  }

  return json({
    success: true,
    courses: astcCourses,
    data: lmsCourses
  });
});

export const POST = guard(async (req) => {
  const body = await req.json();
  const url = new URL(req.url);

  // If adding a PAI-Class LMS course
  if (body?.courseCode || body?.creditHours) {
    const newCourse = {
      _id: 'c-' + (body.code || body.courseCode || Date.now()).toLowerCase(),
      id: 'c-' + (body.code || body.courseCode || Date.now()).toLowerCase(),
      code: body.code || body.courseCode,
      courseCode: body.courseCode || body.code,
      title: body.title,
      description: body.description || '',
      creditHours: Number(body.creditHours) || 3,
      departmentId: body.departmentId || 'dept-cs',
      programId: body.programId || 'prog-bscs',
      semester: Number(body.semester) || 1,
      teacherIds: body.teacherIds || [],
      syllabus: body.syllabus || ''
    };
    lms.getStore().courses.push(newCourse);
    return json({ success: true, data: newCourse });
  }

  // ASTC course
  if (!body?.title?.trim()) return json({ error: 'Title is required' }, 400);
  if (!body.id) {
    body.id = body.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  }
  return json({ course: await upsertCourse(body) });
});
