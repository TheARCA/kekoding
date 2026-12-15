import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, Navigate, useLocation, useSearchParams } from 'react-router-dom';
import Markdown from 'react-markdown';
import { request } from './api';
import { useSession } from './session';
import { PageMeta } from './components';
import { MarkdownCodeExample } from './lesson-code-example';
import './library.css';

export const libraryLinks = [['/roadmaps','Jalur belajar'],['/challenges','Tantangan'],['/resources','Sumber belajar'],['/cheatsheets','Ringkasan'],['/glossary','Glosarium']];
export function LibraryFrame({ title, description, children, seo, action, publicPage = false }) {
  const user = useSession(state => state.user);
  return <div className="library-page"><PageMeta title={title + ' | Kekoding'} seo={{...seo,robots:publicPage?(seo?.robots||'index,follow'):'noindex,nofollow'}}/><nav className="library-nav" aria-label="Koleksi belajar">{libraryLinks.map(([to,label]) => <NavLink key={to} to={to}>{label}</NavLink>)}{user?.role === 'student' && [['/bookmarks','Bookmark'],['/notes','Catatan'],['/playgrounds','Playground'],['/submissions','Riwayat kode']].map(([to,label]) => <NavLink key={to} to={to}>{label}</NavLink>)}</nav><header className="library-heading"><div><h1>{title}</h1>{description && <p>{description}</p>}</div>{action}</header>{children}</div>;
}
export function Failure({ error }) {
  const location = useLocation();
  if (!error) return null;
  if (error.status === 401) return <Navigate to="/login" replace state={{ from: location.pathname + location.search }}/>;
  if (error.code === 'email_verification_required') return <Navigate to="/verify-email" replace state={{ from: location.pathname + location.search }}/>;
  return <p className="library-message" role="alert">{Object.values(error.fields || {}).flat()[0] || error.message}</p>;
}
export function Loading({ result, children }) {
  if (result.loading) return <p className="library-message" role="status">Memuat data…</p>;
  if (result.error) return <Failure error={result.error}/>;
  return result.value ? children(result.value) : null;
}
export function Empty({ children }) { return <p className="library-empty">{children || 'Belum ada data.'}</p>; }
export function Pager({ meta, page, onChange }) {
  useEffect(()=>{if(meta&&page>meta.last_page)onChange(Math.max(1,meta.last_page));},[meta?.last_page,page]);
  return meta?.last_page > 1 && <nav className="library-pager" aria-label="Halaman hasil"><button className="library-button" disabled={page <= 1} onClick={() => onChange(page - 1)}>Sebelumnya</button><span>{page} / {meta.last_page}</span><button className="library-button" disabled={page >= meta.last_page} onClick={() => onChange(page + 1)}>Berikutnya</button></nav>;
}
export function usePageQuery() {
  const [params,setParams] = useSearchParams();
  const page = Math.max(1, Number(params.get('page')) || 1), q = params.get('q') || '';
  function update(values) { setParams(previous => { const next = new URLSearchParams(previous); Object.entries(values).forEach(([key,value]) => value ? next.set(key,String(value)) : next.delete(key)); return next; }); }
  return { params, page, q, update, query: params.toString() };
}
export function SearchForm({ q, onSearch, placeholder = 'Cari judul…', children }) {
  const [draft,setDraft] = useState(q);
  useEffect(() => setDraft(q), [q]);
  return <form className="library-search" role="search" onSubmit={event => { event.preventDefault(); onSearch(draft.trim()); }}><label className="reader-sr-only" htmlFor="library-search">Cari</label><input id="library-search" type="search" maxLength={150} value={draft} onChange={event => setDraft(event.target.value)} placeholder={placeholder}/>{children}<button className="library-button" type="submit">Cari</button></form>;
}
export function useWrite() {
  const token = useSession(state => state.token), lock = useRef(false), controller = useRef(null);
  const [pending,setPending] = useState(false), [error,setError] = useState(null);
  useEffect(() => () => controller.current?.abort(), []);
  async function run(path, options = {}, done) {
    if (lock.current) return;
    lock.current = true; setPending(true); setError(null);
    const operation = new AbortController(); controller.current = operation;
    try { const value = await request(path, { ...options, token, signal: operation.signal }); if (!operation.signal.aborted) { await done?.(value); return value; } }
    catch (failure) { if (!operation.signal.aborted) setError(failure); }
    finally { lock.current = false; if (!operation.signal.aborted) setPending(false); }
  }
  return { run, pending, error, clear: () => setError(null) };
}
export function Field({ label, value, onChange, multiline, code, ...props }) { return <label className={'library-field' + (code ? ' is-code' : '')}><span>{label}</span>{multiline ? <textarea aria-label={label} value={value} onChange={event => onChange(event.target.value)} {...props}/> : <input aria-label={label} value={value} onChange={event => onChange(event.target.value)} {...props}/>}</label>; }
export function ReadMarkdown({ children }) { return <div className="library-markdown"><Markdown skipHtml components={{ pre:MarkdownCodeExample, a: ({href,children}) => <a href={href} target="_blank" rel="noopener noreferrer">{children}</a> }}>{children || ''}</Markdown></div>; }
export const safePath = value => typeof value === 'string' && /^\/(?!\/)/.test(value) && !/[\\\u0000-\u001f]/.test(value) ? value : '/courses';
export function RefLink({ item, children }) { return item?.available ? <Link to={safePath(item.path)}>{children || item.title}</Link> : <span>{children || 'Materi tidak tersedia'}</span>; }
export function DeleteButton({ title, disabled, onDelete }) {
  const [confirm,setConfirm] = useState(false);
  return confirm ? <span className="library-delete-confirm" role="group" aria-label={'Konfirmasi hapus ' + title}><span>Hapus {title}?</span><button type="button" className="library-button danger" disabled={disabled} onClick={onDelete}>Ya, hapus</button><button type="button" className="library-button" disabled={disabled} onClick={() => setConfirm(false)}>Batal</button></span> : <button type="button" className="library-button danger" disabled={disabled} onClick={() => setConfirm(true)}>Hapus</button>;
}
