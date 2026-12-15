import { Children, isValidElement, useContext, useEffect, useRef, useState } from 'react';
import { Link, Navigate, useLocation, useNavigate, useParams } from 'react-router-dom';
import Markdown from 'react-markdown';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faArrowRight, faBookOpen, faCheck, faCode, faCopy, faDownload, faLock, faRotateRight } from '@fortawesome/free-solid-svg-icons';
import { NotFound, PageMeta } from './components';
import { requestFile } from './api';
import { useApi } from './use-api';
import { useSession } from './session';
import { useLessonLearning } from './lesson-learning';
import { LessonPlayground, LessonPracticeContext } from './lesson-playground';
import { ChapterQuiz } from './chapter-quiz';
import { LessonMentor } from './lesson-mentor';
import { GuidedLesson } from './guided-lesson';
import { LearningCourseNavigation } from './learning-course-navigation';
import { isLessonLocked } from './lesson-access';
import { PageLoading } from './page-loading';
import { HtmlElementDiagram } from './html-element-diagram';
import { LessonPersonalTools } from './lesson-personal-tools';
import { useAiAvailability } from './ai-quota';
import './lesson-reader.css';
import './learning-workspace.css';
import './learning-comic.css';

const pathForLesson = (course, chapter, lesson) => '/courses/' + encodeURIComponent(course.slug) + '/chapters/' + encodeURIComponent(chapter.slug) + '/lessons/' + encodeURIComponent(lesson.slug);

function movePanelTab(event) {
  if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
  event.preventDefault();
  const buttons = [...event.currentTarget.querySelectorAll('[role="tab"]')], position = buttons.indexOf(event.target);
  if (position < 0) return;
  const next = event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1 : (position + (event.key === 'ArrowRight' ? 1 : buttons.length - 1)) % buttons.length;
  buttons[next]?.click(); buttons[next]?.focus();
}

function CodeBlock({ code, language = 'text' }) {
  const tryExample = useContext(LessonPracticeContext);
  const [status, setStatus] = useState('');
  const text = String(code || '').replace(/\n$/, '');
  useEffect(() => { if (!status) return; const timer = setTimeout(() => setStatus(''), 2500); return () => clearTimeout(timer); }, [status]);
  async function copy() {
    try { await navigator.clipboard.writeText(text); setStatus('copied'); }
    catch { setStatus('error'); }
  }
  return <div className="reader-code-block">
    <div className="reader-code-toolbar"><span><FontAwesomeIcon icon={faCode} aria-hidden="true" />{language}</span><div>{tryExample && ['html', 'css'].includes(language.toLowerCase()) && <button type="button" onClick={() => tryExample({ language: language.toLowerCase(), code: text })}><FontAwesomeIcon icon={faCode} aria-hidden="true" />Coba di web</button>}<button type="button" onClick={copy} aria-label={status === 'copied' ? 'Kode tersalin' : 'Salin kode'}><FontAwesomeIcon icon={status === 'copied' ? faCheck : faCopy} aria-hidden="true" />{status === 'copied' ? 'Tersalin' : 'Salin kode'}</button></div></div>
    <pre tabIndex={0} aria-label={'Contoh kode ' + language}><code>{text.split('\n').map((line, index) => <span className="reader-code-line" key={index}><span className="reader-line-number" aria-hidden="true">{index + 1}</span><span>{line || ' '}</span></span>)}</code></pre>
    <span className={status === 'error' ? 'reader-copy-error' : 'reader-sr-only'} role="status">{status === 'copied' ? 'Kode berhasil disalin.' : status === 'error' ? 'Penyalinan belum tersedia. Pilih teks kode untuk menyalinnya secara manual.' : ''}</span>
  </div>;
}

function MarkdownCode({ children }) {
  const child = Children.toArray(children).find(isValidElement);
  return <CodeBlock code={child?.props.children || ''} language={child?.props.className?.replace('language-', '') || 'text'} />;
}

