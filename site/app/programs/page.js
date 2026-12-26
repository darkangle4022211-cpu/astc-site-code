import Behaviour from './behaviour';

export const metadata = {
  title: "Programs \u2014 ASTC",
  description: "Twelve programs for Summer 2026 across three credential tiers: short courses, micro-certifications and nano-degrees.",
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
              <a href="/programs" aria-current="page">Programs</a>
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
          <p className="eyebrow ">Summer 2026 · June – July</p>
          <h1>Twelve programs.<br />Three ways in.</h1>
          <p className="lede">Take a short course for breadth, a micro-certification to prove one skill cold, or a nano-degree to walk out job-ready. They stack — each credential builds a portfolio the next one adds to.</p>
        </div>
      </section>

      <section className="section">
        <div className="wrap">
          <div className="feebar">
            <div className="feebar__h">
              <span className="pill pill--blue">Short course fees</span>
              <p>Every short course is priced by who you are. Nano-degrees are PKR 20,000, micro-certifications PKR 15,000.</p>
            </div>
            <dl className="feebar__f"><div><dt>PTUT students</dt><dd>PKR 6,500</dd></div><div><dt>Group of 3 PTUT students</dt><dd>PKR 5,500 <i>per student</i></dd></div><div><dt>Outside students</dt><dd>PKR 7,500</dd></div><div><dt>Professionals</dt><dd>PKR 9,000</dd></div></dl>
          </div>

          <div className="filters" role="group" aria-label="Filter programs by topic">
            <button className="chip is-on" data-f="all">All twelve</button>
            <button className="chip" data-f="AI">AI</button><button className="chip" data-f="EV">EV</button><button className="chip" data-f="IP &amp; Legal">IP &amp; Legal</button><button className="chip" data-f="Marketing">Marketing</button><button className="chip" data-f="Security">Security</button><button className="chip" data-f="Software">Software</button>
          </div>
          <p className="filters__count" aria-live="polite"><span id="fcount">12</span> programs shown</p>

        <div className="cat">
          <h2 className="cat__h cat__h--blue">Short courses <span>Seven programs · 1–2 months</span></h2>
          <p className="cat__blurb">Broad skill exposure with hands-on practice.</p>
          <div className="grid grid--3">
            <article className="card card--lift edge edge--blue prog" data-topic="AI" data-tier="short">
              <div className="prog__top">
                <span className="prog__n">01</span>
                <span className="pill pill--blue">AI</span>
              </div>
              <h3>AI Foundations with Python: From Basics to Intelligence</h3>
              <p className="prog__desc">This course introduces the foundations of Python programming and core concepts in machine learning and artificial intelligence. Learners will gain practical skills in data preprocessing, algorithm implementation, and neural networks, culminating in applied projects that prepare them for careers in AI.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>1–2 months</dd></div>
                <div><dt>Fee</dt><dd>From PKR 5,500</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>Python Foundations for AI</span></li><li><span>Core AI &amp; ML Concepts</span></li><li><span>Applied AI with Python</span></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=ai-foundations-with-python-from-basics-to-intelligence">Enrol in this program</a>
            </article>
            <article className="card card--lift edge edge--blue prog" data-topic="AI" data-tier="short">
              <div className="prog__top">
                <span className="prog__n">02</span>
                <span className="pill pill--blue">AI</span>
              </div>
              <h3>Generative AI &amp; Creative Automation</h3>
              <p className="prog__desc">This course provides a structured introduction to generative AI, covering foundational models, tools, and ethical considerations. Learners will practice prompt engineering, fine-tuning, and industry applications, while developing projects that showcase generative AI’s transformative potential</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>1–2 months</dd></div>
                <div><dt>Fee</dt><dd>From PKR 5,500</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>Generative AI Foundations</span></li><li><span>Applied Generative AI</span></li><li><span>Advanced AI Techniques and Industry Readiness</span></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=generative-ai-creative-automation">Enrol in this program</a>
            </article>
            <article className="card card--lift edge edge--blue prog" data-topic="AI" data-tier="short">
              <div className="prog__top">
                <span className="prog__n">03</span>
                <span className="pill pill--blue">AI</span>
              </div>
              <h3>Agentic AI Systems &amp; Autonomous Intelligence</h3>
              <p className="prog__desc">This course introduces learners to the emerging paradigm of Agentic AI — autonomous systems capable of planning, reasoning, and executing tasks across diverse environments. It emphasizes practical labs, applied projects, and ethical considerations, preparing participants to design and deploy intelligent agents for real-world applications.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>1–2 months</dd></div>
                <div><dt>Fee</dt><dd>From PKR 5,500</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>Foundations of Agentic AI</span><em>Weeks 1–3</em></li><li><span>Applied Agentic Systems</span><em>Weeks 4–6</em></li><li><span>Advanced Topics &amp; Capstone</span><em>Weeks 7–10</em></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=agentic-ai-systems-autonomous-intelligence">Enrol in this program</a>
            </article>
            <article className="card card--lift edge edge--blue prog" data-topic="AI" data-tier="short">
              <div className="prog__top">
                <span className="prog__n">04</span>
                <span className="pill pill--blue">AI</span>
              </div>
              <h3>AI-Powered Computer Vision &amp; Smart Image Analytics</h3>
              <p className="prog__desc">This course introduces students to the fundamentals and practical applications of Computer Vision using Python. The course covers digital image processing, image enhancement, feature extraction, object detection, image classification, and introductory deep learning concepts using OpenCV and deep learning frameworks. Learners will gain hands-on experience through practical implementations and mini projects.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>1–2 months</dd></div>
                <div><dt>Fee</dt><dd>From PKR 5,500</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>Computer Vision Fundamentals</span></li><li><span>Deep Learning &amp; Computer Vision Projects</span></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=ai-powered-computer-vision-smart-image-analytics">Enrol in this program</a>
            </article>
            <article className="card card--lift edge edge--blue prog" data-topic="Software" data-tier="short">
              <div className="prog__top">
                <span className="prog__n">05</span>
                <span className="pill pill--blue">Software</span>
              </div>
              <h3>Intelligent Java Programming &amp; Application Engineering</h3>
              <p className="prog__desc">This course provides an advanced and practical understanding of Java programming and software development concepts. It covers Core Java, Object-Oriented Programming, exception handling, collections, file processing, database connectivity, GUI development, and introductory multithreading concepts. The course emphasizes hands-on development through projects and real-world applications.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>1–2 months</dd></div>
                <div><dt>Fee</dt><dd>From PKR 5,500</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>Java Fundamentals &amp; AI-Ready Development</span></li><li><span>AI Integration, Multithreading &amp; Capstone</span></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=intelligent-java-programming-application-engineering">Enrol in this program</a>
            </article>
            <article className="card card--lift edge edge--blue prog" data-topic="Marketing" data-tier="short">
              <div className="prog__top">
                <span className="prog__n">06</span>
                <span className="pill pill--blue">Marketing</span>
              </div>
              <h3>AI Integrated Digital &amp; Social Media Marketing</h3>
              <p className="prog__desc">This course blends the power of digital marketing with AI-driven social media strategies. Learners will gain practical skills in SEO, SEM, content creation, advertising, analytics, and AI-powered tools for campaign optimization. The program emphasizes hands-on projects, live campaigns, and portfolio building, preparing participants for freelancing, entrepreneurship, and professional roles in Pakistan’s growing digital economy.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>1–2 months</dd></div>
                <div><dt>Fee</dt><dd>From PKR 5,500</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>Digital Marketing Foundations &amp; SEO</span><em>Weeks 1–4</em></li><li><span>SEM &amp; AI-Enhanced Social Media Marketing</span><em>Weeks 5–8</em></li><li><span>Content, Analytics &amp; Capstone</span><em>Weeks 9–11</em></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=ai-integrated-digital-social-media-marketing">Enrol in this program</a>
            </article>
            <article className="card card--lift edge edge--blue prog" data-topic="IP &amp; Legal" data-tier="short">
              <div className="prog__top">
                <span className="prog__n">07</span>
                <span className="pill pill--blue">IP &amp; Legal</span>
              </div>
              <h3>Patent Fundamentals &amp; Intellectual Property Management</h3>
              <p className="prog__desc">This course introduces the foundations of patents and intellectual property (IP), equipping learners with the knowledge to understand, draft, and manage patents. It covers patent basics, filing procedures, commercialization strategies, and compliance with national and international frameworks. The program emphasizes practical exposure through case studies, drafting exercises, and industry insights, preparing participants to engage with innovation and IP protection professionally.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>1–2 months</dd></div>
                <div><dt>Fee</dt><dd>From PKR 5,500</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>Patent Basics &amp; IP Fundamentals</span><em>Weeks 1–3</em></li><li><span>Patent Drafting &amp; Filing Procedures</span><em>Weeks 4–7</em></li><li><span>Patent Management, Commercialization &amp; Ethics</span><em>Weeks 8–10</em></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=patent-fundamentals-intellectual-property-management">Enrol in this program</a>
            </article>
          </div>
        </div>
        <div className="cat">
          <h2 className="cat__h cat__h--green">Micro-certifications <span>Two programs · 2–4 weeks · PKR 15,000</span></h2>
          <p className="cat__blurb">One tightly defined competency, certified and stackable.</p>
          <div className="grid grid--3">
            <article className="card card--lift edge edge--green prog" data-topic="EV" data-tier="micro">
              <div className="prog__top">
                <span className="prog__n">01</span>
                <span className="pill pill--green">EV</span>
              </div>
              <h3>EV Powertrain Fundamentals</h3>
              <p className="prog__desc">This micro-certificate provides focused training on the design, operation, and diagnostics of electric vehicle (EV) powertrain systems. Learners will study electric motors, controllers, and transmission systems, gaining practical skills in performance analysis and troubleshooting.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>2–4 weeks</dd></div>
                <div><dt>Fee</dt><dd>PKR 15,000</dd></div>
              </dl>
        
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=ev-powertrain-fundamentals">Enrol in this program</a>
            </article>
            <article className="card card--lift edge edge--green prog" data-topic="EV" data-tier="micro">
              <div className="prog__top">
                <span className="prog__n">02</span>
                <span className="pill pill--green">EV</span>
              </div>
              <h3>EV Safety &amp; Regulations</h3>
              <p className="prog__desc">This micro-certificate equips learners with essential knowledge of EV safety protocols, high-voltage handling, and regulatory compliance. Participants will gain practical skills in protective measures, standards adherence, and risk management for EV systems, ensuring safe operation and maintenance in line with Pakistan’s NEV policy and international standards.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>2–4 weeks</dd></div>
                <div><dt>Fee</dt><dd>PKR 15,000</dd></div>
              </dl>
        
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=ev-safety-regulations">Enrol in this program</a>
            </article>
          </div>
        </div>
        <div className="cat">
          <h2 className="cat__h cat__h--red">Nano-degrees <span>Three programs · 4 months · PKR 20,000</span></h2>
          <p className="cat__blurb">Deep, structured specialisation with labs and a capstone.</p>
          <div className="grid grid--3">
            <article className="card card--lift edge edge--red prog" data-topic="AI" data-tier="nano">
              <div className="prog__top">
                <span className="prog__n">01</span>
                <span className="pill pill--red">AI</span>
              </div>
              <h3>Applied AI &amp; Digital Marketing</h3>
              <p className="prog__desc">This nano-degree blends software engineering fundamentals with modern digital marketing and AI applications. It equips learners to design, implement, and optimize intelligent marketing systems, combining coding, analytics, and platform mastery. The program emphasizes practical projects, freelancing readiness, and industry-aligned skills for Pakistan’s growing digital economy.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>4 months</dd></div>
                <div><dt>Fee</dt><dd>PKR 20,000</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>Foundations</span><em>Month 1</em></li><li><span>Applied AI &amp; Marketing</span><em>Month 2</em></li><li><span>Automation &amp; Integration</span><em>Month 3</em></li><li><span>Advanced Topics &amp; Capstone</span><em>Month 4</em></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=applied-ai-digital-marketing">Enrol in this program</a>
            </article>
            <article className="card card--lift edge edge--red prog" data-topic="Security" data-tier="nano">
              <div className="prog__top">
                <span className="prog__n">02</span>
                <span className="pill pill--red">Security</span>
              </div>
              <h3>Digital Defense &amp; Ethical Hacking</h3>
              <p className="prog__desc">This course introduces the principles and practices of cybersecurity. Learners will study threats, vulnerabilities, and defense mechanisms, while gaining hands-on experience with tools and techniques for securing systems, networks, and applications. The program emphasizes practical labs, ethical practices, and applied projects to prepare participants for real-world cybersecurity challenges.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>4 months</dd></div>
                <div><dt>Fee</dt><dd>PKR 20,000</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>Foundations</span><em>Month 1</em></li><li><span>Network &amp; System Security</span><em>Month 2</em></li><li><span>Advanced Topics &amp; Integration</span><em>Month 3</em></li><li><span>Capstone &amp; Career Readiness</span><em>Month 4</em></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=digital-defense-ethical-hacking">Enrol in this program</a>
            </article>
            <article className="card card--lift edge edge--red prog" data-topic="EV" data-tier="nano">
              <div className="prog__top">
                <span className="prog__n">03</span>
                <span className="pill pill--red">EV</span>
              </div>
              <h3>EV Motorcycle Technology &amp; Diagnostics</h3>
              <p className="prog__desc">This nano-degree equips learners with advanced technical expertise in electric motorcycle systems, covering EV fundamentals, construction, electrical systems, charging infrastructure, diagnostics, and safety. The program blends theory with intensive hands-on labs, preparing participants for careers in Pakistan’s rapidly growing EV industry.</p>
              <dl className="prog__meta">
                <div><dt>Duration</dt><dd>4 months</dd></div>
                <div><dt>Fee</dt><dd>PKR 20,000</dd></div>
              </dl>
              <ol className="prog__mods"><li><span>EV Fundamentals &amp; Motorcycle Architecture</span><em>Weeks 1–4</em></li><li><span>EV Systems &amp; Charging Infrastructure</span><em>Weeks 5–9</em></li><li><span>Diagnostics, Maintenance &amp; Safety</span><em>Weeks 10–13</em></li></ol>
              <a className="btn btn--ghost btn--sm prog__cta" href="/apply?program=ev-motorcycle-technology-diagnostics">Enrol in this program</a>
            </article>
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
