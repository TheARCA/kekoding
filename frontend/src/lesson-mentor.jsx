import { useEffect, useRef, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowUp, faBookOpen, faCode, faLightbulb, faRotateRight, faTrashCan, faXmark } from '@fortawesome/free-solid-svg-icons';
import { ApiError, request } from './api';
import { useAiAvailability } from './ai-quota';
import { useApi } from './use-api';
import './lesson-mentor.css';

const modes = [
  { id: 'lesson', label: 'Materi', icon: faBookOpen },
  { id: 'code', label: 'Kode', icon: faCode },
  { id: 'hint', label: 'Petunjuk', icon: faLightbulb },
];
const taskNames = { 'lesson-question': 'Tanya materi', 'lesson-summary': 'Ringkasan materi', 'explain-code': 'Penjelasan kode', 'lesson-hint': 'Petunjuk latihan', 'explain-error':'Penjelasan error', 'code-review':'Tinjauan kode' };

function Text({ children }) {
  return String(children || '').split(/(`[^`]+`)/g).map((part, index) => part.startsWith('`') && part.endsWith('`') ? <code key={index}>{part.slice(1, -1)}</code> : part);
}

function Answer({ task, value }) {
  if (task === 'lesson-hint') return <><p><Text>{value.hint}</Text></p><div className="mentor-next-step"><strong>Coba langkah ini</strong><p><Text>{value.next_step}</Text></p></div></>;
  return <>
    <p><Text>{value.explanation || value.summary}</Text></p>
    {value.possible_causes && <ul>{value.possible_causes.map((point,index)=><li key={index}><Text>{point}</Text></li>)}</ul>}
    {value.next_steps && <ol>{value.next_steps.map((point,index)=><li key={index}><Text>{point}</Text></li>)}</ol>}
    {value.findings && <>{!value.findings.length&&<p>Tidak ada temuan pada tinjauan ini. Tetap jalankan dan uji kodemu.</p>}<ul>{value.findings.map((item,index)=><li key={index}><strong><Text>{item.issue}</Text></strong><p><Text>{item.suggestion}</Text></p></li>)}</ul></>}
    {value.key_points && <ul>{value.key_points.map((point, index) => <li key={index}><Text>{point}</Text></li>)}</ul>}
    {value.steps && <ol>{value.steps.map((step, index) => <li key={index}><Text>{step}</Text></li>)}</ol>}
    {value.check_question && <div className="mentor-next-step"><strong>Cek pemahamanmu</strong><p><Text>{value.check_question}</Text></p></div>}
  </>;
}

function validAnswer(task, data) {
  const list = value => Array.isArray(value) && value.length > 0 && value.every(item => typeof item === 'string');
  if (!data || typeof data !== 'object') return false;
  if (task === 'explain-error') return typeof data.explanation === 'string' && list(data.possible_causes) && list(data.next_steps);
  if (task === 'code-review') return typeof data.summary === 'string' && Array.isArray(data.findings) && data.findings.every(item=>typeof item.issue==='string'&&typeof item.suggestion==='string');
  if (task === 'lesson-hint') return typeof data.hint === 'string' && typeof data.next_step === 'string';
  if (task === 'lesson-question') return typeof data.explanation === 'string' && list(data.steps) && typeof data.check_question === 'string';
  return typeof data.summary === 'string' && list(task === 'lesson-summary' ? data.key_points : data.steps);
}

function retrySeconds(header) {
  if (header && /^\d+$/.test(header)) return Math.min(Number(header), 86400);
  const date = Date.parse(header);
  return Number.isFinite(date) ? Math.max(1, Math.ceil((date - Date.now()) / 1000)) : 60;
}

export function LessonMentor({ lesson, token, draftRef, incoming, onAuthError, onOpenChange, onPendingChange, embedded = false, active = false, onClose }) {
  const [open, setOpen] = useState(false);
  const [mode, setMode] = useState('lesson');
  const [codeTask,setCodeTask] = useState('explain-code'), [errorText,setErrorText] = useState('');
  const availability=useAiAvailability(), limits=useApi('/me/ai-limits',token);
  const [drafts, setDrafts] = useState({ lesson: '', code: '', hint: '' });
  const [attachment, setAttachment] = useState(null);
  const [entries, setEntries] = useState([]);
  const [pending, setPending] = useState(false);
  const [localError, setLocalError] = useState('');
  const [cooldownUntil, setCooldownUntil] = useState(0);
  const [now, setNow] = useState(Date.now());
  const launcher = useRef(null);
  const panel = useRef(null);
  const prompt = useRef(null);
  const transcript = useRef(null);
  const composer = useRef(null);
  const lastEntry = useRef(null);
  const controller = useRef(null);
  const lock = useRef(false);
  const sequence = useRef(0);
  const handled = useRef(0);
  const remaining = Math.max(0, Math.ceil((cooldownUntil - now) / 1000));
  const maxPrompt = mode === 'hint' ? 1000 : 1500;
  const codeTooLong = attachment && Array.from(attachment.code).length > 12000;
  const waitSeconds = Math.max(remaining,availability.remaining);
  const blocked = pending || waitSeconds > 0 || availability.active;

  useEffect(() => () => controller.current?.abort(), []);
  useEffect(() => { onPendingChange?.(pending); }, [pending, onPendingChange]);
  useEffect(() => { if (embedded) setOpen(active); }, [embedded, active]);
  useEffect(() => {
    if (cooldownUntil <= Date.now()) return;
    const timer = setInterval(() => { const time = Date.now(); setNow(time); if (time >= cooldownUntil) clearInterval(timer); }, 1000);
    return () => clearInterval(timer);
  }, [cooldownUntil]);
  useEffect(() => {
    if (!open) return;
    const inline = window.matchMedia('(max-width: 1279px)');
    const reveal = () => { if (!embedded && inline.matches) panel.current?.scrollIntoView({ block: 'start' }); };
    const frame = requestAnimationFrame(() => { reveal(); if (!embedded) prompt.current?.focus({ preventScroll: true }); });
    inline.addEventListener('change', reveal);
    function escape(event) { if (event.key === 'Escape' && !document.querySelector('dialog[open]')) { event.preventDefault(); close(); } }
    document.addEventListener('keydown', escape);
    return () => { cancelAnimationFrame(frame); document.removeEventListener('keydown', escape); inline.removeEventListener('change', reveal); };
  }, [open, embedded]);
  useEffect(() => { onOpenChange?.(open); }, [open, onOpenChange]);
  useEffect(() => {
    if (transcript.current && lastEntry.current) transcript.current.scrollTop = lastEntry.current.offsetTop;
  }, [entries, open]);
  useEffect(() => { if (!pending && composer.current) composer.current.scrollTop = 0; }, [pending, mode]);
  useEffect(() => {
    if (!incoming || incoming.sequence === handled.current) return;
    setOpen(true);
    if (pending) return;
    handled.current = incoming.sequence;
    setMode('code'); setCodeTask('explain-code'); setAttachment(incoming.attachment); setLocalError('');
    if (incoming.autoSend && incoming.attachment?.code.trim() && Array.from(incoming.attachment.code).length <= 12000) {
      const { code, language, file, selected } = incoming.attachment;
      send('explain-code', { lesson_id: lesson.id, language, code }, selected ? 'Jelaskan bagian kode yang dipilih dari ' + file + '.' : 'Jelaskan kode ' + file + ' ini.');
    }
  }, [incoming, pending]);

  function close() { setOpen(false); if (embedded) onClose?.(); else requestAnimationFrame(() => launcher.current?.focus({ preventScroll: true })); }
  function attachEditor() {
    const draft = draftRef.current;
    const file = draft?.activeFile || 'html';
    if (!draft || !draft[file]?.trim()) { setLocalError('Tab editor yang aktif belum berisi kode.'); return; }
    setAttachment({ code: draft[file], language: file.toUpperCase(), file: file === 'css' ? 'style.css' : 'index.html' });
    setLocalError('');
  }

  async function send(task, body, label, retryId) {
    if (lock.current || Date.now() < cooldownUntil) return;
    lock.current = true; setPending(true); setLocalError('');
    const id = retryId || ++sequence.current;
    const entry = { id, task, body, question: label, state: 'pending' };
    setEntries(previous => retryId ? previous.map(item => item.id === retryId ? entry : item) : [...previous.slice(-3), entry]);
    const operation = new AbortController(); controller.current = operation;
    try {
      const response = await request('/me/ai/' + task, { method: 'POST', token, body, signal: operation.signal });
      if (operation.signal.aborted) return;
      if (!validAnswer(task, response.data)) throw new ApiError(502);
      setEntries(previous => previous.map(item => item.id === id ? { ...entry, state: 'success', value: response.data } : item));
    } catch (error) {
      if (operation.signal.aborted) return;
      if (error.status === 401 || error.code === 'email_verification_required') onAuthError(error);
      if (error.status === 429) { const time = Date.now(); setNow(time); setCooldownUntil(time + retrySeconds(error.retryAfter) * 1000); }
      setEntries(previous => previous.map(item => item.id === id ? { ...entry, state: 'error', error } : item));
    } finally {
      lock.current = false;
      if (!operation.signal.aborted) setPending(false);
    }
  }

  function submit(event) {
    event.preventDefault();
    const question = drafts[mode].trim();
    if (blocked || (mode !== 'code' && !question)) return;
    if (mode !== 'lesson' && codeTooLong) { setLocalError('Pilih cuplikan kode maksimal 12.000 karakter sebelum mengirim.'); return; }
    if (mode === 'code') {
      if (codeTask==='explain-error'&&!errorText.trim()) { setLocalError('Tulis pesan error yang ingin dijelaskan.'); return; }
      if (codeTask!=='explain-error'&&!attachment?.code.trim()) { setLocalError('Ambil kode dari editor atau tulis cuplikan kode terlebih dahulu.'); return; }
      send(codeTask, { lesson_id: lesson.id, ...(attachment?.code.trim()?{language:attachment.language,code:attachment.code}:{}), ...(codeTask==='explain-error'?{error:errorText.trim()}:{}), ...(codeTask==='explain-code'&&question ? { question } : {}) }, codeTask==='explain-error'?errorText.trim():codeTask==='code-review'?'Tinjau kode '+attachment.file+'.':question || 'Jelaskan kode ' + attachment.file + ' ini.');
    } else if (mode === 'hint') {
      send('lesson-hint', { lesson_id: lesson.id, difficulty: question, ...(attachment?.code.trim() ? { attempt: attachment.code, language: attachment.language } : {}) }, question);
    } else send('lesson-question', { lesson_id: lesson.id, question }, question);
  }

  const errorMessage = error => error.status === 429 ? 'Batas penggunaan AI sedang tercapai. Tunggu sebelum mencoba kembali.'
    : error.status === 404 ? 'Materi ini sudah tidak tersedia. Muat ulang lesson untuk memperbarui.'
      : error.status === 422 ? Object.values(error.fields || {}).flat()[0] || 'Periksa pertanyaan dan panjang cuplikan kode.'
        : error.status === 502 ? 'Jawaban AI belum dapat digunakan. Kamu bisa mencoba lagi.'
          : 'AI belum bisa dihubungi. Materi dan latihan tetap dapat digunakan.';

  return <div className="lesson-mentor">
    {!embedded && <button ref={launcher} className="mentor-launcher" type="button" aria-expanded={open} aria-controls="lesson-mentor-panel" onClick={() => open ? close() : setOpen(true)}><FontAwesomeIcon icon={faLightbulb} aria-hidden="true" />AI Mentor{pending && <span className="mentor-pending-dot" aria-label="Sedang menyiapkan jawaban" />}</button>}
    {open && <aside ref={panel} id="lesson-mentor-panel" className="mentor-panel" role={embedded ? 'region' : 'dialog'} aria-modal={embedded ? undefined : 'false'} aria-labelledby="mentor-title" aria-describedby="mentor-context">
      <header className="mentor-header"><div><h2 id="mentor-title"><FontAwesomeIcon icon={faLightbulb} aria-hidden="true" />AI Mentor</h2><p id="mentor-context">{lesson.title}</p></div><button className="mentor-icon-button" type="button" aria-label="Tutup AI Mentor" onClick={close}><FontAwesomeIcon icon={faXmark} aria-hidden="true" /></button></header>
      <div className="mentor-modes" role="tablist" aria-label="Jenis bantuan AI">{modes.map(item => <button key={item.id} id={'mentor-tab-' + item.id} role="tab" type="button" aria-selected={mode === item.id} aria-controls="mentor-composer" tabIndex={mode === item.id ? 0 : -1} disabled={pending} onClick={() => { setMode(item.id); setLocalError(''); }} onKeyDown={event => {
        if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) { event.preventDefault(); const index = modes.findIndex(value => value.id === item.id); const target = event.key === 'Home' ? modes[0] : event.key === 'End' ? modes.at(-1) : modes[(index + (event.key === 'ArrowRight' ? 1 : 2)) % modes.length]; setMode(target.id); document.getElementById('mentor-tab-' + target.id)?.focus(); }
      }}><FontAwesomeIcon icon={item.icon} aria-hidden="true" />{item.label}</button>)}</div>
      <div ref={transcript} className="mentor-messages" aria-label="Jawaban AI pada lesson ini">
        {!entries.length && <div className="mentor-welcome"><FontAwesomeIcon icon={faLightbulb} aria-hidden="true" /><h3>Bagian mana yang bikin bingung?</h3><p>Tanyakan konsep, jelaskan kode yang sedang kamu tulis, atau minta satu petunjuk latihan.</p><button className="mentor-secondary" type="button" disabled={blocked} onClick={() => send('lesson-summary', { lesson_id: lesson.id }, 'Ringkas inti materi ini.')}>Ringkas inti materi<FontAwesomeIcon icon={faArrowUp} aria-hidden="true" /></button></div>}
        {entries.map((entry, index) => <section ref={index === entries.length - 1 ? lastEntry : null} className="mentor-entry" key={entry.id} aria-label={taskNames[entry.task]}><div className="mentor-question"><small>{taskNames[entry.task]}</small><p>{entry.question}</p>{entry.body.code || entry.body.attempt ? <span>Dengan cuplikan {entry.body.language}</span> : null}</div><div className="mentor-answer">{entry.state === 'pending' ? <p className="mentor-working" role="status"><i /><i /><i /><span>Menyiapkan penjelasan…</span></p> : entry.state === 'success' ? <Answer task={entry.task} value={entry.value} /> : <div className="mentor-failure" role="alert"><p>{errorMessage(entry.error)}</p>{entry.error.status !== 404 && <button type="button" className="mentor-secondary" disabled={blocked} onClick={() => send(entry.task, entry.body, entry.question, entry.id)}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true" />{remaining ? 'Coba lagi dalam ' + remaining + ' dtk' : 'Coba lagi'}</button>}</div>}</div></section>)}
      </div>
      <form ref={composer} id="mentor-composer" className="mentor-composer" role="tabpanel" aria-labelledby={'mentor-tab-' + mode} onSubmit={submit}>
        {mode === 'code' && <><label htmlFor="mentor-code-task">Jenis bantuan kode</label><select id="mentor-code-task" value={codeTask} disabled={pending} onChange={event=>{setCodeTask(event.target.value);setLocalError('');}}><option value="explain-code">Jelaskan kode</option><option value="explain-error">Jelaskan error</option><option value="code-review">Tinjau kode</option></select>{codeTask==='explain-error' && <><label htmlFor="mentor-error">Pesan error</label><textarea id="mentor-error" rows={3} maxLength={4000} value={errorText} disabled={pending} onChange={event=>setErrorText(event.target.value)}/></>}</>}{(mode !== 'code' || codeTask === 'explain-code') && <><label htmlFor="mentor-prompt">{mode === 'hint' ? 'Apa yang sudah dicoba dan masih sulit?' : mode === 'code' ? 'Bagian yang ingin dijelaskan (opsional)' : 'Pertanyaan tentang materi'}</label>
        <textarea ref={prompt} id="mentor-prompt" rows={2} maxLength={maxPrompt} value={drafts[mode]} disabled={pending} onChange={event => setDrafts(previous => ({ ...previous, [mode]: event.target.value }))} placeholder={mode === 'hint' ? 'Contoh: tautanku belum menuju bagian yang tepat…' : mode === 'code' ? 'Contoh: apa fungsi atribut id pada kode ini?' : 'Contoh: apa beda head dan body?'} />
        </>}{mode !== 'lesson' && <div className="mentor-attachment"><div className="mentor-attachment-actions"><button className="mentor-secondary" type="button" disabled={pending} onClick={attachEditor}><FontAwesomeIcon icon={faCode} aria-hidden="true" />{attachment ? 'Ambil kode terbaru' : 'Ambil kode editor'}</button>{attachment && <button className="mentor-icon-button" type="button" disabled={pending} aria-label="Lepas cuplikan kode" onClick={() => setAttachment(null)}><FontAwesomeIcon icon={faXmark} aria-hidden="true" /></button>}</div>{attachment ? <details className="mentor-code-details" open={codeTooLong || undefined}><summary>{attachment.file}<span>{Array.from(attachment.code).length.toLocaleString('id-ID')} karakter · Lihat kode</span></summary><label htmlFor="mentor-code">Cuplikan {attachment.file}</label><textarea id="mentor-code" className="mentor-code" rows={3} value={attachment.code} maxLength={12000} disabled={pending} onChange={event => setAttachment(previous => ({ ...previous, code: event.target.value }))} /><p className="mentor-attachment-note">Perubahan cuplikan hanya untuk pertanyaan ini.</p>{codeTooLong && <p className="mentor-validation" role="alert">Kode terlalu panjang. Pilih cuplikan maksimal 12.000 karakter.</p>}</details> : <p className="mentor-attachment-note">{mode === 'code' ? 'Ambil kode dari tab HTML atau CSS yang aktif di editor.' : 'Boleh lampirkan kode yang sudah kamu coba.'}</p>}</div>}
        {localError && <p className="mentor-validation" role="alert">{localError}</p>}
        <div className="mentor-send-row"><span>{drafts[mode].length}/{maxPrompt}</span><button className="mentor-send" type="submit" disabled={blocked || (mode !== 'code' && !drafts[mode].trim()) || (mode === 'code' && codeTask !== 'explain-error' && !attachment?.code.trim()) || (mode === 'code' && codeTask === 'explain-error' && !errorText.trim()) || (mode !== 'lesson' && codeTooLong)}>{pending ? 'Menjawab…' : waitSeconds ? 'Tunggu ' + waitSeconds + ' dtk' : mode === 'code' ? (codeTask === 'explain-error' ? 'Jelaskan error' : codeTask === 'code-review' ? 'Tinjau kode' : 'Jelaskan kode') : mode === 'hint' ? 'Minta petunjuk' : 'Kirim pertanyaan'}<FontAwesomeIcon icon={faArrowUp} aria-hidden="true" /></button></div>
        {limits.value && <p className="mentor-disclosure">Maks. {limits.value.data.per_day} permintaan/hari, jeda {limits.value.data.cooldown_seconds} detik.</p>}<p className="mentor-disclosure">{mode === 'lesson' ? 'Materi dan pertanyaan dikirim ke Gemini saat kamu meminta bantuan.' : 'Cuplikan yang dilampirkan dikirim ke Gemini saat kamu meminta bantuan.'} Periksa penjelasannya lewat latihanmu.</p>
      </form>
      <footer className="mentor-footer"><span>Jawaban terbaru · {entries.length}</span><button type="button" disabled={pending || !entries.length} onClick={() => setEntries([])}><FontAwesomeIcon icon={faTrashCan} aria-hidden="true" />Hapus jawaban</button></footer>
      <span className="reader-sr-only" role="status">{entries.at(-1)?.state === 'success' ? 'Jawaban AI tersedia.' : ''}</span>
    </aside>}
  </div>;
}
