import Behaviour from './behaviour';

export const metadata = {
  title: "Team \u2014 ASTC",
  description: "The people running the Academic Support & Training Center at PTUT.",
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
              <a href="/team" aria-current="page">Team</a>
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
          <p className="eyebrow ">The people</p>
          <h1>Who runs the centre.</h1>
          <p className="lede">The Academic Support &amp; Training Center is small and hands-on. Three of the profiles below are confirmed; the rest are marked and waiting on real details.</p>
        </div>
      </section>

      <section className="section">
        <div className="wrap">
          <div className="grid grid--3">
            <article className="card card--lift member">
              <div className="member__av member__av--blue" aria-hidden="true">DZ</div>
              <h3>Dr. Zaigham Mushtaq</h3>
              <p className="member__role">Incharge, Academic Support &amp; Training Center</p>
              <p className="member__org">PTUT Lahore</p>
              <p className="member__bio">Leads the Academic Support &amp; Training Center at PTUT, where the summer courses, micro-certifications and nano-degree programs are run.</p>
            </article>
            <article className="card card--lift member">
              <div className="member__av member__av--red" aria-hidden="true">UH</div>
              <h3>Usman Habib</h3>
              <p className="member__role">Industrial Liaison Coordinator</p>
              <p className="member__org">PTUT Lahore</p>
              <p className="member__bio">Professional Engineering Technologist. Member of the National Curriculum Review Committee, Higher Education Commission, and the Pakistan National Technology Council. Authored the centre's academic programme framework.</p>
            </article>
            <article className="card card--lift member">
              <div className="member__av member__av--green" aria-hidden="true">PI</div>
              <h3>Programme Instructor</h3>
              <p className="member__role">Instructor — AI Automation, AI Agents &amp; Vibe Coding</p>
              <p className="member__org">Founder, axovion.io</p>
              <p className="member__bio">Teaches the four-week build-first AI programme currently running at the centre.</p>
            </article>
            <article className="card card--lift member" data-ph>
              <div className="member__av member__av--green" aria-hidden="true">FM</div>
              <h3>Faculty Member</h3>
              <p className="member__role">Lead Instructor — EV Technology</p>
              <p className="member__org">PTUT Lahore</p>
              <p className="member__bio">Placeholder profile. Replace with the real lead for the EV micro-certifications and nano-degree.</p>
            </article>
            <article className="card card--lift member" data-ph>
              <div className="member__av member__av--red" aria-hidden="true">FM</div>
              <h3>Faculty Member</h3>
              <p className="member__role">Lead Instructor — Cybersecurity</p>
              <p className="member__org">PTUT Lahore</p>
              <p className="member__bio">Placeholder profile. Replace with the real lead for Digital Defense &amp; Ethical Hacking.</p>
            </article>
            <article className="card card--lift member" data-ph>
              <div className="member__av member__av--blue" aria-hidden="true">C</div>
              <h3>Coordinator</h3>
              <p className="member__role">Admissions &amp; Student Support</p>
              <p className="member__org">ASTC, PTUT</p>
              <p className="member__bio">Placeholder profile. Replace with the real admissions contact.</p>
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
