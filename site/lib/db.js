/**
 * Supabase data layer — plain `fetch` against PostgREST, zero dependencies.
 *
 * Why no client library: the whole backend has to be written without being able
 * to install or run anything locally, so every added package is an untested
 * guess at an API surface. PostgREST's HTTP contract is stable and documented,
 * `fetch` is built in, and this works identically on the Node and Edge runtimes.
 *
 * Everything here uses the SERVICE ROLE key and therefore bypasses RLS. That is
 * why this module must never be imported into a client component — it is
 * server-only, and the guard below makes a mistake fail loudly rather than
 * silently shipping the key to a browser.
 */

if (typeof window !== 'undefined') {
  throw new Error('lib/db.js is server-only — it holds the service role key.');
}

const URL_BASE = process.env.SUPABASE_URL || '';
const SERVICE_KEY = process.env.SUPABASE_SERVICE_KEY || '';

/** True once both env vars are present. Everything degrades gracefully until then. */
export const dbConfigured = Boolean(URL_BASE && SERVICE_KEY);

function rest(path, { method = 'GET', body, prefer, query } = {}) {
  if (!dbConfigured) {
    return Promise.reject(new Error('DB_NOT_CONFIGURED'));
  }
  const qs = query ? `?${query}` : '';
  return fetch(`${URL_BASE}/rest/v1/${path}${qs}`, {
    method,
    headers: {
      apikey: SERVICE_KEY,
      Authorization: `Bearer ${SERVICE_KEY}`,
      'Content-Type': 'application/json',
      ...(prefer ? { Prefer: prefer } : {}),
    },
    body: body ? JSON.stringify(body) : undefined,
    cache: 'no-store',
  }).then(async (r) => {
    const text = await r.text();
    if (!r.ok) {
      throw new Error(`Supabase ${r.status}: ${text.slice(0, 300)}`);
    }
    return text ? JSON.parse(text) : null;
  });
}

/* ------------------------------------------------------------------ shape
   The DB uses snake_case (Postgres convention); the front end was built
   against camelCase. Mapping lives here so neither side has to care. */

const courseOut = (r) => ({
  id: r.id, title: r.title, tier: r.tier, tierLabel: r.tier_label,
  duration: r.duration, fee: r.fee, accent: r.accent, topic: r.topic,
  description: r.description, recognition: r.recognition,
  objectives: r.objectives || [], modules: r.modules || [],
  intake: r.intake, published: r.published,
});

const courseIn = (c) => ({
  id: c.id, title: c.title, tier: c.tier, tier_label: c.tierLabel,
  duration: c.duration, fee: c.fee ?? null, accent: c.accent, topic: c.topic,
  description: c.description || '', recognition: c.recognition || '',
  objectives: c.objectives || [], modules: c.modules || [],
  intake: c.intake || '', published: !!c.published,
});

const internOut = (r) => ({
  id: r.id, title: r.title, team: r.team, type: r.type, stipend: r.stipend,
  duration: r.duration, mode: r.mode, openings: r.openings, deadline: r.deadline,
  summary: r.summary, skills: r.skills || [],
  responsibilities: r.responsibilities || [], published: r.published,
});

const internIn = (i) => ({
  id: i.id, title: i.title, team: i.team || '', type: i.type || 'Paid',
  stipend: i.stipend || '', duration: i.duration || '', mode: i.mode || '',
  openings: Number(i.openings) || 1, deadline: i.deadline || '',
  summary: i.summary || '', skills: i.skills || [],
  responsibilities: i.responsibilities || [], published: !!i.published,
});

const subOut = (r) => ({
  id: r.id, kind: r.kind, status: r.status, name: r.name, email: r.email,
  phone: r.phone, targetId: r.target_id, targetName: r.target_name,
  fee: r.fee, payload: r.payload || {}, createdAt: r.created_at,
});

/* --------------------------------------------------------------- courses */

export async function listCourses({ publishedOnly = false } = {}) {
  const q = new URLSearchParams({ select: '*', order: 'sort_order.asc,created_at.asc' });
  if (publishedOnly) q.set('published', 'eq.true');
  const rows = await rest('courses', { query: q.toString() });
  return rows.map(courseOut);
}

export async function upsertCourse(course) {
  const rows = await rest('courses', {
    method: 'POST',
    body: courseIn(course),
    // merge-duplicates makes this an upsert on the primary key, so the admin
    // panel can use one code path for create and edit.
    prefer: 'resolution=merge-duplicates,return=representation',
  });
  return courseOut(rows[0]);
}

export async function deleteCourse(id) {
  await rest('courses', { method: 'DELETE', query: `id=eq.${encodeURIComponent(id)}` });
}

/* ----------------------------------------------------------- internships */

export async function listInternships({ publishedOnly = false } = {}) {
  const q = new URLSearchParams({ select: '*', order: 'sort_order.asc,created_at.asc' });
  if (publishedOnly) q.set('published', 'eq.true');
  const rows = await rest('internships', { query: q.toString() });
  return rows.map(internOut);
}

export async function upsertInternship(item) {
  const rows = await rest('internships', {
    method: 'POST',
    body: internIn(item),
    prefer: 'resolution=merge-duplicates,return=representation',
  });
  return internOut(rows[0]);
}

export async function deleteInternship(id) {
  await rest('internships', { method: 'DELETE', query: `id=eq.${encodeURIComponent(id)}` });
}

/* ----------------------------------------------------------- submissions */

export async function listSubmissions({ limit = 200 } = {}) {
  const q = new URLSearchParams({
    select: '*', order: 'created_at.desc', limit: String(limit),
  });
  const rows = await rest('submissions', { query: q.toString() });
  return rows.map(subOut);
}

export async function createSubmission(sub) {
  const rows = await rest('submissions', {
    method: 'POST',
    body: {
      kind: sub.kind,
      name: sub.name,
      email: sub.email,
      phone: sub.phone || '',
      target_id: sub.targetId || '',
      target_name: sub.targetName || '',
      fee: sub.fee || '',
      payload: sub.payload || {},
    },
    prefer: 'return=representation',
  });
  return subOut(rows[0]);
}

export async function setSubmissionStatus(id, status) {
  const rows = await rest('submissions', {
    method: 'PATCH',
    query: `id=eq.${encodeURIComponent(id)}`,
    body: { status },
    prefer: 'return=representation',
  });
  return rows[0] ? subOut(rows[0]) : null;
}

export async function deleteSubmission(id) {
  await rest('submissions', { method: 'DELETE', query: `id=eq.${encodeURIComponent(id)}` });
}

/* ------------------------------------------------------------- seeding */

/** Bulk-insert the build-time seed. Used once from the admin panel so a fresh
 *  database starts with the real twelve programs rather than empty. */
export async function seedIfEmpty(seed) {
  const [courses, interns] = await Promise.all([listCourses(), listInternships()]);
  const out = { courses: 0, internships: 0 };
  if (!courses.length && seed.programs?.length) {
    await rest('courses', {
      method: 'POST',
      body: seed.programs.map((p, i) => ({ ...courseIn(p), sort_order: i })),
      prefer: 'resolution=merge-duplicates',
    });
    out.courses = seed.programs.length;
  }
  if (!interns.length && seed.internships?.length) {
    await rest('internships', {
      method: 'POST',
      body: seed.internships.map((r, i) => ({ ...internIn(r), sort_order: i })),
      prefer: 'resolution=merge-duplicates',
    });
    out.internships = seed.internships.length;
  }
  return out;
}
