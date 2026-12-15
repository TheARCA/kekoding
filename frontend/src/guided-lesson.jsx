import { useEffect, useRef, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faCheck, faCode } from '@fortawesome/free-solid-svg-icons';
import { request } from './api';
import { useApi } from './use-api';
import { ActivityInstructions } from './activity-instructions';
import { LessonIntroduction } from './lesson-introduction';
import './guided-lesson.css';
import { LessonHint } from './lesson-hint';
import Markdown from 'react-markdown';

export function GuidedLesson({ lesson, token, student, learning, draftRef, checkerRef, onProgress, onCode, onAuthError, active = 0, setActive, navigationRef, onPending }) {
  const definition = lesson.activity;
  const [refresh, setRefresh] = useState(0), [saved, setSaved] = useState(null);
  const result = useApi(student ? '/me/lessons/' + lesson.id + '/activity?refresh=' + refresh : null, token);
  const progress = saved || result.value?.data;
  const [answer, setAnswer] = useState('');
  const [feedback, setFeedback] = useState(null), [error, setError] = useState(null), [pending, setPending] = useState(false);
  const initialized = useRef(false), lock = useRef(false), controller = useRef(null), title = useRef(null), feedbackElement = useRef(null);
  const done = new Set(progress?.completed_step_ids || []);
  const step = definition.steps[active];
  const failure = error || result.error;
  const ready = !result.loading && !result.error && Boolean(learning.enrollment) && !learning.loading && !learning.error;
  useEffect(() => () => controller.current?.abort(), []);
  useEffect(() => { onPending?.(pending); }, [pending,onPending]);
  useEffect(() => { if(navigationRef)navigationRef.current={previous:()=>choose(active-1),next:()=>choose(active+1),choose}; });
  useEffect(() => {
    if (!feedback) return;
    const frame = requestAnimationFrame(() => (feedback.instruction_passed && !feedback.passed ? title.current?.querySelector('.guided-instructions li[data-current=true]') : feedbackElement.current)?.scrollIntoView({ block: 'nearest' }));
    return () => cancelAnimationFrame(frame);
  }, [feedback]);
  useEffect(() => {
    onProgress(progress || null);
    if (progress && !initialized.current) {
      initialized.current = true;
      const first = definition.steps.findIndex(item => !progress.completed_step_ids.includes(item.id));
      setActive(first < 0 ? definition.steps.length - 1 : first);
    }
  }, [progress, onProgress]);
  useEffect(() => { if (failure?.status === 401 || failure?.code === 'email_verification_required') onAuthError(failure); }, [failure, onAuthError]);
  function choose(index) {
    if (pending || index < 0 || index >= definition.steps.length || (student && definition.steps.slice(0, index).some(item => !done.has(item.id)))) return;
    setActive(index); setAnswer(''); setFeedback(null); setError(null);
    requestAnimationFrame(() => { title.current?.closest('.learning-material-scroll')?.scrollTo({ top: 0 }); title.current?.focus({ preventScroll: true }); });
  }
  async function check(htmlSnapshot, acknowledged = false) {
    if (!student || !ready || lock.current || (step.type === 'choice' && !answer)) return;
    lock.current = true; setPending(true); setError(null); setFeedback(null);
    controller.current = new AbortController();
    try {
      const response = await request('/me/lessons/' + lesson.id + '/activity/check', {
        token, method: 'POST', signal: controller.current.signal,
        body: { version: definition.version, step_id: step.id, ...(step.type === 'reading' ? { acknowledged } : step.type === 'choice' ? { option_id: answer } : { html: typeof htmlSnapshot === 'string' ? htmlSnapshot : draftRef.current?.html || '' }) },
      });
      setFeedback(response.data); setSaved(response.data.progress);
    } catch (failure) { if (failure.name !== 'AbortError') setError(failure); }
    finally { lock.current = false; setPending(false); }
  }
  useEffect(() => {
    if (!checkerRef) return;
    checkerRef.current = step.type === 'html' ? check : null;
    return () => { checkerRef.current = null; };
  });
  return <section ref={title} tabIndex={-1} className="guided-lesson" aria-label={'Aktivitas ' + lesson.title} aria-busy={pending}>
    {active === 0 && definition.introduction && <LessonIntroduction introduction={definition.introduction}/>}
    {!student && <p className="guided-notice">Pratinjau administrator. Progres aktivitas disimpan untuk akun pelajar.</p>}
    {student && !learning.enrollment && !learning.loading && <div className="guided-notice"><p>Ikuti kelas untuk mulai mengerjakan dan menyimpan progresmu.</p><button type="button" className="guided-action" disabled={learning.pending || Boolean(learning.error)} onClick={learning.save}>Ikuti kelas<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button></div>}
    {step.type==='reading' && <div className="lesson-introduction guided-reading-copy"><Markdown skipHtml>{step.explanation}</Markdown></div>}<ActivityInstructions step={step.type==='reading'?{...step,explanation:''}:step} passed={done.has(step.id)} completedInstructions={progress?.completed_instructions?.[step.id] || []}/>
    {step.type === 'choice' && <fieldset className="guided-question" disabled={pending}><legend>{step.question}</legend>{step.options.map(option => <label key={option.id} data-selected={answer === option.id}><input type="radio" name={'activity-' + lesson.id} value={option.id} checked={answer === option.id} onChange={() => { setAnswer(option.id); setFeedback(null); }} /><span>{option.text}</span></label>)}</fieldset>}
    <div className="guided-controls">{student && step.type==='reading' && <button type="button" className="guided-action" disabled={pending || !ready || done.has(step.id)} onClick={()=>check(undefined,true)}>{pending?'Menyimpan…':done.has(step.id)?'Sudah dibaca':'Sudah saya baca'}<FontAwesomeIcon icon={faCheck} aria-hidden="true"/></button>}{student && step.type === 'choice' && <button type="button" className="guided-action" disabled={pending || !ready || !answer} onClick={check}>{pending ? 'Memeriksa…' : 'Periksa jawaban'}<FontAwesomeIcon icon={faCheck} aria-hidden="true" /></button>}{step.type === 'html' && <button type="button" className="guided-editor-link" onClick={onCode}><FontAwesomeIcon icon={faCode} aria-hidden="true"/>Buka editor<FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></button>}</div>
    {step.type!=='html' && <LessonHint key={step.id} step={step}/>}
    {feedback && <div ref={feedbackElement} className={'guided-feedback ' + (feedback.passed || feedback.instruction_passed ? 'is-success' : 'is-retry')} role="status"><strong>{feedback.passed ? 'Berhasil!' : feedback.instruction_passed ? 'Benar!' : 'Coba sekali lagi'}</strong><p>{feedback.feedback}</p>{!feedback.passed && !feedback.instruction_passed && step.type === 'html' && <ul>{feedback.checks.map(check => <li key={check.id} data-passed={check.passed}><span aria-hidden="true">{check.passed ? '✓' : '○'}</span>{check.label}<span className="reader-sr-only">{check.passed ? ' Terpenuhi.' : ' Belum terpenuhi.'}</span></li>)}</ul>}</div>}
    {failure && <div className="guided-error" role="alert"><p>{Object.values(failure.fields || {}).flat()[0] || failure.message}</p><button type="button" className="guided-editor-link" disabled={pending} onClick={() => { if (failure.fields?.version) { window.location.reload(); return; } setError(null); setSaved(null); setRefresh(value => value + 1); }}>{failure.fields?.version ? 'Muat ulang lesson' : 'Muat ulang progres'}</button></div>}

  </section>;
}
