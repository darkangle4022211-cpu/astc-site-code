import Behaviour from './behaviour';

export const metadata = {
  title: "Internships \u2014 ASTC",
  description: "Paid and unpaid internship placements at ASTC, PTUT Lahore.",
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
              <a href="/internships" aria-current="page">Internships</a>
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
      <section className="phead">
        <div className="wrap">
          <p className="eyebrow eyebrow--green">Internships</p>
          <h1>Real work, real deadlines.</h1>
          <p className="lede">Placements inside the centre's own teams — AI and data science, the software house, the EV lab and outreach. Paid and unpaid tracks, both mentored, both shipping something that goes into use.</p>
        </div>
      </section>

      <section className="section">
        <div className="wrap">
          <div className="grid grid--2">
            <article className="card edge edge--green intern" data-ph>
              <div className="intern__top">
                <span className="pill pill--green">Paid</span>
                <span className="intern__open">4 openings</span>
              </div>
              <h3>AI Engineering Intern</h3>
              <p className="intern__team">AI &amp; Data Science</p>
              <p className="intern__sum">Build and ship AI agent workflows alongside the ASTC engineering team, from prototype to a deployed internal tool.</p>
              <dl className="intern__meta">
                <div><dt>Stipend</dt><dd>PKR 25,000 / month</dd></div>
                <div><dt>Duration</dt><dd>3 months</dd></div>
                <div><dt>Mode</dt><dd>On-site · PTUT Lahore</dd></div>
                <div><dt>Apply by</dt><dd>2026-05-30</dd></div>
              </dl>
              <div className="intern__skills"><span className="tag">Python</span><span className="tag">LLM APIs</span><span className="tag">n8n or similar</span><span className="tag">Git</span></div>
              <details className="intern__more">
                <summary>What you'll actually do</summary>
                <ul><li>Prototype agent workflows against real briefs</li><li>Write and maintain evaluation harnesses</li><li>Ship at least one tool into production use</li><li>Document what you build for the next cohort</li></ul>
              </details>
              <a className="btn btn--blue btn--sm intern__cta" href="/apply/internship?role=ai-eng-intern">Apply for this role</a>
            </article>
            <article className="card edge edge--green intern" data-ph>
              <div className="intern__top">
                <span className="pill pill--green">Paid</span>
                <span className="intern__open">3 openings</span>
              </div>
              <h3>Frontend Engineering Intern</h3>
              <p className="intern__team">Software House</p>
              <p className="intern__sum">Work on the centre's own products and client projects in React and Next.js, with design review every week.</p>
              <dl className="intern__meta">
                <div><dt>Stipend</dt><dd>PKR 20,000 / month</dd></div>
                <div><dt>Duration</dt><dd>3 months</dd></div>
                <div><dt>Mode</dt><dd>Hybrid · PTUT Lahore</dd></div>
                <div><dt>Apply by</dt><dd>2026-05-30</dd></div>
              </dl>
              <div className="intern__skills"><span className="tag">JavaScript</span><span className="tag">React</span><span className="tag">CSS</span><span className="tag">Accessibility basics</span></div>
              <details className="intern__more">
                <summary>What you'll actually do</summary>
                <ul><li>Build interfaces from design specs</li><li>Own a feature end to end</li><li>Take part in weekly design review</li><li>Keep Lighthouse scores green</li></ul>
              </details>
              <a className="btn btn--blue btn--sm intern__cta" href="/apply/internship?role=frontend-intern">Apply for this role</a>
            </article>
            <article className="card edge edge--blue intern" data-ph>
              <div className="intern__top">
                <span className="pill pill--blue">Unpaid</span>
                <span className="intern__open">6 openings</span>
              </div>
              <h3>EV Diagnostics Lab Intern</h3>
              <p className="intern__team">EV &amp; Renewable Energy</p>
              <p className="intern__sum">Hands-on time in the EV lab, assisting with powertrain teardown, battery diagnostics and safety testing.</p>
              <dl className="intern__meta">
                <div><dt>Stipend</dt><dd>Unpaid · certificate and lab access</dd></div>
                <div><dt>Duration</dt><dd>2 months</dd></div>
                <div><dt>Mode</dt><dd>On-site · PTUT Lahore</dd></div>
                <div><dt>Apply by</dt><dd>2026-06-15</dd></div>
              </dl>
              <div className="intern__skills"><span className="tag">Basic electrical theory</span><span className="tag">Multimeter use</span><span className="tag">Lab safety discipline</span></div>
              <details className="intern__more">
                <summary>What you'll actually do</summary>
                <ul><li>Assist with powertrain teardown and reassembly</li><li>Log diagnostic results accurately</li><li>Support safety and compliance checks</li><li>Help run demo sessions for short-course cohorts</li></ul>
              </details>
              <a className="btn btn--blue btn--sm intern__cta" href="/apply/internship?role=ev-lab-intern">Apply for this role</a>
            </article>
            <article className="card edge edge--green intern" data-ph>
              <div className="intern__top">
                <span className="pill pill--green">Paid</span>
                <span className="intern__open">2 openings</span>
              </div>
              <h3>Digital Marketing Intern</h3>
              <p className="intern__team">Outreach</p>
              <p className="intern__sum">Run live campaigns for ASTC's own intakes and measure what actually moves enrolment.</p>
              <dl className="intern__meta">
                <div><dt>Stipend</dt><dd>PKR 18,000 / month</dd></div>
                <div><dt>Duration</dt><dd>3 months</dd></div>
                <div><dt>Mode</dt><dd>Hybrid · PTUT Lahore</dd></div>
                <div><dt>Apply by</dt><dd>2026-06-01</dd></div>
              </dl>
              <div className="intern__skills"><span className="tag">SEO basics</span><span className="tag">Meta &amp; Google Ads</span><span className="tag">Copywriting</span><span className="tag">Analytics</span></div>
              <details className="intern__more">
                <summary>What you'll actually do</summary>
                <ul><li>Plan and run intake campaigns</li><li>Produce content for social channels</li><li>Report on funnel performance weekly</li><li>A/B test landing copy</li></ul>
              </details>
              <a className="btn btn--blue btn--sm intern__cta" href="/apply/internship?role=digital-marketing-intern">Apply for this role</a>
            </article>
            <article className="card edge edge--blue intern" data-ph>
              <div className="intern__top">
                <span className="pill pill--blue">Unpaid</span>
                <span className="intern__open">2 openings</span>
              </div>
              <h3>Research Assistant — Applied AI</h3>
              <p className="intern__team">AI &amp; Data Science</p>
              <p className="intern__sum">Support applied AI research with a view to a conference submission.</p>
              <dl className="intern__meta">
                <div><dt>Stipend</dt><dd>Unpaid · co-authorship credit</dd></div>
                <div><dt>Duration</dt><dd>4 months</dd></div>
                <div><dt>Mode</dt><dd>On-site · PTUT Lahore</dd></div>
                <div><dt>Apply by</dt><dd>2026-06-20</dd></div>
              </dl>
              <div className="intern__skills"><span className="tag">Python</span><span className="tag">Literature review</span><span className="tag">Academic writing</span></div>
              <details className="intern__more">
                <summary>What you'll actually do</summary>
                <ul><li>Run and document experiments</li><li>Maintain the reproducibility of results</li><li>Draft sections of the write-up</li><li>Present findings at the internal seminar</li></ul>
              </details>
              <a className="btn btn--blue btn--sm intern__cta" href="/apply/internship?role=research-intern">Apply for this role</a>
            </article>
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
