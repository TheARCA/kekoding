import { useEffect, useState } from 'react';
import { Link, Navigate } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faBookmark, faBookOpen, faCheck, faClockRotateLeft, faFlagCheckered, faPlay, faRotateRight, faTerminal } from '@fortawesome/free-solid-svg-icons';
import { PageMeta } from './components';
import { useSession } from './session';
import { useApi } from './use-api';
import './dashboard.css';

const coursePath = (course) => '/courses/' + encodeURIComponent(course.slug);
const activityLabels = { course_enrolled: 'Mulai mengikuti kelas', lesson_visited: 'Membuka materi', lesson_completed: 'Menyelesaikan materi', lesson_reopened: 'Mengulang materi' };
const dateFormat = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

export function Progress({ progress }) {
  const percentage = Math.max(0, Math.min(100, Number(progress?.percentage) || 0));
  return <div className="learning-progress">
    <div><span>{progress?.completed_lessons || 0} dari {progress?.total_lessons || 0} materi</span><span>{percentage}%</span></div>
    <progress max="100" value={percentage} aria-label="Progres kelas">{percentage}%</progress>
  </div>;
}

export function Dashboard() {
  const token = useSession((state) => state.token);
  const user = useSession((state) => state.user);
  const signOut = useSession((state) => state.signOut);
  const [refresh, setRefresh] = useState(0);
  const result = useApi('/me/dashboard?refresh=' + refresh, token);
  const data = result.value?.data;
  const resume = data?.continue_learning;

  useEffect(() => { if (result.error?.status === 401) signOut(); }, [result.error, signOut]);

  if (result.error?.status === 401) return <Navigate to="/login" replace state={{ from: '/dashboard' }} />;
  if (result.error?.code === 'email_verification_required') return <Navigate to="/verify-email" replace state={{ from: '/dashboard' }} />;

  const stats = [
    { key: 'enrolled_courses', label: 'Kelas diikuti', icon: faBookOpen },
    { key: 'completed_courses', label: 'Kelas selesai', icon: faFlagCheckered },
    { key: 'completed_lessons', label: 'Materi tuntas', icon: faCheck },
    { key: 'bookmarks', label: 'Bookmark', icon: faBookmark },
  ];
  const resumePath = typeof resume?.lesson?.path === 'string' && resume.lesson.path.startsWith('/courses/')
    && !resume.lesson.path.includes('\\') ? resume.lesson.path : resume?.course?.available ? coursePath(resume.course) : '/courses';

  return <div className="learning-dashboard" aria-busy={result.loading}>
    <PageMeta title="Belajarku | Kekoding" seo={{ robots: 'noindex,nofollow' }} />
    <header className="learning-heading">
      <div><span className="learning-eyebrow"><FontAwesomeIcon icon={faTerminal} aria-hidden="true" /> Ruang belajarmu</span><h1>Halo, {user?.name || 'teman belajar'}!</h1><p>Satu langkah lagi, satu hal baru yang kamu pahami.</p></div>
      <Link className="learning-button learning-button-paper" to="/courses">Jelajahi kelas <FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link>
    </header>
    {result.error && <div className="learning-error" role="alert"><p>{result.error.message}</p><button type="button" onClick={() => setRefresh((value) => value + 1)}>Coba lagi</button></div>}
    {result.loading && <div className="learning-stats" aria-hidden="true">{stats.map((stat) => <div className="learning-stat learning-skeleton" key={stat.key} />)}</div>}
    {data && <>
      <dl className="learning-stats">{stats.map((stat) => <div className="learning-stat" key={stat.key}><FontAwesomeIcon icon={stat.icon} aria-hidden="true" /><dt>{stat.label}</dt><dd>{data.statistics[stat.key]}</dd></div>)}</dl>
      <section className="learning-resume" aria-labelledby="resume-title">
        <span className="learning-resume-icon" aria-hidden="true"><FontAwesomeIcon icon={resume ? faPlay : faBookOpen} /></span>
        <div><span className="learning-eyebrow">{resume ? 'Lanjut dari sini' : 'Langkah berikutnya'}</span><h2 id="resume-title">{resume ? resume.course.title : data.statistics.enrolled_courses === 0 ? 'Kelas pertamamu menunggu.' : 'Siap untuk topik berikutnya?'}</h2>
          <p>{resume ? resume.lesson.title : 'Pilih kelas untuk memulai. Progres belajarmu akan tersimpan di sini.'}</p>
          {resume && <Progress progress={resume.progress} />}
        </div>
        <Link className="learning-button" to={resume ? resumePath : '/courses'}>{resume ? 'Lanjut belajar' : 'Pilih kelas'}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link>
      </section>
      <div className="learning-columns">
        <section className="learning-paper" aria-labelledby="my-courses"><div className="learning-section-heading"><h2 id="my-courses">Kelas terakhirmu</h2><FontAwesomeIcon icon={faBookOpen} aria-hidden="true" /></div>
          {data.recent_enrollments.length === 0 ? <div className="learning-empty"><p>Belum ada kelas yang diikuti.</p><Link to="/courses">Temukan topik yang ingin kamu pelajari <FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link></div> : <ul className="learning-courses">{data.recent_enrollments.map((enrollment) => <li key={enrollment.id}>
            {enrollment.course.available ? <><h3><Link to={coursePath(enrollment.course)}>{enrollment.course.title}</Link></h3><Progress progress={enrollment.progress} /></> : <><h3>Kelas sedang tidak tersedia</h3><p className="learning-muted">Progresmu tersimpan dan dapat dilanjutkan saat kelas tersedia kembali.</p></>}
          </li>)}</ul>}
        </section>
        <section className="learning-paper" aria-labelledby="recent-learning"><div className="learning-section-heading"><h2 id="recent-learning">Aktivitas terakhir</h2><FontAwesomeIcon icon={faClockRotateLeft} aria-hidden="true" /></div>
          {data.recent_activity.length === 0 ? <p className="learning-empty">Aktivitasmu akan muncul setelah mulai mengikuti kelas dan belajar.</p> : <ol className="learning-activity">{data.recent_activity.map((activity) => <li key={activity.id}>
            <span className="learning-activity-dot" aria-hidden="true" /><div><p>{activityLabels[activity.type] || 'Aktivitas belajar'}</p><strong>{activity.lesson?.available ? activity.lesson.title : activity.course.available ? activity.course.title : 'Konten sedang tidak tersedia'}</strong>
              {activity.occurred_at && Number.isFinite(Date.parse(activity.occurred_at)) && <time dateTime={activity.occurred_at}>{dateFormat.format(new Date(activity.occurred_at))}</time>}</div>
          </li>)}</ol>}
        </section>
      </div>
      <button className="learning-refresh" type="button" onClick={() => setRefresh((value) => value + 1)}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true" />Perbarui progres</button>
    </>}
  </div>;
}
