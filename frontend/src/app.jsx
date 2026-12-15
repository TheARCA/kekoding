import { PageLoading } from './page-loading';
import { lazy, Suspense, useEffect, useRef, useState } from 'react';
import { Link, Navigate, NavLink, Route, Routes, useLocation, useNavigate, useNavigationType } from 'react-router-dom';
import { faArrowRight, faBars, faMoon, faSun, faTerminal, faXmark } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { RequireAccount } from './require-account';
import { bootstrap } from './bootstrap';
const Login = lazy(() => import('./account').then(module => ({ default: module.Login })));
import { request } from './api';
const Catalog = lazy(() => import('./class-list').then(module => ({ default: module.Catalog })));
const Course = lazy(() => import('./course-detail').then(module => ({ default: module.Course })));
const Lesson = lazy(() => import('./lesson-reader').then(module => ({default:module.Lesson})));
import { NotFound, PageMeta } from './components';
import { Home } from './home';
const Register = lazy(() => import('./register').then(module => ({ default: module.Register })));
const GoogleComplete = lazy(() => import('./google-complete').then(module => ({ default: module.GoogleComplete })));
const VerifyEmail = lazy(() => import('./verify-email').then(module => ({ default: module.VerifyEmail })));
const ForgotPassword = lazy(() => import('./password-recovery').then(module => ({ default: module.ForgotPassword })));
const ResetPassword = lazy(() => import('./password-recovery').then(module => ({ default: module.ResetPassword })));
const Dashboard = lazy(() => import('./dashboard').then(module => ({ default: module.Dashboard })));
const MemberHome = lazy(() => import('./member-home').then(module => ({ default: module.MemberHome })));
const Profile = lazy(() => import('./profile').then(module => ({ default: module.Profile })));
const SiteInformation = lazy(() => import('./site-information').then(module => ({ default: module.SiteInformation })));
import { MemberNavigation } from './member-navigation';
import { useSession } from './session';
import { useTheme } from './theme';
import './navigation.css';
import './links.css';

const Studio = lazy(() => import('./studio'));
const LibraryCatalog = lazy(() => import('./library-pages').then(module=>({default:module.LibraryCatalog})));
const ReferencePage = lazy(() => import('./library-pages').then(module=>({default:module.ReferencePage})));
const RoadmapPage = lazy(() => import('./library-pages').then(module=>({default:module.RoadmapPage})));
const GlobalSearch = lazy(() => import('./library-pages').then(module=>({default:module.GlobalSearch})));
const ChallengePage = lazy(() => import('./coding-challenges').then(module=>({default:module.ChallengePage})));
const Bookmarks = lazy(() => import('./personal-library').then(module=>({default:module.Bookmarks})));
const Notes = lazy(() => import('./personal-library').then(module=>({default:module.Notes})));
const NotePage = lazy(() => import('./personal-library').then(module=>({default:module.NotePage})));
const Playgrounds = lazy(() => import('./personal-library').then(module=>({default:module.Playgrounds})));
const PlaygroundPage = lazy(() => import('./personal-library').then(module=>({default:module.PlaygroundPage})));
const Submissions = lazy(() => import('./personal-library').then(module=>({default:module.Submissions})));
const SubmissionPage = lazy(() => import('./personal-library').then(module=>({default:module.SubmissionPage})));

function scrollToAnchor(id) {
  document.getElementById(id)?.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
}

