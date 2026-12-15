import { createContext, useContext, useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faArrowRight, faRotateRight, faXmark } from '@fortawesome/free-solid-svg-icons';
import { request } from './api';
import { useApi } from './use-api';
import { NotFound, PageMeta } from './components';

export const StudioContext = createContext(null);
export const useStudio = () => useContext(StudioContext);
export const draftKey = (user, path) => 'kekoding-studio-draft:' + user.id + ':' + path;
export function clearDraft(user, path) { try { sessionStorage.removeItem(draftKey(user, path)); } catch { /* Storage is optional. */ } }

export function useStudioApi(path) {
  const { token, revision, authError } = useStudio();
  const result = useApi(path ? path + (path.includes('?') ? '&' : '?') + 'studio_rev=' + revision : null, token);
  const previous=useRef(null);
  if(result.value) previous.current={path,result};
  useEffect(() => { if (result.error) authError(result.error); }, [result.error, authError]);
  return result.loading && previous.current?.path===path ? {...previous.current.result,refreshing:true} : result;
}

export function useStudioWrite() {
  const { token, authError } = useStudio();
  const [busy, setBusy] = useState(false), [error, setError] = useState(null);
  const operation = useRef(null), locked = useRef(false);
  useEffect(() => () => operation.current?.abort(), []);
  async function run(path, options, success) {
    if (locked.current) return;
    locked.current = true; setBusy(true); setError(null);
    const controller = new AbortController(); operation.current = controller;
    try {
      const result = await request(path, { ...options, token, signal: controller.signal });
      if (!controller.signal.aborted) await success?.(result);
    } catch (failure) {
      if (!controller.signal.aborted) { setError(failure); authError(failure); }
    } finally { locked.current = false; if (!controller.signal.aborted) setBusy(false); }
  }
  return { busy, error, run, clear: () => setError(null) };
}

export function Problem({ error, retry }) {
  if (!error) return null;
  const message = error.status === 403 ? 'Akun ini tidak memiliki izin untuk tindakan ini.' : error.status === 404 ? 'Data sudah tidak tersedia.' : error.status === 409 ? 'Data masih digunakan atau bertentangan dengan relasi/riwayat belajar.' : error.message || 'Permintaan belum berhasil.';
  return <div className="studio-problem" role="alert"><p>{message}</p>{Object.keys(error.fields || {}).length > 0 && <ul>{Object.entries(error.fields).map(([field, messages]) => <li key={field}>{messages.join(' ')}</li>)}</ul>}{retry && <button type="button" className="studio-button secondary" onClick={retry}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true" />Coba lagi</button>}</div>;
}

export function Load({ result, children }) {
  const { refresh } = useStudio();
  if (result.loading) return <div className="studio-loading" role="status"><span>Menyiapkan data</span><i /><i /><i /></div>;
  if (result.error?.status === 404) return <NotFound />;
  if (result.error) return <Problem error={result.error} retry={refresh} />;
  return result.value ? children(result.value) : null;
}

export function Status({ value }) { return <span className="studio-status" data-published={value === 'published'}><i />{value === 'published' ? 'Terbit' : 'Draft'}</span>; }
export function Heading({ title, text, back, action }) {
  return <><PageMeta title={title + ' | Kekoding Studio'} seo={{ robots: 'noindex,nofollow' }} /><div className="studio-breadcrumb">{back && <Link to={back.to}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" />{back.label}</Link>}</div><header className="studio-page-heading"><div><h1 tabIndex={-1}>{title}</h1>{text && <p>{text}</p>}</div>{action}</header></>;
}
export function Pager({ meta, page, setPage }) {
  useEffect(() => { if (meta && page > meta.last_page) setPage(Math.max(1, meta.last_page)); }, [meta?.last_page, page]);
  if (!meta || meta.last_page <= 1) return null;
  return <nav className="studio-pager" aria-label="Halaman daftar"><button className="studio-button secondary" type="button" disabled={page <= 1} onClick={() => setPage(page - 1)}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" />Sebelumnya</button><span>{meta.current_page} / {meta.last_page}</span><button className="studio-button secondary" type="button" disabled={page >= meta.last_page} onClick={() => setPage(page + 1)}>Berikutnya<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button></nav>;
}

export function useOptions(path) {
  const { token, revision, authError } = useStudio();
  const [state, setState] = useState({ loading: true });
  useEffect(() => {
    if (!path) { setState({ rows: [] }); return undefined; }
    const controller = new AbortController(); setState({ loading: true });
    (async () => {
      const rows = []; let page = 1, last = 1;
      do { const response = await request(path + '?per_page=50&page=' + page, { token, signal: controller.signal }); rows.push(...response.data); last = response.meta.last_page; page++; } while (page <= last && !controller.signal.aborted);
      if (!controller.signal.aborted) setState({ rows });
    })().catch(error => { if (!controller.signal.aborted) { setState({ error }); authError(error); } });
    return () => controller.abort();
  }, [path, token, revision, authError]);
  return state;
}

export function DeleteDialog({ target, close }) {
  const dialog = useRef(null), [typed, setTyped] = useState('');
  const write = useStudioWrite(), { user, refresh, notice } = useStudio();
  useEffect(() => { if (target) { setTyped(''); write.clear(); dialog.current?.showModal(); } }, [target]);
  return <dialog ref={dialog} className="studio-dialog" aria-labelledby="studio-delete-title" onCancel={event => { if (write.busy) event.preventDefault(); }} onClose={close}>
    {target && <form onSubmit={event => { event.preventDefault(); if (typed !== target.title) return; write.run(target.path, { method: 'DELETE' }, () => { clearDraft(user, target.path); dialog.current.close(); refresh(); notice('Data berhasil dihapus.'); target.done?.(); }); }}>
      <header><h2 id="studio-delete-title">Hapus {target.label}?</h2><button className="studio-icon" type="button" aria-label="Tutup konfirmasi" disabled={write.busy} onClick={() => dialog.current.close()}><FontAwesomeIcon icon={faXmark} /></button></header>
      <p><strong>{target.title}</strong></p><p>Data yang dihapus tidak dapat dipulihkan dari Studio. Penghapusan dapat ditolak jika masih terkait dengan konten atau riwayat belajar.</p>
      <label htmlFor="studio-delete-confirm">Ketik nama di atas untuk menghapus</label><input id="studio-delete-confirm" autoComplete="off" value={typed} onChange={event => setTyped(event.target.value)} disabled={write.busy} />
      <Problem error={write.error} /><footer><button autoFocus type="button" className="studio-button secondary" disabled={write.busy} onClick={() => dialog.current.close()}>Batal</button><button className="studio-button danger" type="submit" disabled={write.busy || typed !== target.title}>{write.busy ? 'Menghapus…' : 'Hapus permanen'}</button></footer>
    </form>}
  </dialog>;
}
