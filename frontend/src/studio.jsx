import { useCallback, useEffect, useState } from 'react';
import { Link, Navigate, NavLink, Route, Routes, useLocation } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faBookOpen, faChartSimple, faCode, faFolderOpen, faPlus, faTerminal, faXmark } from '@fortawesome/free-solid-svg-icons';
import { NotFound, PageMeta } from './components';
import { useApi } from './use-api';
import { useSession } from './session';
import { DeleteDialog, Heading, Load, Problem, StudioContext, useStudioApi } from './studio-common';
import { CatalogAdmin, ChapterAdmin, CourseAdmin, LessonAdmin, TaxonomyAdmin } from './studio-content';
import { MediaLibrary } from './studio-learning-admin';
import { UsersAdmin, SettingsAdmin, ActivityLogs } from './studio-operations';
import { AiStudio } from './studio-ai';
import { StudioLibrary } from './studio-library';
import { RolesAdmin, PublicationsAdmin, CreateUserAdmin } from './studio-extras';
import './studio.css';

function Overview() {
  const result = useStudioApi('/admin/dashboard');
  return <><Heading title="Ringkasan" text="Kelola kelas dan materi belajarmu dari satu tempat." action={<Link className="studio-button" to="/studio/courses/new"><FontAwesomeIcon icon={faPlus} aria-hidden="true" />Buat kelas</Link>} />
    <Load result={result}>{({ data }) => <dl className="studio-stats"><div><dt>Pengguna</dt><dd>{data.users.total}</dd></div><div><dt>Kelas terbit</dt><dd>{data.content.course.published}</dd></div><div><dt>Enrollment</dt><dd>{data.learning.enrollments}</dd></div><div><dt>Draf AI menunggu review</dt><dd>{data.ai.pending_drafts}</dd></div></dl>}</Load>
    <section className="studio-start"><span className="studio-section-label">PENGELOLAAN KONTEN</span><h2>Dari ide menjadi materi belajar.</h2><p>Buat kelas sebagai draft, susun bab, lalu tulis lesson. Terbitkan setelah isinya siap dibaca.</p><Link className="studio-button secondary" to="/studio/courses">Kelola kelas<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link></section>
    <p className="studio-footnote">Kelola materi, aktivitas interaktif, lampiran, evaluasi, dan draf AI melalui menu Studio.</p>
  </>;
}