export function Lesson() {
  const token = useSession(state => state.token);
  const signOut = useSession(state => state.signOut);
  const location = useLocation();
  const { courseSlug, chapterSlug, lessonSlug } = useParams();
  const [refresh, setRefresh] = useState(0);
  const coursePath = '/courses/' + encodeURIComponent(courseSlug);
  const course = useApi(coursePath + '?reader_lesson=' + encodeURIComponent(lessonSlug) + '&refresh=' + refresh);
  const lesson = useApi(coursePath + '/chapters/' + encodeURIComponent(chapterSlug) + '/lessons/' + encodeURIComponent(lessonSlug) + '?reader_refresh=' + refresh, token);
  const error = lesson.error || course.error;
  useEffect(() => { if (error?.status === 401) signOut(); }, [error, signOut]);
  if (error?.status === 401) return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  if (error?.code === 'email_verification_required') return <Navigate to="/verify-email" replace state={{ from: location.pathname }} />;
  if (error?.status === 404) return <NotFound />;

  if (course.loading || lesson.loading) return <><PageMeta title="Materi | Kekoding" seo={{ robots: 'noindex,nofollow' }} /><PageLoading label="Memuat materi"/></>;
  if (error?.fields?.lesson_locked) return <section className="reader-unavailable"><PageMeta title="Lesson terkunci | Kekoding" seo={{ robots: 'noindex,nofollow' }} /><FontAwesomeIcon icon={faLock} aria-hidden="true" /><h1>Lesson masih terkunci.</h1><p>{error.fields.lesson_locked[0]}</p><Link className="reader-button" to={coursePath}>Kembali ke kurikulum</Link></section>;
  if (error) return <section className="reader-unavailable" role="alert"><PageMeta title="Materi tidak tersedia | Kekoding" seo={{ robots: 'noindex,nofollow' }} /><FontAwesomeIcon icon={faBookOpen} aria-hidden="true" /><h1>{error.status === 404 ? 'Materi tidak ditemukan.' : 'Materi belum bisa dibuka.'}</h1><p>{error.status === 404 ? 'Materi ini belum tersedia atau sudah tidak diterbitkan.' : 'Periksa koneksi, lalu coba lagi.'}</p><div><Link className="reader-button reader-button-secondary" to={coursePath}>Kembali ke kelas</Link>{error.status !== 404 && <button className="reader-button" type="button" onClick={() => setRefresh(value => value + 1)}>Coba lagi</button>}</div></section>;
  if (!course.value || !lesson.value) return null;
  return <LessonReader key={course.value.data.id + ':' + lesson.value.data.id + ':' + token} course={course.value.data} lesson={lesson.value.data} />;
}

