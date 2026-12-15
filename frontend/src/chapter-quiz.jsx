import { useEffect, useRef, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faArrowRight, faCheck, faClipboardQuestion, faRotateRight } from '@fortawesome/free-solid-svg-icons';
import { request } from './api';
import { useApi } from './use-api';
import './chapter-quiz.css';

function InlineText({ children }) {
  return String(children || '').split(/(`[^`]+`)/g).map((part, index) => part.startsWith('`') && part.endsWith('`') ? <code key={index}>{part.slice(1, -1)}</code> : part);
}

function readDraft(key, quiz) {
  try {
    const draft = JSON.parse(sessionStorage.getItem(key));
    if (!draft || !/^[0-9a-f-]{36}$/i.test(draft.submissionId)) return null;
    const answers = Object.fromEntries(quiz.questions.filter(question => question.options.some(option => option.id === draft.answers?.[question.id])).map(question => [question.id, draft.answers[question.id]]));
    // A sent draft must retain exactly the answers originally submitted.
    if (draft.locked && Object.keys(answers).length !== quiz.questions.length) return null;
    return { answers, submissionId: draft.submissionId, locked: Boolean(draft.locked) };
  } catch { return null; }
}

const dateLabel = value => new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));

export function ChapterQuiz({ quiz, user, token, enrollment, enrollmentLoading, joinPending, onJoin, onAuthError, available = true, onResult, requirement }) {
  const student = user?.role === 'student';
  const key = 'kekoding-quiz:' + user?.id + ':' + quiz.id;
  const [questions, setQuestions] = useState(null);
  const [answers, setAnswers] = useState({});
  const [submissionId, setSubmissionId] = useState(null);
  const [locked, setLocked] = useState(false);
  const [active, setActive] = useState(false);
  const [index, setIndex] = useState(0);
  const [pending, setPending] = useState(false);
  const [error, setError] = useState(null);
  const [result, setResult] = useState(null);
  const [page, setPage] = useState(1);
  const [refresh, setRefresh] = useState(0);
  const [viewingId, setViewingId] = useState(null);
  const [hasDraft, setHasDraft] = useState(() => { try { return Boolean(sessionStorage.getItem(key)); } catch { return false; } });
  const busy = useRef(false);
  const mounted = useRef(false);
  const questionHeading = useRef(null);
  const resultHeading = useRef(null);
  const history = useApi(student && enrollment && !active ? '/me/quiz-attempts?quiz_id=' + quiz.id + '&per_page=5&page=' + page + '&refresh=' + refresh : null, token);

  useEffect(() => { mounted.current = true; return () => { mounted.current = false; }; }, []);
  useEffect(() => { if (history.error) onAuthError(history.error); }, [history.error, onAuthError]);
  useEffect(() => {
    if (active) { questionHeading.current?.focus({ preventScroll: true }); questionHeading.current?.scrollIntoView({ block: 'start' }); }
  }, [active, index]);
  useEffect(() => {
    if (result) { resultHeading.current?.focus({ preventScroll: true }); resultHeading.current?.closest('.quiz-result-summary')?.scrollIntoView({ block: 'start' }); }
  }, [result]);

  function saveDraft(value) { try { sessionStorage.setItem(key, JSON.stringify(value)); setHasDraft(true); } catch { /* Quizzes also work when browser storage is unavailable. */ } }
  function fail(failure) { if (!mounted.current) return; setError(failure); onAuthError(failure); }

  async function start() {
    if (busy.current) return;
    busy.current = true; setPending(true); setError(null);
    try {
      const response = await request('/me/quizzes/' + quiz.id, { token });
      if (!mounted.current) return;
      if (!response.data.questions?.length) throw new Error('Soal kuis belum tersedia.');
      const draft = readDraft(key, response.data);
      const next = draft || { answers: {}, submissionId: crypto.randomUUID(), locked: false };
      setQuestions(response.data); setAnswers(next.answers); setSubmissionId(next.submissionId); setLocked(next.locked);
      setIndex(0); setResult(null); setActive(true); saveDraft(next);
    } catch (failure) { fail(failure); }
    finally { busy.current = false; if (mounted.current) setPending(false); }
  }

  function choose(questionId, optionId) {
    if (pending || locked) return;
    const next = { ...answers, [questionId]: optionId };
    setAnswers(next); saveDraft({ answers: next, submissionId, locked: false });
  }

  async function submit() {
    if (busy.current || questions.questions.some(question => !answers[question.id])) return;
    busy.current = true; setPending(true); setError(null); setLocked(true);
    saveDraft({ answers, submissionId, locked: true });
    try {
      const response = await request('/me/quizzes/' + quiz.id + '/attempts', { method: 'POST', token, body: {
        submission_id: submissionId,
        answers: questions.questions.map(question => ({ question_id: question.id, option_id: answers[question.id] })),
      } });
      if (!mounted.current) return;
      try { sessionStorage.removeItem(key); } catch { /* Optional local draft. */ }
      setHasDraft(false); setResult(response.data); setActive(false); setPage(1); setRefresh(value => value + 1);
      onResult?.(response.data);
    } catch (failure) {
      if (mounted.current && failure.status === 422) { setLocked(false); saveDraft({ answers, submissionId, locked: false }); }
      fail(failure);
    } finally { busy.current = false; if (mounted.current) setPending(false); }
  }

  async function viewAttempt(id) {
    if (busy.current) return;
    busy.current = true; setPending(true); setViewingId(id); setError(null);
    try {
      const response = await request('/me/quiz-attempts/' + id, { token });
      if (mounted.current) setResult(response.data);
    } catch (failure) { fail(failure); }
    finally { busy.current = false; if (mounted.current) { setPending(false); setViewingId(null); } }
  }

  const question = questions?.questions[index];
  const answered = questions?.questions.filter(item => Boolean(answers[item.id])).length || 0;
  return <section id={'quiz-' + quiz.id} className="chapter-quiz" aria-labelledby={'quiz-title-' + quiz.id}>
    {requirement?.best_percentage != null && <p className="quiz-note" role="status">Nilai terbaik: {requirement.best_percentage}/100 · {requirement.passed ? 'Sudah lulus' : 'Belum lulus'}</p>}
    <header className="quiz-heading"><span><FontAwesomeIcon icon={faClipboardQuestion} aria-hidden="true" />Evaluasi bab</span><h2 id={'quiz-title-' + quiz.id}>{quiz.title}</h2><p>{quiz.description}</p><ul aria-label="Ketentuan kuis"><li>{quiz.questions_count || questions?.questions.length || '—'} soal</li><li>Lulus ≥ {quiz.pass_percentage}%</li><li>Bisa diulang</li></ul></header>
    {!student ? <p className="quiz-note">Pratinjau administrator. Pengerjaan dan riwayat kuis tersedia untuk akun pelajar.</p> : !enrollment ? <div className="quiz-intro"><p>Ikuti kelas untuk mengerjakan evaluasi dan menyimpan hasilnya.</p><button className="reader-button" type="button" disabled={enrollmentLoading || joinPending} onClick={onJoin}>{joinPending ? 'Mengikuti kelas…' : 'Ikuti kelas'}</button></div> : <>
      {!active && !result && <div className="quiz-intro"><p>{available ? 'Pilih satu jawaban untuk setiap soal. Pembahasan tersedia setelah jawaban dikirim. Luluskan kuis untuk membuka lesson berikutnya.' : 'Selesaikan seluruh materi lesson untuk membuka kuis ini.'}</p><button className="reader-button" type="button" disabled={pending || !available} onClick={start}>{pending ? 'Menyiapkan soal…' : hasDraft ? 'Lanjutkan kuis' : 'Mulai kuis'}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button></div>}
      {active && question && <div className="quiz-work" aria-busy={pending}>
        <div className="quiz-question-status"><span>Soal {index + 1} dari {questions.questions.length}</span><span role="status">{answered}/{questions.questions.length} terjawab</span></div>
        <progress max={questions.questions.length} value={answered} aria-label="Jumlah soal terjawab" />
        <fieldset disabled={pending || locked}><legend ref={questionHeading} tabIndex={-1}><InlineText>{question.prompt}</InlineText></legend><div className="quiz-options">{question.options.map((option, optionIndex) => <label key={option.id} className="quiz-option" data-selected={answers[question.id] === option.id ? 'true' : undefined}><input type="radio" name={'quiz-' + quiz.id + '-question-' + question.id} value={option.id} checked={answers[question.id] === option.id} onChange={() => choose(question.id, option.id)} /><span className="quiz-option-letter" aria-hidden="true">{String.fromCharCode(65 + optionIndex)}</span><span><InlineText>{option.text}</InlineText></span></label>)}</div></fieldset>
        <nav className="quiz-question-nav" aria-label="Pilih soal">{questions.questions.map((item, i) => <button key={item.id} type="button" aria-label={'Soal ' + (i + 1) + (answers[item.id] ? ', terjawab' : ', belum dijawab')} aria-current={i === index ? 'step' : undefined} data-answered={answers[item.id] ? 'true' : undefined} disabled={pending} onClick={() => setIndex(i)}>{i + 1}{answers[item.id] && <FontAwesomeIcon icon={faCheck} aria-hidden="true" />}</button>)}</nav>
        <div className="quiz-controls"><button className="reader-button reader-button-secondary" type="button" disabled={index === 0 || pending} onClick={() => setIndex(value => value - 1)}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" />Sebelumnya</button>{index < questions.questions.length - 1 && !locked ? <button className="reader-button reader-button-secondary" type="button" disabled={pending} onClick={() => setIndex(value => value + 1)}>Berikutnya<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button> : <button className="reader-button" type="button" disabled={pending || answered !== questions.questions.length} onClick={submit}>{pending ? 'Mengirim jawaban…' : locked ? 'Periksa hasil pengiriman' : 'Kirim jawaban'}<FontAwesomeIcon icon={faCheck} aria-hidden="true" /></button>}</div>
        {answered < questions.questions.length && <p className="quiz-note">Jawab semua soal sebelum mengirim.</p>}
        {locked && !pending && <p className="quiz-note" role="status">Pengiriman belum terkonfirmasi. Periksa hasil pengiriman untuk melanjutkan; jawabanmu tetap tersimpan.</p>}
      </div>}
      {result && !active && <div className="quiz-result">
        <div className="quiz-result-summary" data-passed={result.passed ? 'true' : 'false'}><strong>{result.percentage}<small>/100</small></strong><div><h3 ref={resultHeading} tabIndex={-1}>{result.passed ? 'Bab ini kamu pahami!' : 'Mari pelajari kembali.'}</h3><p>{result.passed ? 'Lulus' : 'Belum lulus'} · {result.score} dari {result.max_score} poin</p><time dateTime={result.submitted_at}>{dateLabel(result.submitted_at)}</time></div></div>
        <div className="quiz-review-heading"><h3>Pembahasan jawaban</h3><button className="reader-button reader-button-secondary" type="button" disabled={pending} onClick={start}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true" />{pending && !viewingId ? 'Menyiapkan soal…' : hasDraft ? 'Lanjutkan kuis' : 'Ulangi kuis'}</button></div>
        <ol className="quiz-review">{result.review.map((item, i) => <li key={item.question_id} data-correct={item.earned === item.points ? 'true' : 'false'}><div className="quiz-review-status"><span>Soal {i + 1} · {item.earned === item.points ? 'Benar' : 'Belum tepat'}</span><span>{item.earned}/{item.points} poin</span></div><h4><InlineText>{item.prompt}</InlineText></h4><p><span>Jawabanmu</span><InlineText>{item.selected_option || 'Tidak dijawab'}</InlineText></p>{item.earned !== item.points && <p><span>Jawaban benar</span><InlineText>{item.correct_option}</InlineText></p>}{item.explanation && <p className="quiz-explanation"><InlineText>{item.explanation}</InlineText></p>}</li>)}</ol>
      </div>}
      {error && <div className="quiz-error" role="alert">{error.status === 404 ? 'Kuis ini belum tersedia atau akses kelas sudah berubah. Muat ulang materi untuk memperbarui.' : error.status === 422 ? error.message : 'Koneksi terputus atau permintaan belum berhasil. Silakan coba lagi.'}</div>}
      {!active && <section className="quiz-history" aria-labelledby={'quiz-history-' + quiz.id}><h3 id={'quiz-history-' + quiz.id}>Riwayat percobaan</h3>{history.loading ? <div className="quiz-history-skeleton" role="status"><span className="reader-sr-only">Mengambil riwayat kuis</span><i /><i /></div> : history.error ? <div className="quiz-history-error" role="alert"><p>Riwayat belum bisa ditampilkan.</p><button type="button" className="reader-button reader-button-secondary" onClick={() => setRefresh(value => value + 1)}>Coba lagi</button></div> : history.value?.data.length ? <><ol>{history.value.data.map(attempt => <li key={attempt.id}><div><strong>{attempt.percentage}/100</strong><span>{attempt.passed ? 'Lulus' : 'Belum lulus'}</span><time dateTime={attempt.submitted_at}>{dateLabel(attempt.submitted_at)}</time></div><button type="button" className="reader-button reader-button-secondary" disabled={pending} aria-label={'Lihat hasil ' + dateLabel(attempt.submitted_at) + ', nilai ' + attempt.percentage} onClick={() => viewAttempt(attempt.id)}>{viewingId === attempt.id ? 'Membuka…' : 'Lihat hasil'}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button></li>)}</ol>{history.value.meta.last_page > 1 && <nav className="quiz-history-pagination" aria-label="Halaman riwayat kuis"><button type="button" disabled={page <= 1 || pending} onClick={() => setPage(value => value - 1)}>Sebelumnya</button><span>{page} / {history.value.meta.last_page}</span><button type="button" disabled={page >= history.value.meta.last_page || pending} onClick={() => setPage(value => value + 1)}>Berikutnya</button></nav>}</> : <p className="quiz-note">Belum ada percobaan. Hasil kuis pertamamu akan muncul di sini.</p>}</section>}
    </>}
  </section>;
}
