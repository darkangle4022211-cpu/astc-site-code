import Behaviour from './behaviour';

export const metadata = {
  title: "Apply for an internship \u2014 ASTC",
  description: "Apply for an internship placement at ASTC, PTUT Lahore.",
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
      <section className="phead">
        <div className="wrap">
          <p className="eyebrow eyebrow--green">Internship application</p>
          <h1>Join an ASTC team.</h1>
          <p className="lede">Paid and unpaid placements with mentoring, real tools and published credit. All departments welcome.</p>
        </div>
      </section>

      <section className="section">
        <div className="wrap form-wrap">
          <form id="intern-form" noValidate>

            <div className="fs">
              <h2 className="fs__h">The role</h2>
              <div className="field">
                <label htmlFor="role">Which internship <span className="req">required</span></label>
                <select id="role" name="role" required aria-describedby="role-err"></select>
                <p className="err" id="role-err" hidden>Choose the role you're applying for.</p>
              </div>
              <div className="rolecard" id="rolecard" hidden aria-live="polite">
                <div className="rolecard__top">
                  <span className="pill" id="rc-type"></span>
                  <span className="rolecard__open" id="rc-open"></span>
                </div>
                <p className="rolecard__sum" id="rc-sum"></p>
                <dl className="rolecard__meta">
                  <div><dt>Stipend</dt><dd id="rc-stipend"></dd></div>
                  <div><dt>Duration</dt><dd id="rc-dur"></dd></div>
                  <div><dt>Mode</dt><dd id="rc-mode"></dd></div>
                  <div><dt>Apply by</dt><dd id="rc-dl"></dd></div>
                </dl>
                <div className="rolecard__skills" id="rc-skills"></div>
              </div>
            </div>

            <div className="fs">
              <h2 className="fs__h">You</h2>
              <div className="row">
                <div className="field">
                  <label htmlFor="i-name">Full name <span className="req">required</span></label>
                  <input id="i-name" name="name" required autoComplete="name" aria-describedby="i-name-err" />
                  <p className="err" id="i-name-err" hidden>Please enter your full name.</p>
                </div>
                <div className="field">
                  <label htmlFor="i-email">Email <span className="req">required</span></label>
                  <input id="i-email" name="email" type="email" required autoComplete="email" aria-describedby="i-email-err" />
                  <p className="err" id="i-email-err" hidden>Enter a valid email address.</p>
                </div>
              </div>
              <div className="row">
                <div className="field">
                  <label htmlFor="i-phone">Phone / WhatsApp <span className="req">required</span></label>
                  <input id="i-phone" name="phone" type="tel" required placeholder="+92 300 0000000" aria-describedby="i-phone-err" />
                  <p className="err" id="i-phone-err" hidden>Enter a number we can reach you on.</p>
                </div>
                <div className="field">
                  <label htmlFor="i-inst">Institution</label>
                  <input id="i-inst" name="institution" placeholder="PTUT Lahore" />
                </div>
              </div>
              <div className="row">
                <div className="field">
                  <label htmlFor="i-prog">Degree / department</label>
                  <input id="i-prog" name="programme" placeholder="e.g. BS Software Engineering Technology" />
                </div>
                <div className="field">
                  <label htmlFor="i-year">Year of study</label>
                  <select id="i-year" name="year">
                    <option value="">Select…</option>
                    <option>1st year</option><option>2nd year</option>
                    <option>3rd year</option><option>4th year</option>
                    <option>Graduated</option><option>Not a student</option>
                  </select>
                </div>
              </div>
            </div>

            <div className="fs">
              <h2 className="fs__h">What you can do</h2>
              <div className="field">
                <label>Skills you'd claim confidently</label>
                <div className="tags" id="skillbox" role="group" aria-label="Skills"></div>
                <p className="hint">Tap the ones that apply. Not a filter — it helps us place you on the right team.</p>
              </div>
              <div className="row">
                <div className="field">
                  <label htmlFor="i-portfolio">Portfolio / GitHub</label>
                  <input id="i-portfolio" name="portfolio" type="url" placeholder="https://github.com/…" />
                </div>
                <div className="field">
                  <label htmlFor="i-cv">CV link</label>
                  <input id="i-cv" name="cv" type="url" placeholder="Google Drive, Dropbox, LinkedIn…" />
                  <p className="hint">Paste a link \u2014 file upload comes with the storage bucket.</p>
                </div>
              </div>
              <div className="field">
                <label htmlFor="i-why">Why this role? <span className="req">required</span></label>
                <textarea id="i-why" name="why" rows="4" required maxLength={600}
                  placeholder="What draws you to this team, and what would you want to have built by the end?"
                  aria-describedby="i-why-err"></textarea>
                <p className="hint"><span id="why-count">0</span>/600</p>
                <p className="err" id="i-why-err" hidden>A couple of sentences is plenty — but we do need something.</p>
              </div>
            </div>

            <div className="fs">
              <h2 className="fs__h">Availability</h2>
              <div className="row">
                <div className="field">
                  <label htmlFor="i-start">Earliest start</label>
                  <input id="i-start" name="start" type="date" />
                </div>
                <div className="field">
                  <label htmlFor="i-hours">Hours per week <span className="req">required</span></label>
                  <select id="i-hours" name="hours" required aria-describedby="i-hours-err">
                    <option value="">Select…</option>
                    <option>10–15 (part time)</option>
                    <option>20–25 (half time)</option>
                    <option>35+ (full time)</option>
                  </select>
                  <p className="err" id="i-hours-err" hidden>Let us know roughly how much time you have.</p>
                </div>
              </div>
              <div className="field">
                <label className="check">
                  <input type="checkbox" id="i-terms" name="terms" required />
                  <span>I confirm the details above are accurate and I'm available for the stated duration.</span>
                </label>
                <p className="err" id="i-terms-err" hidden>Please confirm before submitting.</p>
              </div>
            </div>

            <div className="nav-row">
              <span className="nav-row__sp"></span>
              <button type="submit" className="btn btn--blue">Submit application</button>
            </div>
          </form>

          <div className="done" id="i-done" hidden>
            <div className="done__mark">✓</div>
            <h2>Application received.</h2>
            <p className="lede">Thanks — we've logged your application for <b id="i-done-role"></b>. You'll hear from us either way, to <b id="i-done-mail"></b>.</p>
            <p className="hint">Your application is saved to the centre\u2019s system and appears in the admin panel straight away.</p>
            <div className="btnrow">
              <a className="btn btn--ghost" href="internships.html">Other openings</a>
              <a className="btn btn--blue" href="admin.html">View in admin panel</a>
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
