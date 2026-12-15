import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faBars, faBookOpen, faCheck, faChevronDown, faClipboardQuestion, faCode, faLock, faXmark } from '@fortawesome/free-solid-svg-icons';
import { isLessonLocked } from './lesson-access';
import './learning-course-navigation.css';

const lessonPath = (course, chapter, lesson) => '/courses/' + encodeURIComponent(course.slug) + '/chapters/' + encodeURIComponent(chapter.slug) + '/lessons/' + encodeURIComponent(lesson.slug);

export function LearningCourseNavigation({ course, lesson, activeStep, activityProgress, pending, learning, student, onChooseStep }) {
  const [target, setTarget] = useState(null), [open, setOpen] = useState(false);
  const dialog = useRef(null), trigger = useRef(null), activeItem = useRef(null);
  const chapters = course.chapters || [], chapter = chapters.find(item => item.id === lesson.chapter_id);
  const lessons = chapters.flatMap(item => item.lessons.map(entry => ({ ...entry, chapter: item })));
  const completed = new Set(learning.enrollment?.completed_lesson_ids || []);
  const steps = lesson.activity?.steps || [], done = new Set(activityProgress?.completed_step_ids || []);
  const chapterTitle = chapter?.title || lesson.title;
  const coursePath = '/courses/' + encodeURIComponent(course.slug);
  const tags = [...new Set([course.category?.name, ...(course.languages || []).map(item => item.name)].filter(Boolean))];

  useEffect(() => { setTarget(document.getElementById('learning-course-navigation')); }, []);
  useEffect(() => {
    if (open) {
      if (!dialog.current.open) dialog.current.showModal();
      const frame = requestAnimationFrame(() => {
        activeItem.current?.focus({ preventScroll: true });
        activeItem.current?.scrollIntoView({ block: 'nearest' });
      });
      return () => cancelAnimationFrame(frame);
    }
    if (dialog.current.open) dialog.current.close();
  }, [open]);

  function choose(index) {
    if (pending || (student && (!activityProgress || steps.slice(0,index).some(item => !done.has(item.id))))) return;
    onChooseStep(index); setOpen(false);
  }
  function containFocus(event) {
    if (event.key !== 'Tab') return;
    const controls = [...dialog.current.querySelectorAll('a[href],button:not(:disabled),summary,[tabindex="0"]')].filter(item => item.getClientRects().length > 0);
    const first = controls[0], last = controls[controls.length - 1];
    if (event.shiftKey && (document.activeElement === first || !dialog.current.contains(document.activeElement))) {
      event.preventDefault(); last?.focus();
    } else if (!event.shiftKey && (document.activeElement === last || !dialog.current.contains(document.activeElement))) {
      event.preventDefault(); first?.focus();
    }
  }

  return <>
    {target && createPortal(<button ref={trigger} type="button" className="learning-course-trigger" aria-label={'Buka daftar materi: ' + chapterTitle} aria-expanded={open} aria-controls="learning-outline" onClick={() => setOpen(true)}>
      <FontAwesomeIcon icon={faBookOpen} className="learning-course-book" aria-hidden="true"/><span className="learning-course-trigger-copy"><strong>{chapterTitle}</strong></span><FontAwesomeIcon icon={faBars} className="learning-course-menu-icon" aria-hidden="true"/>
    </button>, target)}
    <dialog ref={dialog} id="learning-outline" className="learning-outline" aria-labelledby="learning-outline-title" onKeyDown={containFocus} onCancel={() => setOpen(false)} onClose={() => { setOpen(false); trigger.current?.focus({ preventScroll: true }); }} onClick={event => { if (event.target === dialog.current) setOpen(false); }}>
      <div className="outline-top"><Link to={coursePath} onClick={() => setOpen(false)}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true"/>{course.title}</Link><button type="button" className="outline-close" aria-label="Tutup daftar materi" onClick={() => setOpen(false)}><FontAwesomeIcon icon={faXmark} aria-hidden="true"/></button></div>
      <div className="outline-scroll">
        <header className="outline-heading"><span>RUANG BELAJARMU</span><h2 id="learning-outline-title">{chapterTitle}</h2></header>
        {course.description && <section className="outline-goal" aria-labelledby="outline-goal-title"><span id="outline-goal-title">YANG KAMU PELAJARI</span><p>{course.description}</p>{tags.length > 0 && <ul aria-label="Topik kelas">{tags.map(tag => <li key={tag}>{tag}</li>)}</ul>}</section>}
        <nav className="outline-curriculum" aria-label="Kurikulum kelas">
          {chapters.map(item => <section key={item.id} className="outline-chapter" aria-label={item.title}>
            {chapters.length > 1 && <h3>{item.title}</h3>}
            {item.lessons.map(entry => {
              const current = entry.id === lesson.id, locked = isLessonLocked(course, lessons, entry.id, completed, student);
              const passed = current && steps.length ? Boolean(activityProgress?.all_passed) : completed.has(entry.id);
              if (current && steps.length) return <details key={entry.id} className="outline-lesson" open><summary><span className="outline-lesson-icon"><FontAwesomeIcon icon={faBookOpen} aria-hidden="true"/></span><span><strong>{entry.title}</strong></span><FontAwesomeIcon icon={faChevronDown} aria-hidden="true"/></summary><ol>{steps.map((step,index) => {
                const stepLocked = student && (!activityProgress || steps.slice(0,index).some(previous => !done.has(previous.id)));
                return <li key={step.id}><button ref={index === activeStep ? activeItem : undefined} type="button" aria-current={index === activeStep ? 'step' : undefined} disabled={pending || stepLocked} aria-label={step.title + (stepLocked ? ', terkunci' : done.has(step.id) ? ', selesai' : '')} onClick={() => choose(index)}><span className="outline-step-icon" data-done={done.has(step.id) ? 'true' : undefined}><FontAwesomeIcon icon={done.has(step.id) ? faCheck : stepLocked ? faLock : step.type === 'html' ? faCode : faBookOpen} aria-hidden="true"/></span><span>{step.title}</span></button></li>;
              })}</ol></details>;
              return <div className="outline-other-lesson" key={entry.id}>{locked ? <span className="outline-locked"><FontAwesomeIcon icon={faLock} aria-hidden="true"/>{entry.title}<small>Terkunci</small></span> : <Link ref={current ? activeItem : undefined} to={lessonPath(course,item,entry)} aria-current={current ? 'page' : undefined} onClick={() => setOpen(false)}><FontAwesomeIcon icon={passed ? faCheck : faBookOpen} aria-hidden="true"/>{entry.title}{passed && <small>Selesai</small>}</Link>}</div>;
            })}
            {(item.quizzes || []).map(quiz => {
              const host = item.lessons.find(entry => entry.id === quiz.lesson_id);
              if (!host) return null;
              return <div className="outline-other-lesson" key={'quiz-' + quiz.id}>{isLessonLocked(course,lessons,host.id,completed,student) ? <span className="outline-locked"><FontAwesomeIcon icon={faLock} aria-hidden="true"/>Evaluasi bab terkunci</span> : <Link to={lessonPath(course,item,host) + '#quiz-' + quiz.id} onClick={() => setOpen(false)}><FontAwesomeIcon icon={faClipboardQuestion} aria-hidden="true"/><span>{quiz.title}<small>{quiz.questions_count} soal · Lulus ≥ {quiz.pass_percentage}%</small></span></Link>}</div>;
            })}
          </section>)}
        </nav>
      </div>
      <footer className="outline-footer"><Link to={coursePath}>Lihat kelas <span aria-hidden="true">→</span></Link></footer>
    </dialog>
  </>;
}
