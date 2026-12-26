import Behaviour from './behaviour';

export const metadata = {
  title: "About \u2014 ASTC",
  description: "What the Academic Support & Training Center is, and the university behind it.",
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
              <a href="/about" aria-current="page">About</a>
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
          <p className="eyebrow ">About</p>
          <h1>An academic support centre<br />that behaves like a studio.</h1>
          <p className="lede">ASTC was established at Punjab Tianjin University of Technology to organise seminars, workshops, webinars and short courses for faculty and students. It now runs a full credential ladder in AI, software, EV technology, security and digital marketing.</p>
        </div>
      </section>

      <section className="section">
        <div className="wrap">
          <p className="eyebrow eyebrow--red">About the centre</p>
          <h1>Academic support that behaves like a studio.</h1>
          <p className="lede">
            Founded inside Pakistan's first public-sector technology university to bridge the gap
            between degree coursework and industry engineering practice.
          </p>
        </div>
      </section>

      {/* ══════════════════ STATS ══════════════════ */}
      <section className="section section--flush">
        <div className="wrap">
          <div className="astats">
            <div><b>12</b><span>Programs</span></div>
            <div><b>3</b><span>Credential tiers</span></div>
            <div><b>3</b><span>Chinese university partners</span></div>
            <div><b>100%</b><span>Hands-on / laptop sessions</span></div>
          </div>
        </div>
      </section>

      {/* ══════════════════ SECTIONS ══════════════════ */}
      <section className="section">
        <div className="wrap text">
          <h2>The PTUT connection.</h2>
          <p>
            Punjab Tianjin University of Technology was established by the Government of Punjab in
            partnership with three leading Chinese universities: Tianjin University of Technology and
            Education (TUTE), Tianjin Polytechnic University (TJPU), and Tianjin Chengjian University (TCU).
          </p>
          <p>
            ASTC operates inside PTUT as its specialised training and incubation arm. Programs are open to
            PTUT students across all engineering and technology departments, as well as students from other
            institutions and working professionals.
          </p>
        </div>
      </section>

      <section className="section">
        <div className="wrap">
          <p className="eyebrow eyebrow--red">Objectives</p>
          <h2>What the centre is for.</h2>
          <div className="grid grid--4" style={{ marginTop: 'var(--sp-7)' }}>
            <div className="card edge edge--blue"><h3>Train</h3><p>Machine learning, AI, generative AI, computer vision, Java, digital and social media marketing.</p></div>
            <div className="card edge edge--red"><h3>Connect</h3><p>Link academic learning to industry practice, and support research activity at PTUT.</p></div>
            <div className="card edge edge--green"><h3>Employ</h3><p>Improve graduate employment outcomes and strengthen PTUT's academic profile nationally.</p></div>
            <div className="card edge edge--blue"><h3>Extend</h3><p>Create the basis for future specialised degrees and collaboration with technology companies.</p></div>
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
