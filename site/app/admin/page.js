import Behaviour from './behaviour';

export const metadata = {
  title: "Admin \u2014 ASTC",
  description: "Create and publish courses and internship offers.",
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
          </nav>
          <a className="btn btn--primary btn--sm" href="/apply">Enrol</a>
        </div>
      </header>
      <main>
      <div id="gate" className="gate">
        <div className="gate__box">
          <img src="/brand/astc-mark-256.png" alt="" width="52" height="52" />
          <h1>Admin panel</h1>
          <p>Create and publish courses and internship offers.</p>
          <form id="gate-form">
            <label htmlFor="pass">Passcode</label>
            <input id="pass" type="password" autoComplete="current-password" placeholder="••••••" />
            <p className="err" id="gate-err" hidden>Incorrect passcode.</p>
            <button className="btn btn--blue" type="submit" style={{ width: '100%' }}>Unlock</button>
          </form>
          <p className="gate__note">Sessions last 8 hours. The passcode is held server-side as an environment variable and is never sent to the browser.</p>
        </div>
      </div>

      <div id="panel" hidden>
        <section className="phead phead--tight">
          <div className="wrap">
            <div className="admin__top">
              <div>
                <p className="eyebrow">Admin</p>
                <h1>Control panel</h1>
              </div>
              <div className="admin__actions">
                <button className="btn btn--ghost btn--sm" id="seed">Load starter data</button>
                <button className="btn btn--ghost btn--sm" id="export">Export JSON</button>
                <button className="btn btn--ghost btn--sm" id="logout">Sign out</button>
              </div>
            </div>
            <div className="setup" id="setup" hidden></div>
            <div className="stats" id="stats"></div>
          </div>
        </section>

        <section className="section">
          <div className="wrap">
            <div className="tabs" role="tablist">
              <button className="tab is-on" role="tab" aria-selected="true" data-t="courses">Courses</button>
              <button className="tab" role="tab" aria-selected="false" data-t="internships">Internships</button>
              <button className="tab" role="tab" aria-selected="false" data-t="submissions">Submissions</button>
            </div>

            {/* ───────────── COURSES ───────────── */}
            <div className="pane is-on" data-p="courses">
              <div className="pane__bar">
                <h2>Courses</h2>
                <button className="btn btn--primary btn--sm" id="new-course">+ New course</button>
              </div>
              <div id="course-list" className="rows"></div>
            </div>

            {/* ───────────── INTERNSHIPS ───────────── */}
            <div className="pane" data-p="internships">
              <div className="pane__bar">
                <h2>Internship offers</h2>
                <button className="btn btn--primary btn--sm" id="new-intern">+ New offer</button>
              </div>
              <div id="intern-list" className="rows"></div>
            </div>

            {/* ───────────── SUBMISSIONS ───────────── */}
            <div className="pane" data-p="submissions">
              <div className="pane__bar">
                <h2>Submissions</h2>
              </div>
              <div id="sub-list" className="rows"></div>
            </div>
          </div>
        </section>
      </div>

      {/* ───────────── EDITOR DRAWER ───────────── */}
      <div className="drawer" id="drawer" hidden>
        <div className="drawer__scrim" data-close></div>
        <div className="drawer__panel" role="dialog" aria-modal="true" aria-labelledby="drawer-title">
          <div className="drawer__head">
            <h2 id="drawer-title">Edit</h2>
            <button className="drawer__x" data-close aria-label="Close">✕</button>
          </div>
          <div className="drawer__body" id="drawer-body"></div>
          <div className="drawer__foot">
            <button className="btn btn--ghost" data-close>Cancel</button>
            <span style={{ flex: 1 }}></span>
            <button className="btn btn--blue" id="save-item">Save</button>
          </div>
        </div>
      </div>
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