function Workspace({ token, user, authError }) {
  const [revision, setRevision] = useState(0), [message, setMessage] = useState(''), [deleting, setDeleting] = useState(null);
  const refresh = useCallback(() => setRevision(value => value + 1), []);
  const { pathname } = useLocation();
  useEffect(() => { document.querySelector('.studio-page-heading h1')?.focus({ preventScroll: true }); }, [pathname]);
  useEffect(() => { const frame=requestAnimationFrame(()=>document.querySelector('.studio-sidebar a[aria-current="page"]')?.scrollIntoView({block:'nearest',inline:'nearest'}));return()=>cancelAnimationFrame(frame); }, [pathname]);
  return <StudioContext.Provider value={{ token, user, revision, refresh, authError, notice: setMessage, deleteEntry: setDeleting }}>
    <div className="studio-layout"><aside className="studio-sidebar" aria-label="Menu Studio"><div className="studio-brand"><FontAwesomeIcon icon={faTerminal} aria-hidden="true" /><div>Kekoding Studio<small>RUANG KERJA ADMIN</small></div></div><nav aria-label="Pengelolaan Studio">
      {[['/studio', 'Ringkasan', faChartSimple], ['/studio/courses', 'Kelas', faBookOpen], ['/studio/categories', 'Kategori', faFolderOpen], ['/studio/languages', 'Bahasa', faCode], ['/studio/media', 'Media', faFolderOpen], ['/studio/ai', 'Asisten AI', faCode], ['/studio/users', 'Pengguna', faChartSimple], ['/studio/settings', 'Pengaturan', faTerminal], ['/studio/roadmaps', 'Jalur belajar', faBookOpen], ['/studio/challenges', 'Tantangan', faCode], ['/studio/resources', 'Sumber belajar', faFolderOpen], ['/studio/cheatsheets', 'Ringkasan', faBookOpen], ['/studio/glossary', 'Glosarium', faBookOpen], ['/studio/publications', 'Publikasi', faFolderOpen], ['/studio/roles', 'Izin peran', faTerminal], ['/studio/logs', 'Log aktivitas', faFolderOpen]].map(([to, label, icon]) => <NavLink key={to} end={to === '/studio'} to={to}><FontAwesomeIcon icon={icon} aria-hidden="true" />{label}</NavLink>)}
    </nav><div className="studio-admin"><span>{user.name}</span><small>Administrator</small></div></aside>
    <div className="studio-workspace">{message && <div className="studio-success" role="status"><span>{message}</span><button type="button" className="studio-icon" aria-label="Tutup pemberitahuan" onClick={() => setMessage('')}><FontAwesomeIcon icon={faXmark} /></button></div>}
      <Routes><Route index element={<Overview />} /><Route path="ai" element={<AiStudio />} /><Route path="users" element={<UsersAdmin />} /><Route path="settings" element={<SettingsAdmin />} /><Route path="logs" element={<ActivityLogs />} /><Route path="media" element={<MediaLibrary />} /><Route path="courses" element={<CatalogAdmin />} /><Route path="courses/new" element={<CourseAdmin create />} /><Route path="courses/:courseId" element={<CourseAdmin />} /><Route path="courses/:courseId/chapters/new" element={<ChapterAdmin create />} /><Route path="courses/:courseId/chapters/:chapterId" element={<ChapterAdmin />} /><Route path="courses/:courseId/chapters/:chapterId/lessons/new" element={<LessonAdmin create />} /><Route path="courses/:courseId/chapters/:chapterId/lessons/:lessonId" element={<LessonAdmin />} />
      {['categories', 'languages'].map(kind => <Route key={kind} path={kind + '/*'} element={<TaxonomyAdmin kind={kind} />} />)}
      {['roadmaps','challenges','resources','cheatsheets','glossary'].map(kind=><Route key={kind} path={kind+'/*'} element={<StudioLibrary kind={kind}/>}/>)}
      <Route path="roles" element={<RolesAdmin/>}/><Route path="publications" element={<PublicationsAdmin/>}/><Route path="users/new" element={<CreateUserAdmin/>}/>
      <Route path="*" element={<NotFound />} /></Routes>
    </div></div><DeleteDialog target={deleting} close={() => setDeleting(null)} />
  </StudioContext.Provider>;
}

export default function Studio() {
  const token = useSession(state => state.token), signOut = useSession(state => state.signOut), updateUser = useSession(state => state.updateUser);
  const [failure, setFailure] = useState(null), location = useLocation();
  const account = useApi(token ? '/auth/me' : null, token);
  const authError = useCallback(error => { if (error.status === 401 || error.code === 'email_verification_required') setFailure(error); }, []);
  const user = account.value?.data, error = failure || account.error;
  useEffect(() => { if (user) updateUser(user); }, [user, updateUser]);
  useEffect(() => { if (error?.status === 401) signOut(); }, [error, signOut]);
  if (!token || [401, 403, 404].includes(error?.status)) return <NotFound />;
  if (account.loading) return <><PageMeta title="Kekoding" seo={{ robots: 'noindex,nofollow' }} /><p role="status">Menyiapkan halaman…</p></>;
  if (user && user.role !== 'admin') return <NotFound />;
  if (user?.email_verified === false || error?.code === 'email_verification_required') return <Navigate to="/verify-email" replace state={{ from: location.pathname }} />;
  return error ? <Problem error={error} /> : user?.role === 'admin' ? <Workspace key={token} token={token} user={user} authError={authError} /> : <NotFound />;
}
