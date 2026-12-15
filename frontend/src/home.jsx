import { useEffect, useRef, useState } from 'react';
import { faBookOpen, faBurst, faCode, faFlagCheckered, faMapLocationDot, faPlay, faRightToBracket, faTerminal } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { Link } from 'react-router-dom';
import { PageMeta } from './components';
import { useApi } from './use-api';
import { useSession } from './session';
import { bootstrap } from './bootstrap';
import './home.css';

const exampleHeading = 'Hello World!';
const exampleText = 'Web pertamaku.';
const codeExample = [
  '<!doctype html>',
  '<html lang="id">',
  '  <body>',
  `    <h1>${exampleHeading}</h1>`,
  `    <p>${exampleText}</p>`,
  '  </body>',
  '</html>',
];

const learningSteps = [
  { icon: faRightToBracket, title: 'Masuk ke akunmu', text: 'Akses materi dan simpan aktivitas belajarmu.' },
  { icon: faBookOpen, title: 'Pilih yang ingin dipelajari', text: 'Temukan kelas sesuai topik dan tingkat kemampuanmu.' },
  { icon: faCode, title: 'Belajar sambil mencoba', text: 'Baca lesson, coba contoh kode, lalu kerjakan latihan.' },
];

export function Home() {
  const token = useSession((state) => state.token);
  const user = useSession((state) => state.user);
  const homeRef = useRef(null);
  const { value: settingsResponse } = useApi(bootstrap?.site_settings ? null : '/site-settings');
  const settings = bootstrap?.site_settings || settingsResponse?.data;
  const siteName = settings?.site_name || 'Kekoding';
  const description = settings?.description || 'Pelajari dasar pemrograman lewat materi, contoh kode, dan latihan.';
  const tagline = settings?.tagline || 'Belajar. Ngoding. Berkembang.';
  const title = 'Belajar pemrograman dari dasar | ' + siteName;
  const learningPath = token ? user?.role === 'admin' ? '/studio' : '/' : '/register';

  useEffect(() => {
    const preference = window.matchMedia('(prefers-reduced-motion: reduce)');
    const animations = new Set();
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(({ target, isIntersecting }) => {
        if (!isIntersecting) return;
        observer.unobserve(target);
        if (preference.matches) return;
        const animation = target.animate([
          { opacity: .35, translate: '0 20px', scale: '.98' },
          { opacity: 1, translate: '0 0', scale: '1' },
        ], { duration: 480, easing: 'cubic-bezier(.2,.8,.3,1.15)' });
        animations.add(animation);
        animation.onfinish = () => animations.delete(animation);
      });
    }, { threshold: .12 });
    homeRef.current.querySelectorAll('.home-panel, .home-method li, .home-callout')
      .forEach((element) => observer.observe(element));

    const stopAnimations = () => {
      animations.forEach((animation) => animation.cancel());
      animations.clear();
    };
    preference.addEventListener('change', stopAnimations);
    return () => {
      observer.disconnect();
      preference.removeEventListener('change', stopAnimations);
      stopAnimations();
    };
  }, []);

  return <div className="home" ref={homeRef}>
    <PageMeta title={title} seo={{
      description,
      canonical_url: settings?.canonical_url,
      robots: settings?.indexing_enabled === false ? 'noindex,nofollow' : undefined,
      open_graph: {
        type: 'website',
        title,
        description,
        url: settings?.canonical_url,
        image: settings?.default_og_image_url,
      },
    }} />

    <section className="home-hero" aria-labelledby="home-title" onPointerMove={moveHero} onPointerLeave={(event) => {
      event.currentTarget.style.removeProperty('--home-tilt-x');
      event.currentTarget.style.removeProperty('--home-tilt-y');
    }}>
      <div className="home-hero-copy">
        <h1 id="home-title">Bikin web <span>pertamamu.</span></h1>
        <p className="home-speech">Mulai dari dasar. Pahami konsepnya, praktikkan lewat kode, lalu asah logikamu dengan tantangan.</p>
        <div className="home-hero-action">
          <div className="home-hero-buttons">
            <Link className="home-button home-button-primary" to={learningPath}>Mulai belajar</Link>
          </div>
        </div>
      </div>
      <CodeExample />
    </section>

    <section className="home-panel home-course-feature" id="kursus" aria-labelledby="home-courses">
      <div className="home-feature-copy">
        <h2 id="home-courses">Belajar bertahap.<br /><span>Langsung praktik.</span></h2>
        <p>Materi dibagi menjadi bagian kecil, lengkap dengan contoh kode. Pelajari satu konsep, pahami cara kerjanya, lalu coba dengan caramu sendiri.</p>
      </div>
      <ol className="home-course-visual" aria-label="Dari memahami materi hingga mencoba sendiri">
        <li>
          <div className="home-course-card">
            <span className="home-course-icon"><FontAwesomeIcon icon={faBookOpen} aria-hidden="true" /></span>
            <div><h3>Pahami konsepnya</h3><p>Mulai dari materi yang terarah.</p></div>
          </div>
        </li>
        <li>
          <div className="home-course-card">
            <span className="home-course-icon"><FontAwesomeIcon icon={faCode} aria-hidden="true" /></span>
            <div><h3>Pelajari contoh kode</h3><p>Lihat bagaimana konsepnya bekerja.</p></div>
          </div>
        </li>
        <li>
          <div className="home-course-card">
            <span className="home-course-icon"><FontAwesomeIcon icon={faPlay} aria-hidden="true" /></span>
            <div><h3>Coba sendiri</h3><p>Ubah kodenya. Amati hasilnya.</p></div>
          </div>
        </li>
      </ol>
    </section>

    <div className="home-explore">
      <section className="home-panel home-panel-roadmap" id="roadmap" aria-labelledby="home-roadmap">
        <FontAwesomeIcon icon={faMapLocationDot} className="home-feature-icon" aria-hidden="true" />
        <h2 id="home-roadmap">Bingung mulai<br />dari mana?</h2>
        <p>Materi disusun berurutan dari konsep dasar. Selesaikan aktivitas di setiap lesson, lalu lanjut ke langkah berikutnya.</p>
        <ol className="home-roadmap-visual" aria-label="Alur belajar bertahap">
          <li><span className="home-roadmap-pin"><FontAwesomeIcon icon={faMapLocationDot} aria-hidden="true" /></span><span>Tujuanmu</span></li>
          <li><span className="home-roadmap-pin"><FontAwesomeIcon icon={faBookOpen} aria-hidden="true" /></span><span>Jalur belajar</span></li>
          <li><span className="home-roadmap-pin"><FontAwesomeIcon icon={faFlagCheckered} aria-hidden="true" /></span><span>Skill baru</span></li>
        </ol>
      </section>
      <section className="home-panel home-panel-challenge" id="challenge" aria-labelledby="home-challenge">
        <FontAwesomeIcon icon={faCode} className="home-feature-icon" aria-hidden="true" />
        <h2 id="home-challenge">Asah logikamu<br />lewat tantangan.</h2>
        <p>Tulis HTML langsung di browser. Lihat hasilnya, periksa tugasmu, lalu perbaiki kode berdasarkan umpan balik.</p>
        <figure className="home-challenge-visual">
          <figcaption><FontAwesomeIcon icon={faCode} aria-hidden="true" />Contoh solusi</figcaption>
          <pre><code><span className="home-code-tag">HTML</span> {'<h1>'}<span className="home-challenge-return">Hello World!</span>{'</h1>'}</code></pre>
          <div className="home-challenge-output">
            <span>Hasil</span><strong>Hello World!</strong>
          </div>
        </figure>
      </section>
    </div>

    <section className="home-method home-callout" aria-labelledby="home-method">
      <header className="home-method-header">
        <h2 id="home-method">Langkah pertamamu di {siteName}</h2>
        <Link className="home-button home-button-primary" to={learningPath}>{token ? 'Lanjut belajar' : 'Mulai belajar'}</Link>
      </header>
      <ol>{learningSteps.map(({ icon, title, text }) => (
        <li key={title}>
          <span className="home-step-icon"><FontAwesomeIcon icon={icon} aria-hidden="true" /></span>
          <div><h3>{title}</h3><p>{text}</p></div>
        </li>
      ))}</ol>
    </section>

    <footer className="home-footer" role="contentinfo" aria-label="Footer Kekoding">
      <div className="home-footer-grid">
        <div className="home-footer-about">
          <a className="home-footer-logo" href="#main">
            <span className="home-footer-mark"><FontAwesomeIcon icon={faTerminal} aria-hidden="true" /></span>
            {siteName}
          </a>
          <p className="home-footer-tagline">{tagline}</p>
          <p>Belajar pemrograman lewat materi terarah, contoh kode, dan tantangan.</p>
        </div>
        <nav aria-labelledby="footer-explore">
          <h2 id="footer-explore">Jelajahi</h2>
          <ul>
            <li><a href="#main">Beranda</a></li>
            <li><Link to="/courses">Kelas</Link></li>
            <li><a href="#roadmap">Jalur belajar</a></li>
            <li><a href="#challenge">Latihan langsung</a></li>
          </ul>
        </nav>
        <nav aria-labelledby="footer-account">
          <h2 id="footer-account">Akun</h2>
          <ul>
            <li><Link to={token ? learningPath : '/login'}>{token ? user?.role === 'admin' ? 'Buka Studio' : 'Lanjut belajar' : 'Masuk akun'}</Link></li>
            {!token && <li><Link to="/register">Daftar akun</Link></li>}
            <li><a href="#home-method">Cara mulai belajar</a></li><li><Link to="/privacy">Privasi</Link></li><li><Link to="/terms">Ketentuan penggunaan</Link></li>
          </ul>
        </nav>
      </div>
      <div className="home-footer-bottom">
        <p>© {new Date().getFullYear()} {siteName}.</p>
        <a href="#main">Kembali ke atas</a>
      </div>
    </footer>
  </div>;
}