export function App() {
  const { theme, toggleTheme } = useTheme();
  const token = useSession((state) => state.token);
  const user = useSession((state) => state.user);
  const signOut = useSession((state) => state.signOut);
  const [sessionReady,setSessionReady] = useState(Boolean(bootstrap) || Boolean(token));
  const [error, setError] = useState('');
  const [pending, setPending] = useState(false);
  const [guestMenuOpen, setGuestMenuOpen] = useState(false);
  const headerRef = useRef(null);
  const menuToggleRef = useRef(null);
  const navigate = useNavigate();
  const { pathname, hash } = useLocation();
  const navigationType = useNavigationType();
  const atHome = pathname === '/';
  const atMemberHome = atHome && Boolean(token);
  const atAuth = ['/register', '/login', '/verify-email', '/forgot-password', '/reset-password', '/auth/google/complete', '/auth/github/complete'].includes(pathname);
  const atDashboard = pathname === '/dashboard';
  const atProfile = pathname === '/profile';
  const atClasses = pathname === '/courses';
  const atCourse = /^\/courses\/[^/]+$/.test(pathname);
  const atLesson = /^\/courses\/[^/]+\/chapters\/[^/]+\/lessons\/[^/]+$/.test(pathname);
  const atStudio = pathname === '/studio' || pathname.startsWith('/studio/');
  const atLibrary = /^\/(roadmaps|challenges|resources|cheatsheets|glossary|search|bookmarks|notes|playgrounds|submissions)(\/|$)/.test(pathname);
  const atNotFound = !(atHome || atAuth || atDashboard || atProfile || atClasses || atCourse || atLesson || atStudio || atLibrary) || (atStudio && (!token || user?.role !== 'admin'));
  const comicHeader = atHome || atAuth || atDashboard || atProfile || atClasses || atCourse || atLesson || atStudio || atLibrary || atNotFound || !token;

  useEffect(()=>{
    let active=true;
    if(bootstrap || useSession.getState().token){setSessionReady(true);return;}
    request('/auth/session').then(({data})=>{if(active && data)useSession.getState().signIn({user:data});}).catch(()=>{}).finally(()=>{if(active)setSessionReady(true);});
    return()=>{active=false;};
  },[]);
  useEffect(() => {
    const header = headerRef.current;
    const observer = new ResizeObserver(() => {
      document.documentElement.style.setProperty('--header-height', `${header.offsetHeight}px`);
    });
    observer.observe(header);
    return () => {
      observer.disconnect();
      document.documentElement.style.removeProperty('--header-height');
    };
  }, []);

  useEffect(() => {
    setGuestMenuOpen(false);
    if (hash) {
      let id;
      try { id = decodeURIComponent(hash.slice(1)); } catch { return; }
      const frame = requestAnimationFrame(() => scrollToAnchor(id));
      return () => cancelAnimationFrame(frame);
    }
    if (!hash && navigationType !== 'POP') window.scrollTo(0, 0);
  }, [pathname, hash, navigationType]);

  useEffect(() => {
    if (!guestMenuOpen) return;
    const viewport = window.matchMedia('(max-width: 1100px)');
    function keydown(event) {
      if (event.key === 'Escape') { setGuestMenuOpen(false); menuToggleRef.current?.focus(); }
    }
    function outside(event) {
      if (!headerRef.current?.contains(event.target)) setGuestMenuOpen(false);
    }
    function resize() { if (!viewport.matches) setGuestMenuOpen(false); }
    document.addEventListener('keydown', keydown);
    document.addEventListener('pointerdown', outside);
    viewport.addEventListener('change', resize);
    return () => {
      document.removeEventListener('keydown', keydown);
      document.removeEventListener('pointerdown', outside);
      viewport.removeEventListener('change', resize);
    };
  }, [guestMenuOpen]);

  function sectionClick(event, id) {
    setGuestMenuOpen(false);
    if (atHome && hash === '#' + id) {
      event.preventDefault();
      requestAnimationFrame(() => scrollToAnchor(id));
    }
  }

  async function logout() {
    setError('');
    setPending(true);
    try {
      await request('/auth/logout', { method: 'POST', token });
    } catch (failure) {
      if (failure.status !== 401) {
        setError('Gagal keluar. Silakan coba lagi.');
        return;
      }
    } finally {
      setPending(false);
    }
    signOut();
    navigate('/', { replace: true });
  }

  return <>
    <a href="#main" className="skip-link">Lewati ke isi</a>
    <header ref={headerRef} className={comicHeader ? 'topbar home-header' + (atAuth ? ' auth-header' : '') + (atLesson ? ' learning-header' : '') + (token ? ' member-header' : ' guest-header') : 'topbar'}><div className="shell topbar-inner">
      {token ? <MemberNavigation user={user} theme={theme} toggleTheme={toggleTheme} logout={logout} pending={pending} lessonNavigation={atLesson}/> : <>
      <Link to="/" className="brand" onClick={() => setGuestMenuOpen(false)}>
        {comicHeader && <span aria-hidden="true" className="home-brand-mark"><FontAwesomeIcon icon={faTerminal} /></span>}
        Kekoding{!comicHeader && <span>.</span>}
      </Link>
      <nav id="guest-navigation" aria-label="Navigasi utama" data-open={guestMenuOpen ? 'true' : undefined}>
          <NavLink to="/courses" className="site-nav-catalog" onClick={() => setGuestMenuOpen(false)}>Kelas</NavLink>
          <NavLink to="/roadmaps" onClick={() => setGuestMenuOpen(false)}>Jalur belajar</NavLink>
          <NavLink to="/challenges" onClick={() => setGuestMenuOpen(false)}>Tantangan</NavLink>
          <NavLink to="/search" onClick={() => setGuestMenuOpen(false)}>Cari</NavLink>
          <Link to="/#kursus" aria-current={atHome && hash === '#kursus' ? 'location' : undefined} onClick={(event) => sectionClick(event, 'kursus')}>Fitur</Link>
          <Link to="/#home-method" aria-current={atHome && hash === '#home-method' ? 'location' : undefined} onClick={(event) => sectionClick(event, 'home-method')}>Cara Belajar</Link>
      </nav>
      <div className="topbar-actions">
        <button type="button" className="quiet theme-toggle" aria-label={theme === 'dark' ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'} title={theme === 'dark' ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'} onClick={toggleTheme}>
          <FontAwesomeIcon key={theme} icon={theme === 'dark' ? faSun : faMoon} aria-hidden="true" />
        </button>
          <NavLink to="/login" className="account-link" onClick={() => setGuestMenuOpen(false)}>Masuk akun<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></NavLink>
          <button ref={menuToggleRef} type="button" className="guest-menu-toggle" aria-label={guestMenuOpen ? 'Tutup menu' : 'Buka menu'} aria-controls="guest-navigation" aria-expanded={guestMenuOpen} onClick={() => setGuestMenuOpen((open) => !open)}><FontAwesomeIcon icon={guestMenuOpen ? faXmark : faBars} aria-hidden="true" /></button>
      </div>
      </>}
    </div></header>
    <main id="main" className={atNotFound ? 'shell not-found-shell' : atMemberHome ? 'shell member-shell' : atHome ? 'shell home-shell' : atAuth ? 'shell auth-shell' : atDashboard ? 'shell dashboard-shell' : atProfile ? 'shell profile-shell' : atClasses ? 'shell class-shell' : atCourse ? 'shell course-shell' : atLesson ? 'shell reader-shell' : atStudio ? 'shell studio-shell' : atLibrary ? 'shell library-shell' : 'shell'} tabIndex={-1}>
      {error && <p className="notice" role="alert">{error}</p>}
      <Suspense fallback={<PageLoading />}><Routes>{!sessionReady ? <Route path="*" element={<PageLoading/>} /> : <>
        <Route path="/" element={token ? user?.role === 'admin' ? <Navigate to="/studio" replace /> : <RequireAccount><MemberHome /></RequireAccount> : <Home />} />
        <Route path="/courses" element={<Catalog />} />
        <Route path="/courses/:courseSlug" element={<Course />} />
        <Route path="/courses/:courseSlug/chapters/:chapterSlug/lessons/:lessonSlug" element={<RequireAccount><Suspense fallback={<PageLoading label="Memuat materi"/>}><Lesson /></Suspense></RequireAccount>} />
        <Route path="/privacy" element={<SiteInformation />} /><Route path="/terms" element={<SiteInformation terms />} /><Route path="/login" element={<Login />} />
        <Route path="/register" element={<Register />} />
        <Route path="/auth/google/complete" element={<Suspense fallback={<PageLoading />}><GoogleComplete /></Suspense>} />
        <Route path="/auth/github/complete" element={<Suspense fallback={<PageLoading />}><GoogleComplete provider="github" /></Suspense>} />
        <Route path="/verify-email" element={<VerifyEmail />} />
        <Route path="/forgot-password" element={<ForgotPassword />} />
        <Route path="/reset-password" element={<ResetPassword />} />
        <Route path="/dashboard" element={<RequireAccount><Dashboard /></RequireAccount>} />
        <Route path="/profile" element={<Profile />} />
        {['roadmaps','challenges'].map(kind=><Route key={kind} path={'/'+kind} element={<LibraryCatalog kind={kind}/>}/>)}
        <Route path="/roadmaps/:slug" element={<RequireAccount><RoadmapPage/></RequireAccount>}/>
        <Route path="/challenges/:slug" element={<RequireAccount><ChallengePage/></RequireAccount>}/>
        {['resources','cheatsheets','glossary'].flatMap(kind=>[<Route key={kind} path={'/'+kind} element={<RequireAccount><LibraryCatalog kind={kind}/></RequireAccount>}/>,<Route key={kind+':detail'} path={'/'+kind+'/:slug'} element={<RequireAccount><ReferencePage kind={kind}/></RequireAccount>}/>])}
        <Route path="/search" element={<GlobalSearch/>}/>
        <Route path="/bookmarks" element={<RequireAccount><Bookmarks/></RequireAccount>}/>
        <Route path="/notes" element={<RequireAccount><Notes/></RequireAccount>}/>
        <Route path="/notes/new" element={<RequireAccount><NotePage create/></RequireAccount>}/>
        <Route path="/notes/:id" element={<RequireAccount><NotePage/></RequireAccount>}/>
        <Route path="/playgrounds" element={<RequireAccount><Playgrounds/></RequireAccount>}/>
        <Route path="/playgrounds/new" element={<RequireAccount><PlaygroundPage create/></RequireAccount>}/>
        <Route path="/playgrounds/:id" element={<RequireAccount><PlaygroundPage/></RequireAccount>}/>
        <Route path="/submissions" element={<RequireAccount><Submissions/></RequireAccount>}/>
        <Route path="/submissions/:id" element={<RequireAccount><SubmissionPage/></RequireAccount>}/>
        <Route path="/studio/*" element={!token ? <NotFound /> : <Suspense fallback={<p role="status">Menyiapkan halaman…</p>}><Studio /></Suspense>} />
        <Route path="*" element={<NotFound />} />
      </>}</Routes></Suspense>
    </main>
  </>;
}
