/* ============================================================
   Front-end integration test — no browser required.

   Runs the real SPA modules (app.js, components.js, subject-ai.js,
   student-quiz.js, teacher-quiz.js) inside a minimal DOM shim, with fetch
   pointed at the live PHP server and a genuine authenticated session.

   This catches what `node --check` cannot: undefined globals, bad selectors,
   template errors, and wrong API response handling. jsdom is unavailable
   here (the npm registry is blocked by the egress firewall), so the shim
   implements only what these modules actually touch.

   Usage:  node tests/frontend_test.mjs
   ============================================================ */

import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import path from 'node:path';

const BASE = 'http://127.0.0.1:8000';
const JS = path.join(import.meta.dirname, '..', 'public', 'assets', 'js');

let pass = 0, fail = 0;
const check = (label, ok, detail = '') => {
  ok ? pass++ : fail++;
  console.log(`  [${ok ? 'PASS' : 'FAIL'}] ${label.padEnd(56)} ${detail}`);
};

/* ---------------- Auth against the real server ---------------- */

async function login(email, password, role) {
  const res = await fetch(`${BASE}/api/auth/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, password, role }),
  });
  const cookie = (res.headers.getSetCookie?.() || []).map(c => c.split(';')[0]).join('; ');
  const body = await res.json();
  if (!body.success) throw new Error(`login failed: ${body.message}`);

  // The CSRF token lives in a meta tag on the portal shell.
  const page = await fetch(`${BASE}/${role}`, { headers: { cookie } });
  const html = await page.text();
  const csrf = html.match(/name="csrf-token" content="([^"]+)"/)?.[1] || '';
  return { cookie, csrf };
}

/* ---------------- Minimal DOM shim ---------------- */

function makeElement(tag = 'div') {
  const el = {
    tagName: tag.toUpperCase(),
    children: [],
    dataset: {},
    style: {},
    _text: '',
    _html: '',
    classList: {
      _s: new Set(),
      add(...c) { c.forEach(x => this._s.add(x)); },
      remove(...c) { c.forEach(x => this._s.delete(x)); },
      toggle(c, on) { on === undefined ? (this._s.has(c) ? this._s.delete(c) : this._s.add(c)) : (on ? this._s.add(c) : this._s.delete(c)); },
      contains(c) { return this._s.has(c); },
    },
    get textContent() { return this._text; },
    // escapeHtml() relies on textContent -> innerHTML doing HTML escaping.
    set textContent(v) {
      this._text = String(v ?? '');
      this._html = this._text
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    },
    get innerHTML() { return this._html; },
    set innerHTML(v) { this._html = String(v ?? ''); },
    setAttribute() {}, getAttribute() { return null; },
    appendChild(c) { this.children.push(c); return c; },
    removeChild(c) { this.children = this.children.filter(x => x !== c); },
    remove() {},
    insertAdjacentHTML(_pos, html) { this._html += html; },
    addEventListener() {}, removeEventListener() {},
    querySelectorAll() { return []; },
    scrollTo() {}, focus() {}, click() {},
    closest() { return null; },

    /**
     * Enough of querySelector to model the one pattern these modules rely on:
     * insert a placeholder with insertAdjacentHTML, then find it by class and
     * remove() it (the chat "typing" bubble). Without this the harness cannot
     * tell a working swap from a leaked placeholder.
     */
    querySelector(sel) {
      if (!sel || !sel.startsWith('.')) return null;
      const cls = sel.slice(1);
      const open = new RegExp(`<(\\w+)([^>]*\\bclass="[^"]*\\b${cls}\\b[^"]*")[^>]*>`);
      const m = open.exec(this._html);
      if (!m) return null;

      const tag = m[1];
      const start = m.index;
      // Walk forward counting nested same-tag opens so we cut at the matching
      // close rather than the first one.
      const scan = new RegExp(`<${tag}\\b[^>]*>|</${tag}>`, 'g');
      scan.lastIndex = start;
      let depth = 0, end = -1, t;
      while ((t = scan.exec(this._html)) !== null) {
        depth += t[0].startsWith('</') ? -1 : 1;
        if (depth === 0) { end = t.index + t[0].length; break; }
      }
      if (end === -1) return null;

      const self = this;
      return {
        remove() { self._html = self._html.slice(0, start) + self._html.slice(end); },
        classList: { add() {}, remove() {}, contains: () => true, toggle() {} },
        querySelector: () => null,
      };
    },
  };
  return el;
}

function installDom(context) {
  const registry = new Map();

  const document = {
    // app.js reads the CSRF meta at load time.
    querySelector(sel) {
      if (sel.includes('csrf-token')) return { getAttribute: () => 'test-csrf-token' };
      return registry.get(sel) || null;
    },
    querySelectorAll() { return []; },
    getElementById(id) { return registry.get('#' + id) || null; },
    createElement(tag) { return makeElement(tag); },
    addEventListener() {}, removeEventListener() {},
    dispatchEvent() {},
    body: makeElement('body'),
    title: '',
    _registry: registry,
  };

  // The modules publish themselves with `window.X = X`. In a vm the context
  // object *is* the global, so `window` must alias the global rather than be
  // a separate object — otherwise those assignments vanish.
  Object.assign(context, {
    document,
    location: { hash: '', href: '' },
    addEventListener() {}, removeEventListener() {},
    dispatchEvent() {},
    scrollTo() {},
    navigator: { userAgent: 'node' },
    setTimeout, clearTimeout, setInterval, clearInterval,
    requestAnimationFrame: (fn) => fn(),
    URLSearchParams,
    CustomEvent: class { constructor(t, o) { this.type = t; Object.assign(this, o); } },
    console, FormData, AbortController,
  });
  return { document };
}

/* ---------------- Load the real modules ---------------- */

function loadModules(session, files) {
  const ctx = {};

  // Real HTTP to the live server, carrying the session cookie so the SPA's
  // api() helper exercises genuine endpoints and genuine authorisation.
  ctx.fetch = async (url, opts = {}) => {
    const headers = { ...(opts.headers || {}), cookie: session.cookie };
    if (session.csrf) headers['X-CSRF-Token'] = session.csrf;
    return fetch(url.startsWith('http') ? url : BASE + url, { ...opts, headers });
  };

  installDom(ctx);
  const sandbox = vm.createContext(ctx);
  // Alias window to the global so `window.App = App` is observable on ctx.
  vm.runInContext('globalThis.window = globalThis;', sandbox);

  for (const f of files) {
    const code = readFileSync(path.join(JS, f), 'utf8');
    try {
      vm.runInContext(code, sandbox, { filename: f });
    } catch (e) {
      throw new Error(`${f} threw while loading: ${e.message}`);
    }
  }
  return { ctx, sandbox };
}

/** Capture route definitions registered by the portal modules. */
function captureRoutes(ctx) {
  const routes = {};
  const original = ctx.App.route;
  ctx.App.route = (name, def) => { routes[name] = def; return original(name, def); };
  return routes;
}

/* ================= TESTS ================= */

console.log('\n=== Front-end integration test ===\n');

/* ---- 1. Core modules load ---- */
console.log('1. Module loading');
let teacher, student;
try {
  teacher = await login('ahmed.raza@ptut.edu.pk', 'Teacher@123', 'teacher');
  check('teacher session established', !!teacher.cookie && !!teacher.csrf);
} catch (e) {
  check('teacher session established', false, e.message);
  process.exit(1);
}

const tEnv = loadModules(teacher, ['app.js', 'components.js']);
check('app.js exposes App', typeof tEnv.ctx.App === 'object');
check('components.js exposes UI', typeof tEnv.ctx.UI === 'object');

const tRoutes = captureRoutes(tEnv.ctx);
try {
  const code = readFileSync(path.join(JS, 'subject-ai.js'), 'utf8');
  vm.runInContext(code, tEnv.sandbox, { filename: 'subject-ai.js' });
  check('subject-ai.js loads and exposes SubjectAI', typeof tEnv.ctx.SubjectAI === 'object');
} catch (e) {
  check('subject-ai.js loads', false, e.message);
}
try {
  const code = readFileSync(path.join(JS, 'teacher-quiz.js'), 'utf8');
  vm.runInContext(code, tEnv.sandbox, { filename: 'teacher-quiz.js' });
  check('teacher-quiz.js registers the quizzes route', !!tRoutes.quizzes);
} catch (e) {
  check('teacher-quiz.js loads', false, e.message);
}

/* ---- 2. SubjectAI panel markup ---- */
console.log('\n2. Subject chatbot panel');
const { SubjectAI } = tEnv.ctx;
const panelHtml = SubjectAI.panel('course-123', { title: 'Ask about SE101' });
check('renders a scoped panel root', panelHtml.includes('data-rag="course-123"'));
check('has input, send and body targets',
  ['ragInput', 'ragSend', 'ragBody', 'ragSugg', 'ragStatus'].every(id => panelHtml.includes(id)));
check('input starts disabled until index confirmed', /id="ragInput"[^>]*disabled/.test(panelHtml));
check('coverage card present', SubjectAI.coverageCard().includes('ragCoverage'));

/* ---- 3. Teacher quizzes route renders against the real API ---- */
console.log('\n3. Teacher quizzes route (live API)');
tEnv.ctx.App.user = () => ({ _id: 'x', role: 'teacher' });
try {
  const html = await tRoutes.quizzes.render({});
  check('list view renders', typeof html === 'string' && html.length > 200, `${html.length} chars`);
  check('offers the AI builder', html.includes('AI Quiz Builder'));
  check('subject picker populated from real courses', html.includes('<option value='));
} catch (e) {
  check('list view renders', false, e.message);
}

/* ---- 4. Builder view ---- */
console.log('\n4. AI quiz builder view');
let courseId = '';
try {
  // Use a course this teacher actually owns, otherwise every write is a
  // correct-but-unhelpful 403.
  const me = await tEnv.ctx.App.api('GET', '/api/auth/me');
  const myId = me.data?._id;
  const res = await tEnv.ctx.App.api('GET', '/api/courses');
  const mine = (res.data || []).find(c => (c.teacherIds || []).includes(myId));
  courseId = mine?._id || '';
  const html = await tRoutes.quizzes.render({ build: courseId });
  check('builder renders for a real subject', html.includes('AI Quiz Builder'), courseId.slice(0, 8));
  check('generation controls present',
    ['genCount', 'genDiff', 'genTopic', 'genBtn'].every(id => html.includes(id)));
  check('embeds coverage + upload panels', html.includes('ragCoverage') && html.includes('ragUpload'));
  check('selection bar hidden until a chip is picked', html.includes('id="builderBar"') && html.includes('display:none'));
} catch (e) {
  check('builder renders', false, e.message);
}

/* ---- 5. Student modules ---- */
console.log('\n5. Student portal modules');
const studentEmail = await (async () => {
  if (process.env.TEST_STUDENT_EMAIL) return process.env.TEST_STUDENT_EMAIL;
  // Find a student enrolled in the teacher's course so the quiz and subject
  // views have real data behind them. Rows come back as
  // { enrollment: {...}, student: {...} }.
  const res = await fetch(`${BASE}/api/courses/${courseId}/enrollments`, { headers: { cookie: teacher.cookie } });
  const body = await res.json().catch(() => ({}));
  const row = (body?.data || [])[0];
  return row?.student?.email || '';
})();

try {
  student = await login(studentEmail, 'Student@123', 'student');
  check('student session established', !!student.cookie, studentEmail);
} catch (e) {
  check('student session established', false, `${e.message} (email="${studentEmail}")`);
}

if (student) {
  const sEnv = loadModules(student, ['app.js', 'components.js']);
  const sRoutes = captureRoutes(sEnv.ctx);
  vm.runInContext(readFileSync(path.join(JS, 'subject-ai.js'), 'utf8'), sEnv.sandbox, { filename: 'subject-ai.js' });
  try {
    vm.runInContext(readFileSync(path.join(JS, 'student-quiz.js'), 'utf8'), sEnv.sandbox, { filename: 'student-quiz.js' });
    check('student-quiz.js registers the quizzes route', !!sRoutes.quizzes);
  } catch (e) {
    check('student-quiz.js loads', false, e.message);
  }

  sEnv.ctx.App.user = () => ({ _id: 'y', role: 'student', fullName: 'Test Student' });

  console.log('\n6. Student quiz list + attempt canvas');
  try {
    const html = await sRoutes.quizzes.render({});
    check('quiz list renders', typeof html === 'string' && html.length > 100, `${html.length} chars`);
    const hasQuiz = html.includes('data-start=') || html.includes('badge-success') || html.includes('No quizzes yet');
    check('shows quizzes or a clean empty state', hasQuiz);
  } catch (e) {
    check('quiz list renders', false, e.message);
  }

  try {
    const shell = await sRoutes.quizzes.render({ attempt: 'abc123' });
    check('attempt shell renders a canvas mount', shell.includes('quizCanvas'));
  } catch (e) {
    check('attempt shell renders', false, e.message);
  }

  /* ---- Exercise the real attempt canvas ---- */
  console.log('\n6b. Quiz canvas (drives startAttempt -> live API -> render)');

  // Publish a quiz on the student's own course so there is something to sit.
  let liveQuizId = '';
  try {
    const created = await tEnv.ctx.App.api('POST', '/api/quizzes', {
      courseId,
      title: 'Front-end canvas check',
      questions: [
        { type: 'mcq', question: 'Worst case of quicksort?', options: ['O(n)', 'O(n log n)', 'O(n^2)'], correctIndex: 2, marks: 2, timeLimit: 60 },
        { type: 'true_false', question: 'UDP guarantees delivery.', options: ['True', 'False'], correctIndex: 1, marks: 1, timeLimit: 30 },
      ],
      settings: { allowBacktrack: true, showResults: true },
    });
    liveQuizId = created.data._id;
    await tEnv.ctx.App.api('POST', `/api/quizzes/${liveQuizId}/publish`);
    check('test quiz published on the student\'s course', !!liveQuizId);
  } catch (e) {
    check('test quiz published', false, e.message);
  }

  if (liveQuizId) {
    // The canvas writes into #quizCanvas, so register one the shim can find.
    const canvas = makeElement('div');
    sEnv.ctx.document._registry.set('#quizCanvas', canvas);

    try {
      // after() is what the router calls once markup is mounted.
      await sRoutes.quizzes.after(canvas, { attempt: liveQuizId });
      // startAttempt is async internally; let its promise chain settle.
      await new Promise(r => setTimeout(r, 400));

      const html = canvas.innerHTML;
      check('canvas rendered question UI', html.includes('quiz-q-text'), `${html.length} chars`);
      check('countdown timer present', html.includes('id="quizTimer"'));
      check('options rendered as buttons', (html.match(/data-opt=/g) || []).length >= 2);
      check('progress bar rendered', html.includes('class="progress"'));
      check('question navigator rendered', html.includes('data-jump='));
      check('shows question 1 of 2', html.includes('Question 1 of 2'));
      // The correct answer must never be present in student-facing markup.
      check('no correct answer leaked into canvas',
        !/correctIndex|correctAnswer|explanation/.test(html));

      const listAfter = await sRoutes.quizzes.render({});
      check('quiz now appears in the student list', listAfter.includes('Front-end canvas check'));
    } catch (e) {
      check('canvas exercised', false, e.message);
    }

    // Clean up so repeat runs stay deterministic.
    try {
      await tEnv.ctx.App.api('POST', `/api/quizzes/${liveQuizId}/close`);
    } catch { /* best effort */ }
  }
}

/* ---- 6c. SubjectAI.wire against the live index ---- */
console.log('\n6c. Subject chatbot wiring (live index status)');
if (courseId) {
  const reg = tEnv.ctx.document._registry;
  const els = {};
  for (const id of ['ragBody', 'ragInput', 'ragSend', 'ragSugg', 'ragStatus', 'ragClear', 'ragCoverage']) {
    els[id] = makeElement('div');
    reg.set('#' + id, els[id]);
  }
  reg.set(`[data-rag="${courseId}"]`, makeElement('div'));

  try {
    await SubjectAI.wire(courseId);

    const statusText = els.ragStatus.innerHTML || els.ragStatus.textContent;
    check('status resolved from the API', statusText.length > 0, statusText.replace(/<[^>]+>/g, '').trim().slice(0, 54));

    const indexed = /Ready/.test(statusText);
    if (indexed) {
      check('input enabled once material exists', els.ragInput.disabled === false);
      check('greeting names the indexed documents', els.ragBody.innerHTML.includes('rag-msg'));
      check('starter questions offered', els.ragSugg.innerHTML.includes('data-q='));
      check('coverage card lists documents', els.ragCoverage.innerHTML.includes('idx-item'));

      // Drive a real question through the wired handler: this exercises the
      // ask() path, the live RAG endpoint, and the citation rendering that
      // turns "[1]" into a clickable source chip.
      const before = els.ragBody.innerHTML.length;
      els.ragInput.value = 'What is a deadlock?';
      await els.ragSend.onclick();
      await new Promise(r => setTimeout(r, 200));
      const added = els.ragBody.innerHTML.slice(before);

      check('user message appended', added.includes('rag-msg user'));
      check('assistant answer appended', added.includes('rag-msg bot'));
      check('messages carry dir="auto" for Urdu support', added.includes('dir="auto"'));
      const cited = added.includes('rag-cites') || added.includes('src-chip');
      check('answer shows its sources', cited, cited ? 'citations rendered' : 'no citations');
      check('typing indicator removed', !added.includes('typing-msg'));
    } else {
      // Equally valid: this subject has no material, and the panel must say so
      // rather than offering a chat that cannot answer anything.
      check('input stays disabled with no material', els.ragInput.disabled !== false);
      check('empty state explains why', els.ragBody.innerHTML.includes('No study material'));
      check('coverage card handles empty index', els.ragCoverage.innerHTML.length > 0);
    }
  } catch (e) {
    check('SubjectAI.wire runs', false, e.message);
  }
}

/* ---- 7. Escaping (XSS) ---- */
console.log('\n7. Output escaping');
const { escapeHtml } = tEnv.ctx.App;
check('escapes angle brackets', escapeHtml('<img src=x onerror=alert(1)>').includes('&lt;img'));
check('escapes quotes', escapeHtml('a"b').includes('&quot;'));
const nastyPanel = SubjectAI.panel('c1', { title: '<script>alert(1)</script>' });
check('panel title is escaped', !nastyPanel.includes('<script>alert(1)</script>'));

console.log(`\n=== ${pass} passed, ${fail} failed ===\n`);
process.exit(fail === 0 ? 0 : 1);