function CodeExample() {
  const [showOutput, setShowOutput] = useState(false);

  return <figure className="home-code-window">
    <figcaption>
      <span className="home-code-file"><FontAwesomeIcon icon={faCode} aria-hidden="true" />{showOutput ? 'Hasil HTML' : 'index.html'}</span>
      <button type="button" aria-controls="home-code-example" onClick={() => setShowOutput((value) => !value)}>
        <FontAwesomeIcon icon={showOutput ? faCode : faPlay} aria-hidden="true" />
        {showOutput ? 'Lihat kode' : 'Lihat hasil'}
      </button>
    </figcaption>
    <div id="home-code-example" className="home-code-example" aria-live="polite">
      {showOutput ? <div className="home-code-output">
        <FontAwesomeIcon icon={faBurst} className="home-code-burst" aria-hidden="true" />
        <strong>{exampleHeading}</strong>
        <p>{exampleText}</p>
      </div> : <pre><code>{codeExample.map((line, index) => (
        <span className={index === 3 ? 'home-code-highlight' : undefined} style={{ '--code-line': index }} key={line}>
          <span aria-hidden="true" className="home-code-number">{index + 1}</span>{line.split(/(<[^>]+>)/g).map((part, partIndex) => (
            <span key={partIndex} className={part.startsWith('<') ? 'home-code-tag' : undefined}>{part}</span>
          ))}
        </span>
      ))}</code></pre>}
    </div>
  </figure>;
}

function moveHero(event) {
  if (event.pointerType !== 'mouse') return;
  const bounds = event.currentTarget.getBoundingClientRect();
  const horizontal = (event.clientX - bounds.left) / bounds.width - .5;
  const vertical = (event.clientY - bounds.top) / bounds.height - .5;
  event.currentTarget.style.setProperty('--home-tilt-x', `${-vertical * 8}deg`);
  event.currentTarget.style.setProperty('--home-tilt-y', `${horizontal * 10}deg`);
}