function LessonReader({ course, lesson }) {
  const navigate = useNavigate();
  const token = useSession(state => state.token), user = useSession(state => state.user), signOut = useSession(state => state.signOut);
  const location = useLocation();
  const [learnTab, setLearnTab] = useState(lesson.quizzes?.some(quiz => location.hash === '#quiz-' + quiz.id) ? 'quiz' : 'material');
  const [activityProgress, setActivityProgress] = useState(null);
  const [activeStep, setActiveStep] = useState(0), [activityPending, setActivityPending] = useState(false);
  const activityNavigation = useRef(null);
  const steps = lesson.activity?.steps || [], step = steps[activeStep], reading = step?.type === 'reading';
  const [area, setArea] = useState('learn'), [rightTab, setRightTab] = useState('result');
  const [wide, setWide] = useState(() => window.matchMedia('(min-width: 1100px)').matches);
  const [download, setDownload] = useState(null), [downloadError, setDownloadError] = useState(null);
  const [practiceError, setPracticeError] = useState(null), [quizError, setQuizError] = useState(null), [mentorError, setMentorError] = useState(null);
  const [mentorRequest, setMentorRequest] = useState(null), [practiceRequest, setPracticeRequest] = useState(null);
  const [mentorPending, setMentorPending] = useState(false);
  const aiAvailability=useAiAvailability();
  const [sizes, setSizes] = useState(() => { try { const saved = JSON.parse(localStorage.getItem('kekoding-learning-columns')); if (saved.learn >= 18 && saved.learn <= 45 && saved.result >= 18 && saved.result <= 35 && saved.learn + saved.result <= 70) return saved; } catch {} return { learn: 32, result: 28 }; });
  const activityChecker = useRef(null), practiceDraft = useRef(null), heading = useRef(null), aiButton = useRef(null), panes = useRef(null);
  const student = user?.role === 'student';
  const learning = useLessonLearning({ courseId: course.id, lessonId: lesson.id, token, student });
  const quizRequirements = learning.enrollment?.lesson_requirements;
  const quizzesPassed = !lesson.quizzes?.length || quizRequirements?.all_quizzes_passed === true;
  const nextQuiz = lesson.quizzes?.find(quiz => !quizRequirements?.quizzes.some(item => item.id === quiz.id && item.passed));
  async function finishLesson() {
    if (!quizzesPassed && nextQuiz) { navigate(location.pathname + '#quiz-' + nextQuiz.id); return; }
    if (await learning.complete()) navigate(next ? pathForLesson(course,next.chapter,next) : coursePath);
  }
  const failures = [learning.error, learning.visitError, downloadError, practiceError, quizError, mentorError];
  const failure = failures.find(error => error?.status === 401) || failures.find(error => error?.code === 'email_verification_required');
  const chapters = course.chapters || [], lessons = chapters.flatMap(chapter => chapter.lessons.map(item => ({ ...item, chapter })));
  const index = lessons.findIndex(item => item.id === lesson.id), previous = lessons[index - 1], next = index >= 0 ? lessons[index + 1] : null;
  const completed = new Set(learning.enrollment?.completed_lesson_ids || []);
  const coursePath = '/courses/' + encodeURIComponent(course.slug);

  useEffect(() => {
    const query = window.matchMedia('(min-width: 1100px)'); const change = () => setWide(query.matches);
    query.addEventListener('change', change); return () => query.removeEventListener('change', change);
  }, []);
  useEffect(() => { try { localStorage.setItem('kekoding-learning-columns', JSON.stringify(sizes)); } catch {} }, [sizes]);
  useEffect(() => { heading.current?.focus({ preventScroll: true }); }, [lesson.id]);
  useEffect(() => { setArea('learn'); setRightTab('result'); }, [activeStep]);
  useEffect(() => {
    if (!lesson.quizzes?.some(quiz => location.hash === '#quiz-' + quiz.id)) { setLearnTab('material'); return; }
    setLearnTab('quiz'); setArea('learn');
    const frame = requestAnimationFrame(() => document.getElementById(location.hash.slice(1))?.scrollIntoView({ block: 'start' }));
    return () => cancelAnimationFrame(frame);
  }, [lesson.id, location.hash]);
  useEffect(() => { if (failure?.status === 401) signOut(); }, [failure, signOut]);
  if (failure?.status === 401) return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  if (failure?.code === 'email_verification_required') return <Navigate to="/verify-email" replace state={{ from: location.pathname }} />;

  async function downloadAttachment(attachment) {
    if (download !== null) return;
    setDownload(attachment.id); setDownloadError(null);
    try {
      const blob = await requestFile('/attachments/' + attachment.id + '/download', { token });
      const url = URL.createObjectURL(blob), anchor = document.createElement('a');
      anchor.href = url; anchor.download = attachment.original_name || attachment.label; document.body.appendChild(anchor); anchor.click(); anchor.remove(); setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (error) { setDownloadError(error); } finally { setDownload(null); }
  }
  function openAI(attachment) {
    setRightTab('ai'); setArea('ai');
    if (attachment) setMentorRequest(previous => ({ attachment, autoSend: true, sequence: (previous?.sequence || 0) + 1 }));
  }
  function closeAI() {
    setRightTab('result'); setArea('result');
    requestAnimationFrame(() => (window.matchMedia('(min-width: 1100px)').matches ? aiButton.current : document.querySelector('.learning-mobile-tabs [data-panel="result"]'))?.focus({ preventScroll: true }));
  }
  function chooseArea(value) { setArea(value); if (value === 'ai' || value === 'result') setRightTab(value); }
  function resize(part, value) {
    setSizes(previous => ({ ...previous, [part]: Math.max(18, Math.min(part === 'learn' ? 45 : 35, 70 - previous[part === 'learn' ? 'result' : 'learn'], value)) }));
  }
  function splitter(part, label) {
    return <div className="learning-divider" role="separator" tabIndex={0} aria-label={label} aria-orientation="vertical" aria-valuemin={18} aria-valuemax={part === 'learn' ? 45 : 35} aria-valuenow={Math.round(sizes[part])} onPointerDown={event => { if (event.button === 0) { event.currentTarget.setPointerCapture(event.pointerId); event.preventDefault(); } }} onPointerMove={event => {
      if (!event.currentTarget.hasPointerCapture(event.pointerId)) return;
      const bounds = panes.current.getBoundingClientRect(), position = (event.clientX - bounds.left) / bounds.width * 100;
      resize(part, part === 'learn' ? position : 100 - position);
    }} onPointerUp={event => { if (event.currentTarget.hasPointerCapture(event.pointerId)) event.currentTarget.releasePointerCapture(event.pointerId); }} onKeyDown={event => {
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') { event.preventDefault(); resize(part, sizes[part] + (event.key === 'ArrowRight' ? 2 : -2) * (part === 'learn' ? 1 : -1)); }
      if (event.key === 'Home') { event.preventDefault(); setSizes({ learn: 32, result: 28 }); }
    }}><span /></div>;
  }
  const reference = <article className="reader-article" aria-label="Materi lesson"><div className="reader-markdown"><Markdown components={{
    h1: ({ children, node }) => node.position?.start.line === 1 && children === lesson.title ? null : <h2>{children}</h2>, pre: MarkdownCode,
    a: ({ children, href }) => <a href={href} {...(/^https?:\/\//.test(href || '') ? { target: '_blank', rel: 'noopener noreferrer' } : {})}>{children}</a>,
  }}>{lesson.content?.trimStart()}</Markdown></div>{lesson.code_examples?.map(example => <section className="reader-example" key={example.id}><h2>{example.title}</h2>{example.description && <p>{example.description}</p>}<CodeBlock code={example.code} language={example.language?.name || 'text'} /></section>)}</article>;
  const material = lesson.activity ? <><GuidedLesson active={activeStep} setActive={setActiveStep} navigationRef={activityNavigation} onPending={setActivityPending} lesson={lesson} token={token} student={student} learning={learning} draftRef={practiceDraft} checkerRef={activityChecker} onProgress={setActivityProgress} onCode={() => { setArea('code'); requestAnimationFrame(() => document.querySelector('.learning-code .cm-content')?.focus({ preventScroll: true })); }} onAuthError={setPracticeError} />{(lesson.content?.trim() || lesson.code_examples?.length > 0) && <details className="guided-reference"><summary>Baca penjelasan lengkap</summary>{reference}</details>}</> : reference;
  const attachments = <section className="reader-attachments" aria-label="Lampiran belajar">{lesson.attachments?.length ? <ul>{lesson.attachments.map(attachment => <li key={attachment.id}><div><span>{attachment.label}</span><small>{attachment.original_name}</small></div><button className="reader-button reader-button-secondary" type="button" disabled={download !== null} onClick={() => downloadAttachment(attachment)}><FontAwesomeIcon icon={faDownload} aria-hidden="true" />{download === attachment.id ? 'Mengunduh…' : 'Unduh'}</button></li>)}</ul> : <p>Tidak ada lampiran untuk lesson ini.</p>}{downloadError && <p role="alert">{downloadError.message}</p>}</section>;

  return <LessonPracticeContext.Provider value={example => { setPracticeRequest(previous => ({ ...example, sequence: (previous?.sequence || 0) + 1 })); setArea('code'); }}>
    <LessonPlayground lesson={lesson} workspaceStep={step} user={user} token={token} incoming={practiceRequest} onAuthError={setPracticeError} draftRef={practiceDraft} onExplainCode={student ? openAI : undefined} explainButtonRef={aiButton} explainPending={mentorPending || aiAvailability.active} explainWait={aiAvailability.remaining} runDisabled={Boolean(lesson.activity && student && (!activityProgress || learning.loading || !learning.enrollment || learning.error))} onRunActivity={lesson.activity ? html => activityChecker.current?.(html) : undefined} onRunPreview={() => { setRightTab('result'); if (!wide) { setArea('result'); requestAnimationFrame(() => document.querySelector('.learning-mobile-tabs [data-panel="result"]')?.focus({ preventScroll: true })); } }}>
      {({ source, result, feedback }) => <div className="learning-workbench" data-area={area} data-reading={reading} data-quiz={learnTab === 'quiz'}>
        <LearningCourseNavigation course={course} lesson={lesson} activeStep={activeStep} activityProgress={activityProgress} pending={activityPending} learning={learning} student={student} onChooseStep={index=>{ setLearnTab('material'); navigate(location.pathname,{replace:true}); activityNavigation.current?.choose(index); }}/>
        <PageMeta title={lesson.title + ' | ' + course.title + ' | Kekoding'} seo={{ ...lesson.seo, robots: 'noindex,nofollow' }} />

        <nav className="learning-mobile-tabs" hidden={learnTab === 'quiz'} aria-label="Panel ruang belajar">{(reading ? [['learn','Materi'],['visual','Diagram']] : [['learn','Materi'],['code','Kode'],['result','Hasil'],...(student ? [['ai','AI Mentor']] : [])]).map(([id,label]) => <button type="button" key={id} data-panel={id} aria-controls={id === 'visual' ? 'learning-visual' : id === 'learn' ? 'learning-material' : id === 'code' ? 'learning-code' : 'learning-output'} aria-pressed={area === id} onClick={() => chooseArea(id)}>{label}</button>)}</nav>
        <div ref={panes} className="learning-panes" style={{ '--learn-width': sizes.learn + '%', '--result-width': sizes.result + '%' }}>
          <section id="learning-material" className="learning-pane learning-material" data-active={area === 'learn'} aria-label="Belajar">

            <div className="learning-material-scroll"><header className="reader-heading">{step && <p className="reader-lesson-name">{lesson.title}</p>}<h1 ref={heading} tabIndex={-1} id="reader-lesson-title">{learnTab === 'quiz' ? 'Kuis Evaluasi' : step?.title || lesson.title}</h1></header><LessonPersonalTools lesson={lesson} enrolled={Boolean(learning.enrollment)}/>
              <div id="learn-content-material" role="region" aria-label="Materi lesson" hidden={learnTab !== 'material'}>{material}</div>
              {lesson.quizzes?.length > 0 && <><div id="learn-content-quiz" role="region" aria-label="Evaluasi lesson" hidden={learnTab !== 'quiz'}>{lesson.quizzes.map(quiz => <ChapterQuiz key={quiz.id} quiz={quiz} user={user} token={token} enrollment={learning.enrollment} enrollmentLoading={learning.loading || Boolean(learning.error)} joinPending={learning.pending} onJoin={learning.save} onAuthError={setQuizError} available={!lesson.activity || Boolean(activityProgress?.all_passed)} onResult={learning.refresh} requirement={quizRequirements?.quizzes.find(item=>item.id===quiz.id)} />)}</div>{learnTab === 'material' && activityProgress?.all_passed && <section className="reader-feedback"><p>{quizzesPassed ? 'Kuis sudah lulus. Kamu siap melanjutkan.' : 'Materi sudah selesai. Luluskan kuis untuk melanjutkan.'}</p><Link className="reader-button" to={location.pathname + '#quiz-' + (nextQuiz?.id || lesson.quizzes[0].id)}>{quizzesPassed ? 'Lihat kuis evaluasi' : 'Kerjakan kuis evaluasi'}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></Link></section>}</>}
              {lesson.attachments?.length > 0 && <div id="learn-content-attachments" role="region" aria-label="Lampiran lesson" hidden={learnTab !== 'attachments'}>{attachments}</div>}
              {learning.error && <div className="reader-feedback" role="alert"><p>{learning.error.message || 'Progres belum bisa disimpan.'}</p><button className="reader-button reader-button-secondary" type="button" onClick={learning.retry}>Coba lagi</button></div>}
              {learning.visitError && <div className="reader-feedback" role="alert"><p>Posisi lesson terakhir belum tersimpan.</p><button className="reader-button reader-button-secondary" type="button" onClick={learning.retryVisit}>Coba simpan posisi</button></div>}
            </div>
          </section>
          {reading ? <>{splitter('learn','Lebar panel materi')}<section id="learning-visual" className="learning-pane learning-diagram" data-active={area==='visual'} aria-label="Diagram anatomi HTML"><HtmlElementDiagram visual={step.visual}/></section></> : <>          {splitter('learn','Lebar panel materi')}
          <section id="learning-code" className="learning-pane learning-code" data-active={area === 'code'} aria-label="Editor kode">{feedback}{source}</section>
          {splitter('result','Lebar panel hasil')}
          <section id="learning-output" className="learning-pane learning-output" data-active={area === 'result' || area === 'ai'} aria-label="Hasil dan bantuan"><div id="output-result" className="learning-output-body" role="region" aria-label="Hasil halaman" hidden={rightTab !== 'result'}>{result}</div>{student && <div id="output-ai" className="learning-output-body learning-ai-body" role="region" aria-label="AI Mentor" hidden={rightTab !== 'ai'}><LessonMentor lesson={lesson} token={token} draftRef={practiceDraft} incoming={mentorRequest} onAuthError={setMentorError} onPendingChange={setMentorPending} embedded active={rightTab === 'ai' && (wide || area === 'ai')} onClose={closeAI} /></div>}</section></>}
        </div>
        <footer className="learning-footer"><span className="learning-footer-position" hidden={learnTab === 'quiz'}>{steps.length ? activeStep+1 : index+1}<span> / {steps.length || lessons.length}</span></span><nav className="reader-pagination" aria-label="Navigasi lesson">{learnTab === 'quiz' ? <Link to={location.pathname}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true"/><span>Kembali ke materi</span></Link> : steps.length>0 && activeStep>0 ? <button type="button" className="reader-button" disabled={activityPending} onClick={()=>activityNavigation.current?.previous()}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true"/><span>Sebelumnya</span></button> : <Link to={previous ? pathForLesson(course,previous.chapter,previous) : coursePath} aria-label={previous ? 'Lesson sebelumnya: ' + previous.title : 'Kembali ke kurikulum'} title={previous?.title || 'Kembali ke kurikulum'}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" /><span>Sebelumnya</span></Link>}{learnTab !== 'quiz' && lesson.activity && student && activeStep<steps.length-1 ? <button className="reader-next learning-finish-button" type="button" disabled={activityPending || !activityProgress?.completed_step_ids.includes(step.id)} onClick={()=>activityNavigation.current?.next()}><span>Berikutnya</span><FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></button> : lesson.activity && student ? <button className="reader-next learning-finish-button" type="button" disabled={learning.pending || learning.loading || Boolean(learning.error) || !learning.enrollment || !activityProgress?.all_passed || (learnTab === 'quiz' && !quizzesPassed)} title={!activityProgress?.all_passed ? 'Jalankan kode dan selesaikan instruksi terlebih dahulu.' : undefined} onClick={finishLesson}><span>{learning.pending ? 'Menyimpan…' : !quizzesPassed ? 'Kerjakan kuis' : next ? 'Berikutnya' : 'Selesai'}</span><FontAwesomeIcon icon={next ? faArrowRight : faCheck} aria-hidden="true"/></button> : <>{student && <button className={'reader-button learning-complete' + (learning.completed ? ' is-complete' : '')} type="button" disabled={learning.pending || learning.loading || Boolean(learning.error) || Boolean(learning.enrollment && !learning.completed && lesson.activity && !activityProgress?.all_passed)} title={lesson.activity && !activityProgress?.all_passed && !learning.completed ? 'Selesaikan aktivitas lesson terlebih dahulu.' : undefined} onClick={learning.save}><FontAwesomeIcon icon={learning.completed ? faRotateRight : faCheck} aria-hidden="true" />{learning.pending ? 'Menyimpan…' : !learning.enrollment ? 'Ikuti kelas' : learning.completed ? 'Tandai belum selesai' : 'Tandai selesai'}</button>}<Link className="reader-next" aria-disabled={next && isLessonLocked(course,lessons,next.id,completed,student) ? true : undefined} onClick={event => { if(next && isLessonLocked(course,lessons,next.id,completed,student)) event.preventDefault(); }} to={next ? pathForLesson(course,next.chapter,next) : coursePath} aria-label={next ? 'Lesson berikutnya: ' + next.title : 'Kembali ke kelas'} title={next?.title || 'Kembali ke kelas'}><span>{next ? 'Berikutnya' : 'Kembali ke kelas'}</span><FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link></>}</nav><span className="reader-sr-only" role="status">{learning.completed ? 'Penyelesaian materi tersimpan.' : ''}</span></footer>
      </div>}
    </LessonPlayground>
  </LessonPracticeContext.Provider>;
}
