import Behaviour from './behaviour';

export const metadata = {
  title: "ASTC \u2014 Academic Support & Training Center | Powered by PTUT",
  description: "Instructor-led technical training, internships and venture support at Punjab Tianjin University of Technology, Lahore.",
};

export default function Page() {
  return (
    <>
      <header className="hdr">
        <div className="wrap hdr__in">
          <a className="brand" href="/">
            <img src="/brand/astc-mark-256.png" alt="" width="34" height="34" />
            <span className="brand__txt"><b>ASTC</b><span>Powered by PTUT</span></span>
          </a>
          <button className="burger" aria-label="Menu" aria-expanded="false" aria-controls="nav"><span></span></button>
          <nav className="nav" id="nav">
              <a href="/programs">Programs</a>
              <a href="/internships">Internships</a>
              <a href="/team">Team</a>
              <a href="/about">About</a>
              <a href="/promotions">Promotions</a>
              <a href="/lms" style={{ color: '#38bdf8', fontWeight: '700' }}>PAI Class LMS ⚡</a>
          </nav>
          <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
            <a className="btn btn--primary btn--sm" href="/apply">Enrol</a>
            <a className="btn btn--ghost btn--sm" href="/login" style={{ borderColor: 'rgba(56,189,248,0.4)', color: '#38bdf8' }}>LMS Login</a>
          </div>
        </div>
      </header>
      <main>
      <div id="world"></div>

      {/* ══════════════════ BACKING ══════════════════ */}
      <div className="backing">
        <div className="wrap backing__in">
          <img className="backing__logo" src="/brand/astc-logo-600.png" alt="ASTC — powered by PTUT" width="150" height="138" />
          <dl className="backing__f">
            <div><dt>Backed by</dt><dd>Punjab Tianjin University of Technology, Lahore</dd></div>
            <div><dt>Sector</dt><dd>Public · chartered by the Government of Punjab</dd></div>
            <div><dt>Recognition</dt><dd>HEC-recognised</dd></div>
            <div><dt>Partners</dt><dd>TUTE · TJPU · TCU, Tianjin</dd></div>
          </dl>
        </div>
      </div>

      {/* ══════════════════ THREE DOORS ══════════════════ */}
      <section className="section">
        <div className="wrap">
          <p className="eyebrow">What ASTC is</p>
          <h2>An academic support centre that behaves like a studio.</h2>
          <p className="lede">
            Inside Pakistan's first public-sector technology university, doing the part a degree
            can't do alone: put you in front of the tools industry actually uses, then keep you
            there until you've shipped something real. Three ways in — and they connect.
          </p>

          <div className="grid grid--3" style={{ marginTop: 'var(--sp-7)' }}>
            <article className="card card--lift edge edge--blue door">
              <span className="door__n">01 / Train</span>
              <h3>Twelve programs, three tiers</h3>
              <p>Short courses, micro-certifications and nano-degrees. Build-first, laptops open from minute one, every session ends with something running.</p>
              <a className="btn btn--ghost btn--sm" href="/programs">Browse programs</a>
            </article>
            <article className="card card--lift edge edge--green door">
              <span className="door__n">02 / Intern</span>
              <h3>Paid and unpaid placements</h3>
              <p>Real work with real deadlines inside the centre's own teams — AI, the software house, the EV lab and outreach. Mentored, not busywork.</p>
              <a className="btn btn--ghost btn--sm" href="/internships">See openings</a>
            </article>
            <article className="card card--lift edge edge--red door">
              <span className="door__n">03 / Build</span>
              <h3>Your own products</h3>
              <p>The software house and incubation route, for students who'd rather start the company than join one. Software, AI products, and the discipline to run them.</p>
              <a className="btn btn--ghost btn--sm" href="/about">How it works</a>
            </article>
          </div>
        </div>
      </section>

      {/* ══════════════════ INTAKE ══════════════════ */}
      <section className="section intake-band">
        <div className="wrap">
          <div className="intake">
            <div className="intake__l">
              <p className="eyebrow eyebrow--red">Summer 2026 · June – July</p>
              <h2>Twelve programs open this summer.</h2>
              <p className="lede">
                Seven short courses, two micro-certifications and three nano-degrees — AI, computer
                vision, agentic systems, Java, digital marketing, IP, cybersecurity and EV
                technology. Open to every department.
              </p>
              <div className="btnrow">
                <a className="btn btn--primary" href="/apply">Enrol now</a>
                <a className="btn btn--ghost" href="/programs">See all twelve</a>
              </div>
            </div>
            <dl className="intake__r">
              <div><dt>PTUT students</dt><dd>PKR 6,500</dd></div>
              <div><dt>Group of three</dt><dd>PKR 5,500 <i>each</i></dd></div>
              <div><dt>Outside students</dt><dd>PKR 7,500</dd></div>
              <div><dt>Professionals</dt><dd>PKR 9,000</dd></div>
              <div className="intake__sep"><dt>Micro-certification</dt><dd>PKR 15,000</dd></div>
              <div><dt>Nano-degree</dt><dd>PKR 20,000</dd></div>
            </dl>
          </div>
        </div>
      </section>

      {/* ══════════════════ CURRENT COHORT & LMS ══════════════════ */}
      <section className="section">
        <div className="wrap">
          <p className="eyebrow eyebrow--green">The cohort running right now</p>
          <h2>AI Automation, AI Agents &amp; Vibe Coding</h2>
          <p className="lede">
            Four weeks, twenty sessions, one shipped product — <b>PAI-Class</b>, the AI-powered LMS the cohort designs,
            builds and deploys together, then demos for certification. No lecture decks.
          </p>
          <div className="grid grid--4" style={{ marginTop: 'var(--sp-7)' }}>
            <div className="card wk"><span>Week 1</span><h3>Foundations</h3><p>n8n from zero, AI-generated workflows, APIs and endpoints, the MD-file SDLC end to end.</p></div>
            <div className="card wk"><span>Week 2</span><h3>Advanced n8n</h3><p>Webhooks, REST patterns, OAuth2, error handling, sub-workflows assembling the capstone backend.</p></div>
            <div className="card wk"><span>Week 3</span><h3>AI agents</h3><p>Agent anatomy, RAG, memory, multi-agent routing with guardrails, and the assignment checker.</p></div>
            <div className="card wk"><span>Week 4</span><h3>Ship it</h3><p>Hosting, env vars, security, versioning — localhost to a live URL, then the demo.</p></div>
          </div>

          <div style={{ marginTop: 'var(--sp-6)', padding: '24px', background: 'linear-gradient(135deg, rgba(56,189,248,0.1), rgba(16,185,129,0.1))', border: '1px solid rgba(56,189,248,0.3)', borderRadius: '16px', display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: '20px' }}>
            <div>
              <span className="pill pill--blue" style={{ marginBottom: '8px', display: 'inline-block' }}>Live Project Capstone</span>
              <h3 style={{ margin: '4px 0 8px', fontSize: '20px' }}>Explore PAI-Class LMS (PTUT Learning &amp; Attendance System)</h3>
              <p style={{ margin: 0, color: 'var(--ink-mid)', maxWidth: '640px', fontSize: '14px' }}>
                Try the live portals: Student swipe attendance, Teacher urgent action center, quiz generator, and course-grounded RAG AI tutor.
              </p>
            </div>
            <div style={{ display: 'flex', gap: '12px' }}>
              <a className="btn btn--primary" href="/lms">Launch PAI-Class LMS →</a>
              <a className="btn btn--ghost" href="/login">Quick Login</a>
            </div>
          </div>
        </div>
      </section>

      {/* ══════════════════ CTA ══════════════════ */}
      <section className="section">
        <div className="wrap">
          <div className="home-cta">
            <p className="eyebrow eyebrow--center">Admissions</p>
            <h2>Come and build something that runs.</h2>
            <p className="lede">Cohorts are small and instructor-led. Tell us which program you want and we'll send the outline, the schedule and the fee structure.</p>
            <div className="btnrow">
              <a className="btn btn--primary" href="/apply">Enrol in a program</a>
              <a className="btn btn--ghost" href="/apply/internship">Apply for an internship</a>
            </div>
          </div>
        </div>
      </section>
      </main>
      <footer className="ftr">
        <div className="wrap">
          <div className="ftr__grid">
            <div>
              <a className="brand" href="/">
                <img src="/brand/astc-mark-256.png" alt="" width="34" height="34" />
                <span className="brand__txt"><b>ASTC</b><span>Powered by PTUT</span></span>
              </a>
              <p className="ftr__note">
                The Academic Support &amp; Training Center at Punjab Tianjin University of
                Technology, Lahore — a public-sector, HEC-recognised technology university
                chartered by the Government of Punjab.
              </p>
            </div>
            <div>
              <h4>Learn</h4>
              <ul>
                <li><a href="/programs">All programs</a></li>
                <li><a href="/internships">Internships</a></li>
                <li><a href="/promotions">Promotions</a></li>
              </ul>
            </div>
            <div>
              <h4>Centre</h4>
              <ul>
                <li><a href="/about">About ASTC</a></li>
                <li><a href="/team">Team</a></li>
                <li><a href="/admin">Admin panel</a></li>
              </ul>
            </div>
            <div>
              <h4>Apply</h4>
              <ul>
                <li><a href="/apply">Enrol in a program</a></li>
                <li><a href="/apply/internship">Internship application</a></li>
              </ul>
            </div>
          </div>
          <div className="ftr__base">
            <span>Academic Support &amp; Training Center, PTUT · Sector C-2 Township, Lahore</span>
            <span data-ph>info@astc.ptut.edu.pk · +92 42 9933 2438</span>
          </div>
        </div>
      </footer>
      <Behaviour />
    </>
  );
}
