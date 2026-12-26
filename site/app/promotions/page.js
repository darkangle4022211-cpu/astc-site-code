import Behaviour from './behaviour';

export const metadata = {
  title: "Promotions \u2014 ASTC",
  description: "Current offers, group discounts and scholarship places at ASTC.",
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
              <a href="/promotions" aria-current="page">Promotions</a>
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
          <p className="eyebrow eyebrow--red">Promotions</p>
          <h1>Ways to pay less.</h1>
          <p className="lede">Group rates, stacking discounts and reserved places. The group-of-three rate is official; the rest are illustrative until confirmed.</p>
        </div>
      </section>

      <section className="section">
        <div className="wrap">
          <div className="grid grid--2">
            <article className="card promo edge edge--blue">
              <span className="pill pill--blue">Group discount</span>
              <h3>Bring two friends</h3>
              <p className="promo__head">PKR 5,500 each instead of 6,500</p>
              <p className="promo__body">Enrol as a group of three PTUT students on any short course and every one of you pays the group rate. Applies automatically at enrolment.</p>
              <span className="promo__ends">Applies to the Summer 2026 intake</span>
            </article>
            <article className="card promo edge edge--red" data-ph>
              <span className="pill pill--red">Limited time</span>
              <h3>Early enrolment</h3>
              <p className="promo__head">10% off any nano-degree</p>
              <p className="promo__body">Confirm your place before the early deadline and take ten percent off the four-month nano-degree fee.</p>
              <span className="promo__ends">Ends 15 May 2026</span>
            </article>
            <article className="card promo edge edge--green" data-ph>
              <span className="pill pill--green">Bundle</span>
              <h3>Stack two credentials</h3>
              <p className="promo__head">Second micro-certification half price</p>
              <p className="promo__body">Complete any micro-certification and take a second one at half the fee within the same academic year.</p>
              <span className="promo__ends">Rolling</span>
            </article>
            <article className="card promo edge edge--blue" data-ph>
              <span className="pill pill--blue">Scholarship</span>
              <h3>Faculty places</h3>
              <p className="promo__head">Reserved seats for PTUT faculty</p>
              <p className="promo__body">A number of seats on every short course are reserved for PTUT faculty updating their teaching. Apply through your department.</p>
              <span className="promo__ends">Every intake</span>
            </article>
          </div>
          <div className="promo__cta">
            <h2>Not sure which applies to you?</h2>
            <p className="lede">Start the enrolment form and the group rate is applied automatically when you add two classmates.</p>
            <a className="btn btn--primary" href="/apply">Start enrolment</a>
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
