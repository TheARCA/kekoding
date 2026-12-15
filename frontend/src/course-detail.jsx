import { useEffect, useState } from 'react';
import { Link, Navigate, useLocation, useNavigate, useParams } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faArrowRight, faBookOpen, faCheck, faChevronDown, faClipboardQuestion, faCode, faLayerGroup, faLock, faPlay, faRotateRight } from '@fortawesome/free-solid-svg-icons';
import { difficulties, NotFound, PageMeta } from './components';
import { useApi } from './use-api';
import { useSession } from './session';
import { BookmarkAction } from './lesson-personal-tools';
import { isLessonLocked } from './lesson-access';
import { request } from './api';
import './course-detail.css';
import './chapter-quiz.css';

const lessonPath = (course, lesson) => '/courses/' + encodeURIComponent(course.slug) + '/chapters/' + encodeURIComponent(lesson.chapter.slug) + '/lessons/' + encodeURIComponent(lesson.slug);

export function Course() {
  const { courseSlug } = useParams();
  const token = useSession(state => state.token);
  const [refresh, setRefresh] = useState(0);
  const result = useApi('/courses/' + encodeURIComponent(courseSlug) + '?detail_refresh=' + refresh);

  if (result.error?.status === 404) return <NotFound />;

  return <div className="course-detail">
    <Link className="course-back" to="/courses"><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" />Semua kelas</Link>
    {result.loading && <><PageMeta title="Detail kelas | Kekoding" /><div className="course-detail-loading" role="status"><span className="course-sr-only">Menyiapkan detail kelas</span><i /><i /><i /></div></>}
    {result.error && <section className="course-unavailable" role="alert"><PageMeta title="Kelas tidak tersedia | Kekoding" seo={{ robots: 'noindex,nofollow' }} /><FontAwesomeIcon icon={faBookOpen} aria-hidden="true" /><h1>{result.error.status === 404 ? 'Kelas tidak ditemukan.' : 'Kelas belum bisa dibuka.'}</h1><p>{result.error.status === 404 ? 'Kelas ini belum tersedia atau sudah tidak diterbitkan.' : 'Periksa koneksi lalu coba lagi.'}</p>{result.error.status !== 404 && <button className="course-action course-action-secondary" type="button" onClick={() => setRefresh(value => value + 1)}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true" />Coba lagi</button>}</section>}
    {result.value && <CourseContent key={result.value.data.id + ':' + (token || 'guest')} course={result.value.data} />}
  </div>;
}

function CourseContent({ course }) {
  const token = useSession(state => state.token);
  const user = useSession(state => state.user);
  const signOut = useSession(state => state.signOut);
  const location = useLocation();
  const navigate = useNavigate();
  const [refresh, setRefresh] = useState(0);
  const [saved, setSaved] = useState(null);
  const [pending, setPending] = useState(false);
  const [error, setError] = useState(null);
  const student = Boolean(token && user?.role === 'student');
  const verified = Boolean(token && user?.email_verified !== false);
  const learning = useApi(student && verified ? '/me/enrollments/' + course.id + '?detail_refresh=' + refresh : null, token);
  const enrollment = saved || learning.value?.data;
  const failure = error || (learning.error?.status !== 404 ? learning.error : null);
  const unauthorized = failure?.status === 401;
  const mustVerify = Boolean(token && (!verified || failure?.code === 'email_verification_required'));
  const completed = new Set(enrollment?.completed_lesson_ids || []);
  const chapters = course.chapters || [];
  const lessons = chapters.flatMap(chapter => chapter.lessons.map(lesson => ({ ...lesson, chapter })));
  const next = (!course.sequential_learning && lessons.find(lesson => lesson.id === enrollment?.last_lesson_id && !completed.has(lesson.id))) || lessons.find(lesson => !completed.has(lesson.id)) || lessons[0];
  const progress = enrollment?.progress;
  const ready = !learning.loading && !failure;
  const quizzes = chapters.reduce((total, chapter) => total + (chapter.quizzes?.length || 0), 0);
  const [expanded, setExpanded] = useState(() => new Set(chapters.slice(0, 1).map(chapter => chapter.id)));
  const allExpanded = chapters.length > 0 && chapters.every(chapter => expanded.has(chapter.id));

  useEffect(() => {
    if (enrollment && next) setExpanded(previous => previous.has(next.chapter.id) ? previous : new Set([...previous, next.chapter.id]));
  }, [enrollment?.id, next?.chapter.id]);

  useEffect(() => { if (unauthorized) signOut(); }, [unauthorized, signOut]);
  if (unauthorized) return <Navigate to="/login" replace state={{ from: location.pathname }} />;

  async function start(lesson = next) {
    if (pending || !ready || !lesson) return;
    setPending(true);
    setError(null);
    try {
      if (!enrollment) {
        const response = await request('/me/enrollments/' + course.id, { method: 'PUT', token, body: {} });
        setSaved(response.data);
      }
      navigate(lessonPath(course, lesson));
    } catch (failure) {
      setError(failure);
    } finally { setPending(false); }
  }

  function retry() { setError(null); setRefresh(value => value + 1); }

  function curriculumAction(lesson, children) {
    if (!token) return <Link to="/login" state={{ from: lessonPath(course, lesson) }}>{children}<FontAwesomeIcon icon={faLock} aria-hidden="true" /></Link>;
    if (mustVerify) return <Link to="/verify-email" state={{ from: location.pathname }}>{children}<FontAwesomeIcon icon={faLock} aria-hidden="true" /></Link>;
    if (!student) return <Link to={lessonPath(course, lesson)}>{children}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link>;
    if (isLessonLocked(course, lessons, lesson.id, completed)) return <button type="button" disabled title="Selesaikan lesson sebelumnya terlebih dahulu.">{children}<FontAwesomeIcon icon={faLock} aria-hidden="true" /><span className="reader-sr-only">Terkunci</span></button>;
    return <button type="button" disabled={pending || !ready} onClick={() => start(lesson)}>{children}<FontAwesomeIcon icon={completed.has(lesson.id) ? faCheck : faArrowRight} aria-hidden="true" /></button>;
  }

  return <>
    <PageMeta title={course.title + ' | Kekoding'} seo={course.seo} />
    <div className="course-detail-layout">
      <div className="course-detail-main">
        <header className="course-heading">
          <p className="course-eyebrow"><span aria-hidden="true" />{course.category?.name || 'Kelas pemrograman'}</p>
          <h1>{course.title}</h1>
          <div className="course-description">{(course.description || '').split(/\n\s*\n/).map((paragraph, index) => <p key={index}>{paragraph}</p>)}</div>
          <ul className="course-facts" aria-label="Informasi kelas">
            <li><FontAwesomeIcon icon={faLayerGroup} aria-hidden="true" />{difficulties[course.difficulty] || course.difficulty}</li>
            <li><FontAwesomeIcon icon={faBookOpen} aria-hidden="true" />{chapters.length} bab · {lessons.length} lesson</li>
            {course.languages?.length > 0 && <li><FontAwesomeIcon icon={faCode} aria-hidden="true" />{course.languages.map(language => language.name).join(', ')}</li>}
          </ul>
        </header>

        {student && verified && <div className="library-lesson-tools"><BookmarkAction kind="course" id={course.id}/></div>}{course.prerequisites?.length > 0 && <section className="course-prerequisites" aria-labelledby="course-prerequisites-title"><h2 id="course-prerequisites-title">Bekal sebelum mulai</h2><p>Kelas ini memiliki prasyarat berikut.</p><ul>{course.prerequisites.map(required => <li key={required.id}><Link to={'/courses/' + encodeURIComponent(required.slug)}>{required.title}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link></li>)}</ul></section>}

        <section className="course-curriculum" aria-labelledby="course-curriculum-title">
          <div className="course-section-heading"><div><span className="course-section-kicker">LANGKAH DEMI LANGKAH</span><h2 id="course-curriculum-title">Kurikulum kelas</h2></div>{lessons.length > 0 && <button className="course-expand" type="button" aria-controls="course-chapters" onClick={() => setExpanded(allExpanded ? new Set() : new Set(chapters.map(chapter => chapter.id)))}>{allExpanded ? 'Tutup semua bab' : 'Buka semua bab'}<FontAwesomeIcon icon={faChevronDown} className={allExpanded ? 'course-expand-up' : undefined} aria-hidden="true" /></button>}</div>
          {lessons.length === 0 ? <p className="course-empty">Materi kelas ini sedang disiapkan.</p> : <div className="course-chapters" id="course-chapters">{chapters.map((chapter, index) => <details className="course-chapter" key={chapter.id} style={{ '--chapter-index': index }} data-tone={index % 4} open={expanded.has(chapter.id)} onToggle={event => {
            const open = event.currentTarget.open;
            setExpanded(previous => { if (previous.has(chapter.id) === open) return previous; const updated = new Set(previous); if (open) updated.add(chapter.id); else updated.delete(chapter.id); return updated; });
          }}>
            <summary><span className="course-chapter-number" aria-hidden="true">{String(index + 1).padStart(2, '0')}</span><span className="course-chapter-title">{chapter.title}<small>{chapter.lessons.length} lesson{chapter.quizzes?.length > 0 && ' · ' + chapter.quizzes.length + ' evaluasi'}{enrollment && ' · ' + chapter.lessons.filter(lesson => completed.has(lesson.id)).length + ' selesai'}</small></span><span className="course-chapter-toggle"><FontAwesomeIcon icon={faChevronDown} aria-hidden="true" /></span></summary>
            {enrollment && chapter.lessons.length > 0 && <div className="course-chapter-meter" aria-hidden="true"><span style={{ width: chapter.lessons.filter(lesson => completed.has(lesson.id)).length / chapter.lessons.length * 100 + '%' }} /></div>}
            <ol>{chapter.lessons.map((lesson, position) => <li key={lesson.id} data-completed={completed.has(lesson.id) ? 'true' : undefined} data-next={enrollment && !progress?.is_completed && lesson.id === next?.id ? 'true' : undefined}>{curriculumAction({ ...lesson, chapter }, <><span className="course-lesson-number" aria-hidden="true">{completed.has(lesson.id) ? <FontAwesomeIcon icon={faCheck} /> : index + 1 + '.' + (position + 1)}</span><span>{lesson.title}{completed.has(lesson.id) ? <small>Selesai</small> : enrollment && !progress?.is_completed && lesson.id === next?.id ? <small>Berikutnya untukmu</small> : null}</span></>)}</li>)}</ol>
            {(chapter.quizzes || []).map(quiz => { const host = chapter.lessons.find(lesson => lesson.id === quiz.lesson_id); if (!host) return null; const target = lessonPath(course, { ...host, chapter }) + '#quiz-' + quiz.id; return <Link className="course-quiz-link" key={quiz.id} to={!token ? '/login' : mustVerify ? '/verify-email' : target} state={!token || mustVerify ? { from: target } : undefined}><FontAwesomeIcon icon={faClipboardQuestion} aria-hidden="true" /><span>{quiz.title}<small>{quiz.questions_count} soal · Lulus ≥ {quiz.pass_percentage}%</small></span><FontAwesomeIcon icon={!token || mustVerify ? faLock : faArrowRight} aria-hidden="true" /></Link>; })}
          </details>)}</div>}
        </section>
      </div>

      <aside className="course-enrollment" aria-labelledby="course-enrollment-title" aria-busy={pending || learning.loading}>
        <div className="course-cover" aria-hidden="true"><span className="course-cover-caption">BACA. COBA. PAHAMI.</span><div className="course-cover-language"><span>&lt;</span><strong>{course.languages?.map(language => language.name).join(' / ') || 'Kode'}</strong><span>/&gt;</span></div><span className="course-cover-bottom"><i />Belajar lewat praktik</span></div>
        <div className="course-enrollment-heading"><FontAwesomeIcon icon={enrollment ? faBookOpen : faPlay} aria-hidden="true" /><h2 id="course-enrollment-title">{enrollment ? progress?.is_completed ? 'Kelas sudah tuntas' : 'Belajarmu berlanjut' : 'Mulai kelas ini'}</h2></div>
        <div className="course-enrollment-body">
          {enrollment ? <><p>{progress.completed_lessons} dari {progress.total_lessons} lesson selesai</p><progress className="course-progress" value={progress.percentage} max="100" aria-label="Progres kelas">{progress.percentage}%</progress><p className="course-progress-label">{progress.percentage}% selesai</p>{next && <p className="course-next-lesson"><span>{progress.is_completed ? 'Baca kembali' : 'Lesson berikutnya'}</span>{next.title}</p>}</> : <p>Pelajari materi secara berurutan dan praktikkan contoh kodenya. Progres tersimpan di akunmu.</p>}
          {failure && !unauthorized && !mustVerify && <div className="course-action-error" role="alert"><p>{failure.message || 'Progres belum bisa diambil.'}</p><button className="course-action course-action-secondary" type="button" disabled={pending} onClick={retry}>Coba lagi</button></div>}
          {!token ? <Link className="course-action" to="/register" state={{ from: location.pathname }}>Daftar untuk belajar<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link> : mustVerify ? <Link className="course-action" to="/verify-email" state={{ from: location.pathname }}>Verifikasi email<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link> : !student ? <p className="course-account-note">Kamu sedang melihat kelas sebagai administrator.</p> : <button className="course-action" type="button" disabled={pending || !ready || !next} onClick={() => start()}>{pending ? 'Membuka materi…' : learning.loading ? 'Ikuti kelas' : enrollment ? progress.is_completed ? 'Ulangi materi' : 'Lanjut belajar' : 'Ikuti kelas'}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button>}
          {enrollment && <Link className="course-dashboard-link" to="/dashboard">Buka Belajarku<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link>}
          <dl className="course-included"><div><dt><FontAwesomeIcon icon={faLayerGroup} aria-hidden="true" />Bab</dt><dd>{chapters.length}</dd></div><div><dt><FontAwesomeIcon icon={faBookOpen} aria-hidden="true" />Lesson</dt><dd>{lessons.length}</dd></div>{quizzes > 0 && <div><dt><FontAwesomeIcon icon={faClipboardQuestion} aria-hidden="true" />Evaluasi</dt><dd>{quizzes}</dd></div>}</dl>
        </div>
      </aside>
    </div>
  </>;
}
