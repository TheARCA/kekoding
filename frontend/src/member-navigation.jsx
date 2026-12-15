import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useLocation, useNavigate } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faArrowRightFromBracket, faBars, faBookOpen, faChevronDown, faGraduationCap, faHouse, faMagnifyingGlass, faMoon, faShieldHalved, faSun, faTerminal, faUser, faWandMagicSparkles, faXmark } from '@fortawesome/free-solid-svg-icons';
import './member-navigation.css';
import { IdenticonAvatar } from './avatar';

export function MemberNavigation({ user, theme, toggleTheme, logout, pending, lessonNavigation = false }) {
  const location = useLocation(), navigate = useNavigate();
  const [accountOpen, setAccountOpen] = useState(false), [navigationOpen, setNavigationOpen] = useState(false);
  const [search, setSearch] = useState(() => new URLSearchParams(location.search).get('q') || '');
  const accountRef = useRef(null), accountButton = useRef(null), navigationRef = useRef(null), navigationButton = useRef(null);
  const admin = user?.role === 'admin';

  useEffect(() => {
    setAccountOpen(false); setNavigationOpen(false);
    setSearch(['/courses','/search'].includes(location.pathname) ? new URLSearchParams(location.search).get('q') || '' : '');
  }, [location.key, location.pathname, location.search, location.hash]);

  useEffect(() => {
    if (!accountOpen && !navigationOpen) return;
    function outside(event) {
      if (!accountRef.current?.contains(event.target)) setAccountOpen(false);
      if (!navigationRef.current?.contains(event.target) && !navigationButton.current?.contains(event.target)) setNavigationOpen(false);
    }
    function keydown(event) {
      if (event.key !== 'Escape') return;
      if (accountOpen) { setAccountOpen(false); accountButton.current?.focus(); }
      else { setNavigationOpen(false); navigationButton.current?.focus(); }
    }
    function resize() { if (window.innerWidth > 1050) setNavigationOpen(false); }
    document.addEventListener('pointerdown', outside); document.addEventListener('keydown', keydown); window.addEventListener('resize', resize);
    return () => { document.removeEventListener('pointerdown', outside); document.removeEventListener('keydown', keydown); window.removeEventListener('resize', resize); };
  }, [accountOpen, navigationOpen]);

  function findClass(event) {
    event.preventDefault();
    const query = new URLSearchParams();
    if (search.trim()) query.set('q', search.trim());
    navigate('/search' + (query.size ? '?' + query : ''));
    setNavigationOpen(false);
  }

  const links = <>
    <NavLink to="/" end><FontAwesomeIcon icon={faHouse} aria-hidden="true"/><span>Beranda</span></NavLink>
    <NavLink to="/courses"><FontAwesomeIcon icon={faBookOpen} aria-hidden="true"/><span>Kelas</span></NavLink>
    <NavLink to="/resources"><FontAwesomeIcon icon={faBookOpen} aria-hidden="true"/><span>Jelajah</span></NavLink>
    {!admin && <NavLink to="/dashboard"><FontAwesomeIcon icon={faGraduationCap} aria-hidden="true"/><span>Belajarku</span></NavLink>}
    {admin && <NavLink to="/studio"><FontAwesomeIcon icon={faWandMagicSparkles} aria-hidden="true"/><span>Studio</span></NavLink>}
  </>;

  return <>
    <Link to="/" className="brand"><span aria-hidden="true" className="home-brand-mark"><FontAwesomeIcon icon={faTerminal}/></span>Kekoding</Link>
    {lessonNavigation && <div id="learning-course-navigation" />}
    <div ref={navigationRef} id="member-navigation" className="member-navigation" data-open={navigationOpen ? 'true' : undefined}>
      <nav aria-label="Navigasi utama">{links}</nav>
      <form className="member-nav-search" role="search" aria-label="Pencarian Kekoding" onSubmit={findClass}>
        <FontAwesomeIcon icon={faMagnifyingGlass} aria-hidden="true"/>
        <input type="search" aria-label="Cari di Kekoding" placeholder="Mau belajar apa?" value={search} maxLength={100} onChange={event => setSearch(event.target.value)}/>
        <button type="submit" aria-label="Cari di seluruh Kekoding" title="Cari"><FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></button>
      </form>
    </div>
    <div className="topbar-actions member-nav-actions">
      <button type="button" className="member-theme-toggle" aria-label={theme === 'dark' ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'} title={theme === 'dark' ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'} onClick={toggleTheme}><FontAwesomeIcon icon={theme === 'dark' ? faSun : faMoon} aria-hidden="true"/></button>
      <div className="member-account" ref={accountRef} onBlur={event => {if (!event.currentTarget.contains(event.relatedTarget)) setAccountOpen(false);}}>
        <button ref={accountButton} className="member-account-button" type="button" aria-label="Menu akun" aria-expanded={accountOpen} aria-controls="member-account-panel" onClick={() => {setAccountOpen(open => !open);setNavigationOpen(false);}}>
          <span className="member-avatar" aria-hidden="true"><IdenticonAvatar user={user}/></span><span className="member-account-name">{user?.name || 'Akunmu'}</span><FontAwesomeIcon icon={faChevronDown} className="member-account-chevron" aria-hidden="true"/>
        </button>
        {accountOpen && <div id="member-account-panel" className="member-account-panel" role="region" aria-label="Menu akun">
          <div className="member-account-heading"><span className="member-avatar" aria-hidden="true"><IdenticonAvatar user={user}/></span><div><strong>{user?.name || 'Akunmu'}</strong><span>{admin ? 'Administrator' : 'Pelajar Kekoding'}</span></div></div>
          <div className="member-account-links">
            <Link to="/profile"><FontAwesomeIcon icon={faUser} aria-hidden="true"/>Profil akun<FontAwesomeIcon icon={faArrowRight} className="member-item-arrow" aria-hidden="true"/></Link>
            <Link to="/profile#account-security"><FontAwesomeIcon icon={faShieldHalved} aria-hidden="true"/>Keamanan akun<FontAwesomeIcon icon={faArrowRight} className="member-item-arrow" aria-hidden="true"/></Link>
            <Link to={admin ? '/studio' : '/dashboard'}><FontAwesomeIcon icon={admin ? faWandMagicSparkles : faGraduationCap} aria-hidden="true"/>{admin ? 'Kekoding Studio' : 'Ruang belajarku'}<FontAwesomeIcon icon={faArrowRight} className="member-item-arrow" aria-hidden="true"/></Link>
          </div>
          <div className="member-account-footer"><button type="button" disabled={pending} onClick={logout}><FontAwesomeIcon icon={faArrowRightFromBracket} aria-hidden="true"/>{pending ? 'Sedang keluar…' : 'Keluar'}</button></div>
        </div>}
      </div>
      <button ref={navigationButton} className="member-navigation-toggle" type="button" aria-label={navigationOpen ? 'Tutup navigasi' : 'Buka navigasi'} aria-expanded={navigationOpen} aria-controls="member-navigation" onClick={() => {setNavigationOpen(open => !open);setAccountOpen(false);}}><FontAwesomeIcon icon={navigationOpen ? faXmark : faBars} aria-hidden="true"/></button>
    </div>
  </>;
}
