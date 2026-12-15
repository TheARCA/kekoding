import { createContext, lazy, Suspense, useEffect, useRef, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faCompress, faExpand, faGlobe, faPlay, faRotateRight, faWandMagicSparkles, faXmark } from '@fortawesome/free-solid-svg-icons';
import { request } from './api';
import { previewDocument } from './playground-preview';
import { lessonEditorFiles } from './lesson-editor-files';
import './lesson-playground.css';

const LearningCodeEditor = lazy(() => import('./learning-code-editor'));

export const LessonPracticeContext = createContext(null);
const fingerprint = draft => JSON.stringify([draft.html || '', draft.css || '']);

function localDraft(key, fallback) {
  try { const local = JSON.parse(sessionStorage.getItem(key)); if (typeof local?.html === 'string' && typeof local?.css === 'string') return local; } catch {}
  return fallback;
}

export function LessonPlayground({ lesson, workspaceStep, user, token, incoming, onAuthError, draftRef, onRunPreview, onRunActivity, onExplainCode, explainButtonRef, explainPending = false, explainWait = 0, runDisabled = false, children }) {
  const files = lessonEditorFiles(lesson), cssEnabled = files.includes('css');
  const ownStarter = workspaceStep?.type === 'html' && typeof workspaceStep.starter_html === 'string';
  const initial = { html: (ownStarter ? workspaceStep.starter_html : lesson.activity?.starter_html) ?? (lesson.content?.match(/```html\s*\n([\s\S]*?)```/i)?.[1]?.trimEnd() || '<h1>Hello World!</h1>\n<p>Mulai menulis HTML di sini.</p>'), css: '' };
  const storageKey = 'kekoding-practice:' + user.id + ':' + lesson.id + (ownStarter ? ':step:' + workspaceStep.id : '');
  const [scope, setScope] = useState(storageKey);
  const [draft, setDraft] = useState(() => localDraft(storageKey, initial));
  const [tab, setTab] = useState('html');
  const [baseline, setBaseline] = useState(initial);
  const [load, setLoad] = useState(user.role === 'student' ? 'loading' : 'ready');
  const [reload, setReload] = useState(0);
  const [error, setError] = useState(null);
  const [preview, setPreview] = useState(null);
  const [replacement, setReplacement] = useState(null);
  const [fullscreen, setFullscreen] = useState(false);
  const previewElement = useRef(null);
  const resetDialog = useRef(null), resetButton = useRef(null);
  const touched = useRef(false);
  const handled = useRef(0);
  const editor = useRef(null);
  const tabs = useRef(null);
  const dirty = fingerprint(draft) !== fingerprint(baseline);
  const student = user.role === 'student';
  // Reset only workspace state before committing a new scope; keep lesson progress mounted.
  if (scope !== storageKey) {
    setScope(storageKey); setDraft(localDraft(storageKey, initial)); setBaseline(initial);
    setPreview(null); setTab('html'); setReplacement(null); setError(null);
    setLoad(student && !ownStarter ? 'loading' : 'ready'); touched.current = false;
  }
  useEffect(() => { if (!cssEnabled) setTab('html'); }, [cssEnabled]);

  useEffect(() => {
    const changed = () => setFullscreen(document.fullscreenElement === previewElement.current);
    document.addEventListener('fullscreenchange', changed);
    return () => document.removeEventListener('fullscreenchange', changed);
  }, []);

  async function toggleFullscreen() {
    try {
      if (document.fullscreenElement === previewElement.current) await document.exitFullscreen();
      else await previewElement.current?.requestFullscreen();
    } catch { setError({ message: 'Pratinjau belum bisa dibuka dalam layar penuh. Coba kembali.' }); }
  }

  useEffect(() => { if (draftRef) draftRef.current = { ...draft, activeFile: tab }; }, [draft, tab, draftRef]);

  useEffect(() => {
    if (!student) return;
    if (ownStarter) { setLoad('ready'); setError(null); return; }
    const controller = new AbortController();
    setLoad('loading');
    request('/me/playgrounds?lesson_id=' + lesson.id, { token, signal: controller.signal }).then(response => {
      if (controller.signal.aborted) return;
      const saved = response.data[0] || null;
      setBaseline(saved ? { html: saved.html || '', css: saved.css || '' } : initial);
      let hasLocal = false;
      try { hasLocal = Boolean(sessionStorage.getItem(storageKey)); } catch { }
      if (saved && !touched.current && !hasLocal) setDraft({ html: saved.html || '', css: saved.css || '' });
      setLoad('ready');
      setError(null);
    }).catch(failure => {
      if (!controller.signal.aborted) { setLoad('error'); setError(failure); if (failure.status === 401 || failure.code === 'email_verification_required') onAuthError(failure); }
    });
    return () => controller.abort();
  }, [lesson.id, token, student, reload, storageKey]);

  useEffect(() => {
    if (touched.current || fingerprint(draft) !== fingerprint(initial)) {
      try { sessionStorage.setItem(storageKey, JSON.stringify(draft)); } catch { }
    }
  }, [draft, storageKey]);

  function edit(value) { touched.current = true; setDraft(value); }
  function applyExample(example) {
    edit({ ...draft, [example.language]: example.code });
    setTab(example.language);
    setReplacement(null);
    requestAnimationFrame(() => editor.current?.focus({ preventScroll: true }));
  }
  useEffect(() => {
    if (!incoming || incoming.sequence === handled.current || load === 'loading' || !files.includes(incoming.language)) return;
    handled.current = incoming.sequence;
    if (draft[incoming.language] === incoming.code) { setTab(incoming.language); editor.current?.focus({ preventScroll: true }); return; }
    if (dirty) setReplacement(incoming); else applyExample(incoming);
  }, [incoming, load]);

  function run() {
    if (runDisabled) return;
    setPreview(previous => ({ document: previewDocument(draft.html, cssEnabled ? draft.css : ''), fingerprint: fingerprint(draft), version: (previous?.version || 0) + 1 }));
    onRunPreview?.();
    onRunActivity?.(draft.html);
  }
  function resetWorkspace() {
    edit({ ...initial });
    setTab('html'); setPreview(null); setReplacement(null);
    resetDialog.current?.close();
  }
  function explainCode() {
    const selected = editor.current?.selectedCode() || '';
    onExplainCode?.({ code: selected || draft[tab], language: tab.toUpperCase(), file: tab === 'css' ? 'style.css' : 'index.html', selected: Boolean(selected) });
  }
  const sourcePanel = <div className="playground-source">
    <div className="learning-filebar"><div ref={tabs} className="playground-tabs" role="tablist" aria-label="File latihan">{files.map(file => <button key={file} id={'practice-tab-' + file} role="tab" type="button" aria-selected={tab === file} aria-controls="practice-editor" tabIndex={tab === file ? 0 : -1} onClick={() => setTab(file)} onKeyDown={event => {
      if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) { event.preventDefault(); const next = event.key === 'Home' ? 'html' : event.key === 'End' ? files[files.length-1] : files[(files.indexOf(file) + 1) % files.length]; setTab(next); tabs.current?.querySelector('#practice-tab-' + next)?.focus(); }
    }}>{file === 'html' ? 'index.html' : 'style.css'}</button>)}</div></div>
    <div id="practice-editor" role="tabpanel" aria-labelledby={'practice-tab-' + tab}><Suspense fallback={<p className="learning-editor-loading" role="status">Menyiapkan editor…</p>}><LearningCodeEditor value={draft[tab]} language={tab} onChange={value => edit({ ...draft, [tab]: value })} onRun={run} editorRef={editor} wrap /></Suspense></div>
    <div className="playground-actions"><button type="button" className="playground-run" disabled={runDisabled} onClick={run}><FontAwesomeIcon icon={faPlay} aria-hidden="true" />Jalankan</button><button ref={resetButton} type="button" className="playground-control playground-reset" aria-label="Reset latihan" title="Reset latihan" onClick={()=>resetDialog.current?.showModal()}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true"/></button>{student && onExplainCode && <button ref={explainButtonRef} type="button" className="playground-control playground-explain" disabled={explainPending || explainWait > 0 || !draft[tab]?.trim()} title="Jelaskan kode yang dipilih atau seluruh tab aktif menggunakan Gemini" onClick={explainCode}><FontAwesomeIcon icon={faWandMagicSparkles} aria-hidden="true"/>{explainPending ? 'Menjelaskan…' : explainWait > 60 ? 'AI tersedia nanti' : explainWait ? 'AI dalam ' + explainWait + ' dtk' : 'Jelaskan kode'}</button>}</div>
    <dialog ref={resetDialog} className="playground-reset-dialog" aria-labelledby="reset-workspace-title" aria-describedby="reset-workspace-description" onClose={()=>resetButton.current?.focus({preventScroll:true})}>
      <header><h2 id="reset-workspace-title">Reset latihan?</h2><button type="button" className="reset-dialog-close" aria-label="Tutup konfirmasi reset" onClick={()=>resetDialog.current?.close()}><FontAwesomeIcon icon={faXmark} aria-hidden="true"/></button></header>
      <p id="reset-workspace-description">Kode akan kembali ke kode awal {ownStarter ? 'langkah ini' : 'lesson'} dan hasil pratinjau dikosongkan. Progres belajar tetap tersimpan.</p>
      <footer><button type="button" className="playground-control" autoFocus onClick={()=>resetDialog.current?.close()}>Batal</button><button type="button" className="playground-run" onClick={resetWorkspace}>Reset</button></footer>
    </dialog>
    <span id="learning-editor-help" className="reader-sr-only">Tab untuk indentasi. Shift+Tab untuk mengurangi indentasi. Escape lalu Tab untuk keluar dari editor. Ctrl+Enter menjalankan pratinjau.</span>
  </div>;
  const resultPanel = <div ref={previewElement} className="playground-result"><div className="playground-result-heading preview-browser-bar"><div className="preview-address" aria-label="Alamat pratinjau"><FontAwesomeIcon icon={faGlobe} aria-hidden="true"/><code>/index.html</code></div><button type="button" className="preview-browser-control" aria-label="Muat ulang pratinjau" title="Muat ulang pratinjau" disabled={!preview} onClick={()=>setPreview(current=>current ? {...current,version:current.version+1} : current)}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true"/></button>{document.fullscreenEnabled && <button type="button" className="preview-browser-control" aria-label={fullscreen ? 'Keluar layar penuh' : 'Layar penuh pratinjau'} title={fullscreen ? 'Keluar layar penuh' : 'Layar penuh pratinjau'} onClick={toggleFullscreen}><FontAwesomeIcon icon={fullscreen ? faCompress : faExpand} aria-hidden="true"/></button>}<span className="reader-sr-only" role="status">{preview ? preview.fingerprint === fingerprint(draft) ? 'Pratinjau terbaru' : 'Ada perubahan · jalankan lagi' : 'Belum dijalankan'}</span></div>{preview ? <iframe key={preview.version} title="Hasil latihan HTML dan CSS" sandbox="" referrerPolicy="no-referrer" allow="camera 'none'; microphone 'none'; geolocation 'none'" srcDoc={preview.document} /> : <div className="playground-empty"><FontAwesomeIcon icon={faPlay} aria-hidden="true" /><h3>Lihat hasil kodemu di sini</h3><p>Ubah kode, lalu tekan Jalankan.</p></div>}</div>;
  const feedback = <>
    {replacement && <div className="playground-notice"><p>Ada perubahan yang belum disimpan. Ganti kode {replacement.language.toUpperCase()} dengan contoh ini?</p><div><button type="button" className="playground-control" onClick={() => applyExample(replacement)}>Ganti kode</button><button type="button" className="playground-control" onClick={() => setReplacement(null)}>Batal</button></div></div>}
    {error && <div className="playground-notice" role="alert"><p>{error.message || 'Latihan belum bisa dimuat.'}</p>{load === 'error' && <button type="button" className="playground-control" onClick={() => setReload(value => value + 1)}>Coba muat latihan</button>}</div>}
  </>;
  return children ? children({ source: sourcePanel, result: resultPanel, feedback }) : <section className="lesson-playground"><h2>Latihan di web</h2>{feedback}<div className="playground-grid">{sourcePanel}{resultPanel}</div></section>;
}
