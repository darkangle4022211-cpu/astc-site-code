import Behaviour from './behaviour';

export const metadata = {
  title: "Enrol \u2014 ASTC",
  description: "Enrol in a Summer 2026 program at the Academic Support & Training Center.",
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
          <p className="eyebrow">Enrolment · Summer 2026</p>
          <h1>Enrol in a program.</h1>
          <p className="lede">
            Four steps, about three minutes. Your answers save as you go, so you can close this
            and come back. Nothing is charged here — we confirm your place by email first.
          </p>
        </div>
      </section>

      <section className="section">
        <div className="wrap form-wrap">

          <ol className="steps" aria-label="Progress">
            <li className="is-on" data-s="1"><span>1</span>Program</li>
            <li data-s="2"><span>2</span>About you</li>
            <li data-s="3"><span>3</span>Background</li>
            <li data-s="4"><span>4</span>Review</li>
          </ol>

          <form id="enrol" noValidate>

            {/* ─────────────── STEP 1 ─────────────── */}
            <fieldset className="step is-on" data-s="1">
              <legend className="step__h">Which program?</legend>
              <p className="step__sub">Pick one. You can stack another credential later.</p>

              <div className="field">
                <label htmlFor="tier">Credential tier</label>
                <div className="seg" role="radiogroup" aria-label="Credential tier">
                  <button type="button" className="seg__b is-on" data-tier="all">All</button>
                  <button type="button" className="seg__b" data-tier="short">Short course</button>
                  <button type="button" className="seg__b" data-tier="micro">Micro-cert</button>
                  <button type="button" className="seg__b" data-tier="nano">Nano-degree</button>
                </div>
              </div>

              <div className="field">
                <label htmlFor="program">Program <span className="req">required</span></label>
                <select id="program" name="program" required aria-describedby="program-err"></select>
                <p className="err" id="program-err" hidden>Choose the program you want to enrol in.</p>
                <p className="hint" id="program-hint"></p>
              </div>

              <div className="field">
                <label htmlFor="applicant">You are <span className="req">required</span></label>
                <select id="applicant" name="applicant" required>
                  <option value="ptut">A PTUT student</option>
                  <option value="outside">A student at another institution</option>
                  <option value="pro">An industry professional</option>
                  <option value="faculty">PTUT faculty</option>
                </select>
              </div>

              <div className="field" id="group-field">
                <label className="check">
                  <input type="checkbox" id="group" name="group" />
                  <span>Enrolling as a group of three PTUT students <em>— PKR 5,500 each instead of 6,500</em></span>
                </label>
              </div>

              <div className="quote" id="quote" aria-live="polite">
                <div className="quote__row"><span>Program fee</span><b id="q-fee">—</b></div>
                <div className="quote__row quote__row--sub" id="q-note-row" hidden><span id="q-note"></span></div>
              </div>
            </fieldset>

            {/* ─────────────── STEP 2 ─────────────── */}
            <fieldset className="step" data-s="2">
              <legend className="step__h">About you</legend>
              <p className="step__sub">We use this to confirm your place and send the schedule.</p>

              <div className="row">
                <div className="field">
                  <label htmlFor="fname">Full name <span className="req">required</span></label>
                  <input id="fname" name="fname" required autoComplete="name" aria-describedby="fname-err" />
                  <p className="err" id="fname-err" hidden>Please enter your full name.</p>
                </div>
                <div className="field">
                  <label htmlFor="cnic">CNIC / student ID</label>
                  <input id="cnic" name="cnic" inputMode="numeric" placeholder="35202-0000000-0" />
                  <p className="hint">Optional now, required at registration.</p>
                </div>
              </div>

              <div className="row">
                <div className="field">
                  <label htmlFor="email">Email <span className="req">required</span></label>
                  <input id="email" name="email" type="email" required autoComplete="email" aria-describedby="email-err" />
                  <p className="err" id="email-err" hidden>Enter a valid email address.</p>
                </div>
                <div className="field">
                  <label htmlFor="phone">Phone / WhatsApp <span className="req">required</span></label>
                  <input id="phone" name="phone" type="tel" required autoComplete="tel" placeholder="+92 300 0000000" aria-describedby="phone-err" />
                  <p className="err" id="phone-err" hidden>Enter a phone number we can reach you on.</p>
                </div>
              </div>

              <div className="row">
                <div className="field">
                  <label htmlFor="dept">Department / field</label>
                  <input id="dept" name="dept" placeholder="e.g. Software Engineering Technology" />
                </div>
                <div className="field">
                  <label htmlFor="semester">Year / semester</label>
                  <input id="semester" name="semester" placeholder="e.g. 5th semester" />
                </div>
              </div>
            </fieldset>

            {/* ─────────────── STEP 3 ─────────────── */}
            <fieldset className="step" data-s="3">
              <legend className="step__h">Background</legend>
              <p className="step__sub">Be honest — cohorts are grouped by starting level, not filtered by it.</p>

              <div className="field">
                <label>Experience with this subject <span className="req">required</span></label>
                <div className="opts" role="radiogroup" aria-label="Experience level">
                  <label className="opt"><input type="radio" name="level" value="none" required /><span><b>Complete beginner</b>Never touched it.</span></label>
                  <label className="opt"><input type="radio" name="level" value="some" /><span><b>Some exposure</b>Tutorials, a course, or light use.</span></label>
                  <label className="opt"><input type="radio" name="level" value="working" /><span><b>Working knowledge</b>I use it, want to go deeper.</span></label>
                  <label className="opt"><input type="radio" name="level" value="pro" /><span><b>Professional</b>I do this for a living.</span></label>
                </div>
                <p className="err" id="level-err" hidden>Pick the option closest to where you are.</p>
              </div>

              <div className="field">
                <label htmlFor="laptop">Will you bring a laptop? <span className="req">required</span></label>
                <select id="laptop" name="laptop" required>
                  <option value="">Select…</option>
                  <option value="yes">Yes, my own</option>
                  <option value="lab">No — I need a lab machine</option>
                </select>
                <p className="hint">Sessions are build-first. Every seat needs a machine.</p>
              </div>

              <div className="field">
                <label htmlFor="goal">What do you want to walk out with?</label>
                <textarea id="goal" name="goal" rows="3" maxLength={400} placeholder="A deployed project, a job change, a specific skill…"></textarea>
                <p className="hint"><span id="goal-count">0</span>/400</p>
              </div>

              <div className="field">
                <label htmlFor="hear">How did you hear about ASTC?</label>
                <select id="hear" name="hear">
                  <option value="">Select…</option>
                  <option>Department or faculty member</option>
                  <option>A friend or classmate</option>
                  <option>Social media</option>
                  <option>PTUT website</option>
                  <option>Other</option>
                </select>
              </div>
            </fieldset>

            {/* ─────────────── STEP 4 ─────────────── */}
            <fieldset className="step" data-s="4">
              <legend className="step__h">Review and submit</legend>
              <p className="step__sub">Check it over. You'll get a confirmation email within two working days.</p>
              <dl className="review" id="review"></dl>
              <div className="field">
                <label className="check">
                  <input type="checkbox" id="terms" name="terms" required />
                  <span>I confirm the details above are correct and I can attend the June–July 2026 intake.</span>
                </label>
                <p className="err" id="terms-err" hidden>Please confirm before submitting.</p>
              </div>
            </fieldset>

            <div className="nav-row">
              <button type="button" className="btn btn--ghost" id="back" hidden>Back</button>
              <span className="nav-row__sp"></span>
              <span className="saved" id="saved" hidden>Draft saved</span>
              <button type="button" className="btn btn--blue" id="next">Continue</button>
              <button type="submit" className="btn btn--primary" id="submit" hidden>Submit enrolment</button>
            </div>
          </form>

          <div className="done" id="done" hidden>
            <div className="done__mark">✓</div>
            <h2>Enrolment received.</h2>
            <p className="lede">We've logged your application for <b id="done-prog"></b>. Confirmation goes to <b id="done-mail"></b> within two working days.</p>
            <p className="hint">Your application is saved to the centre\u2019s system and appears in the admin panel straight away.</p>
            <div className="btnrow">
              <a className="btn btn--ghost" href="programs.html">Back to programs</a>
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
