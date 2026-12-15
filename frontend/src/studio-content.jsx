import { useEffect, useState } from 'react';
import { Link, Route, Routes, useLocation, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import Markdown from 'react-markdown';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faBookOpen, faEye, faPen, faPlus, faTrashCan } from '@fortawesome/free-solid-svg-icons';
import { difficulties, NotFound } from './components';
import { handleCodeEditorKeyDown } from './code-editor';
import { ActivityBuilder } from './studio-activities';
import { LessonFiles, LessonQuizzes } from './studio-learning-admin';
import { PrerequisitesAdmin, CodeExamplesAdmin } from './studio-extras';
import { clearDraft, draftKey, Heading, Load, Pager, Problem, Status, useOptions, useStudio, useStudioApi, useStudioWrite } from './studio-common';

const encode = encodeURIComponent;
const courseUrl = id => '/studio/courses/' + encode(id);
const chapterUrl = (course, id) => courseUrl(course) + '/chapters/' + encode(id);
const kinds = {
  course: { label: 'kelas', collection: '/admin/courses' },
  chapter: { label: 'bab' }, lesson: { label: 'lesson' },
  categories: { label: 'kategori', collection: '/admin/categories' },
  languages: { label: 'bahasa', collection: '/admin/programming-languages' },
};

function usePage() {
  const [params, setParams] = useSearchParams();
  const page = Math.max(1, Number.parseInt(params.get('page'), 10) || 1);
  const setPage = value => setParams(previous => { const next = new URLSearchParams(previous); next.set('page', value); return next; });
  return [page, setPage, params, setParams];
}

function RowActions({ to, entry, path, label }) {
  const { deleteEntry } = useStudio();
  return <div className="studio-row-actions"><Link className="studio-button secondary compact" to={to}><FontAwesomeIcon icon={faPen} aria-hidden="true" />Kelola</Link><button className="studio-icon delete" type="button" aria-label={'Hapus ' + (entry.title || entry.name)} onClick={() => deleteEntry({ path, title: entry.title || entry.name, label })}><FontAwesomeIcon icon={faTrashCan} aria-hidden="true" /></button></div>;
}

export function CatalogAdmin() {
  const [page, setPage, params, setParams] = usePage();
  const status = ['draft', 'published'].includes(params.get('status')) ? params.get('status') : '';
  const result = useStudioApi('/admin/courses?per_page=12&page=' + page + (status ? '&status=' + status : ''));
  return <><Heading title="Kelas" text="Susun materi, atur bab, dan tentukan kapan kelas siap diterbitkan." action={<Link className="studio-button" to="/studio/courses/new"><FontAwesomeIcon icon={faPlus} aria-hidden="true" />Buat kelas</Link>} />
    <div className="studio-toolbar"><label htmlFor="studio-filter">Status kelas</label><select id="studio-filter" value={status} onChange={event => { const status = event.target.value; setParams(previous => { const next = new URLSearchParams(previous); next.set('page', '1'); if (status) next.set('status', status); else next.delete('status'); return next; }); }}><option value="">Semua status</option><option value="draft">Draft</option><option value="published">Terbit</option></select></div>
    <Load result={result}>{({ data, meta }) => <><p className="studio-count">{meta.total} kelas · halaman {meta.current_page}</p>{!data.length ? <Empty text="Belum ada kelas pada daftar ini." /> : <div className="studio-table-wrap"><table className="studio-table"><thead><tr><th>Kelas</th><th>Kategori</th><th>Status</th><th>Aksi</th></tr></thead><tbody>{data.map(course => <tr key={course.id}><td data-label="Kelas"><Link className="studio-title-link" to={courseUrl(course.id)}>{course.title}</Link><small>{difficulties[course.difficulty]}{course.languages?.length ? ' · ' + course.languages.map(item => item.name).join(', ') : ''}</small></td><td data-label="Kategori">{course.category?.name || '—'}</td><td data-label="Status"><Status value={course.status} /></td><td data-label="Aksi"><RowActions to={courseUrl(course.id)} entry={course} path={'/admin/courses/' + course.id} label="kelas" /></td></tr>)}</tbody></table></div>}<Pager meta={meta} page={page} setPage={setPage} /></>}</Load>
  </>;
}

function Empty({ text }) { return <div className="studio-empty"><FontAwesomeIcon icon={faBookOpen} aria-hidden="true" /><p>{text}</p></div>; }

function ChildList({ kind, parent, courseId }) {
  const [page, setPage] = usePage();
  const chapters = kind === 'chapter';
  const path = chapters ? '/admin/courses/' + parent.id + '/chapters' : '/admin/chapters/' + parent.id + '/lessons';
  const base = chapters ? courseUrl(parent.id) + '/chapters' : chapterUrl(courseId, parent.id) + '/lessons';
  const result = useStudioApi(path + '?per_page=12&page=' + page);
  return <section><header className="studio-section-heading"><div><h2>{chapters ? 'Bab dalam kelas' : 'Lesson dalam bab'}</h2><p>Urutan mengikuti nilai posisi, lalu ID bila nilainya sama.</p></div><Link className="studio-button" to={base + '/new'}><FontAwesomeIcon icon={faPlus} aria-hidden="true" />{chapters ? 'Tambah bab' : 'Tambah lesson'}</Link></header>
    <Load result={result}>{({ data, meta }) => <>{!data.length ? <Empty text={chapters ? 'Belum ada bab. Tambahkan bab pertama untuk mulai menyusun materi.' : 'Belum ada lesson. Tambahkan materi pertama dalam bab ini.'} /> : <div className="studio-table-wrap"><table className="studio-table"><thead><tr><th>Posisi</th><th>{chapters ? 'Bab' : 'Lesson'}</th>{!chapters && <th>Status</th>}<th>Aksi</th></tr></thead><tbody>{data.map(entry => <tr key={entry.id}><td data-label="Posisi"><span className="studio-order">{entry.position}</span></td><td data-label={chapters ? 'Bab' : 'Lesson'}><Link className="studio-title-link" to={base + '/' + entry.id}>{entry.title}</Link><small>{entry.slug}</small></td>{!chapters && <td data-label="Status"><Status value={entry.status} /></td>}<td data-label="Aksi"><RowActions to={base + '/' + entry.id} entry={entry} path={'/admin/' + (chapters ? 'chapters/' : 'lessons/') + entry.id} label={chapters ? 'bab' : 'lesson'} /></td></tr>)}</tbody></table></div>}<Pager meta={meta} page={page} setPage={setPage} /></>}</Load>
  </section>;
}

function EntityForm({ kind, data = {}, path, create, returnTo, afterCreate }) {
  const config = kinds[kind], taxonomy = kind === 'categories' || kind === 'languages';
  const publishable = kind === 'course' || kind === 'lesson';
  const titleKey = taxonomy ? 'name' : 'title';
  const { user, refresh, notice, deleteEntry } = useStudio(), navigate = useNavigate();
  const write = useStudioWrite();
  const categoryOptions = useOptions(kind === 'course' ? '/admin/categories' : null);
  const languageOptions = useOptions(kind === 'course' ? '/admin/programming-languages' : null);
  const initial = { [titleKey]: data[titleKey] || '', slug: data.slug || '', ...(kind === 'course' || taxonomy ? { description: data.description || '' } : {}), ...(kind === 'course' ? { thumbnail_url: data.thumbnail_url || '', thumbnail_alt: data.thumbnail_alt || '', category_id: String(data.category_id || ''), difficulty: data.difficulty || 'beginner', sequential_learning: Boolean(data.sequential_learning), language_ids: (data.languages || []).map(item => item.id) } : {}), ...(kind === 'chapter' || kind === 'lesson' ? { position: data.position || 1 } : {}), ...(kind === 'lesson' ? { content: data.content || '' } : {}) };
  const baseline = JSON.stringify(initial), key = draftKey(user, create ? path + '/new' : path);
  const [recovery] = useState(() => { try { const stored = JSON.parse(sessionStorage.getItem(key)); return stored?.baseline === baseline && stored.values && typeof stored.values === 'object' ? stored : null; } catch { return null; } });
  const [values, setValues] = useState(() => recovery?.values || initial), [restored, setRestored] = useState(Boolean(recovery)), [preview, setPreview] = useState(false), [uncertain, setUncertain] = useState(Boolean(recovery?.uncertain));
  const dirty = JSON.stringify(values) !== baseline;
  const lockedSlug = !create && (kind === 'chapter' ? data.slug_locked : Boolean(data.published_at));
  const choicesLoading = kind === 'course' && (categoryOptions.loading || languageOptions.loading);
  const choicesError = kind === 'course' && (categoryOptions.error || languageOptions.error);
  useEffect(() => {
    try { if (dirty || uncertain) sessionStorage.setItem(key, JSON.stringify({ baseline, values, uncertain })); else sessionStorage.removeItem(key); } catch { /* Keep editing if browser storage is unavailable. */ }
  }, [key, baseline, values, dirty, uncertain]);
  useEffect(() => {
    if (!dirty) return;
    const unload = event => { event.preventDefault(); event.returnValue = ''; };
    const leave = event => {
      if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      const link = event.target.closest?.('a[href]'); if (!link || link.target === '_blank' || link.hasAttribute('download')) return;
      const next = new URL(link.href, window.location.href);
      if (next.href === window.location.href || (next.pathname === window.location.pathname && next.search === window.location.search)) return;
      if (!window.confirm('Perubahan belum disimpan ke server. Tinggalkan formulir?')) { event.preventDefault(); event.stopPropagation(); }
    };
    window.addEventListener('beforeunload', unload); document.addEventListener('click', leave, true);
    return () => { window.removeEventListener('beforeunload', unload); document.removeEventListener('click', leave, true); };
  }, [dirty]);
  useEffect(() => { if (write.error && (!write.error.status || write.error.status >= 500)) setUncertain(true); }, [write.error]);
  function change(name, value) { setValues(previous => ({ ...previous, [name]: value })); }
  function success(response) { clearDraft(user, create ? path + '/new' : path); notice(create ? config.label + (publishable ? ' berhasil dibuat sebagai draft.' : ' berhasil ditambahkan.') : 'Perubahan berhasil disimpan.'); if (create) navigate(afterCreate(response.data), { replace: true }); else refresh(); }
  function submit(event) {
    event.preventDefault(); if (uncertain || choicesLoading || choicesError) return;
    const body = { ...values };
    if (create && !body.slug.trim()) delete body.slug;
    if (lockedSlug) body.slug = data.slug;
    if (kind === 'course') body.category_id = Number(body.category_id);
    if (kind === 'chapter' || kind === 'lesson') body.position = Number(body.position);
    write.run(path, { method: create ? 'POST' : 'PATCH', body }, success);
  }
  const input = (name, label, options = {}) => <div className="studio-field"><label htmlFor={'studio-' + name}>{label}</label><input id={'studio-' + name} name={name} value={values[name]} aria-invalid={Boolean(write.error?.fields?.[name])} onChange={event => change(name, event.target.value)} {...options} />{name === 'slug' && <small>{lockedSlug ? 'Alamat terkunci setelah publikasi pertama.' : create ? 'Boleh kosong; alamat dibuat otomatis dari judul/nama.' : 'Huruf kecil, angka, dan tanda hubung.'}</small>}</div>;
  return <form className="studio-panel studio-form" onSubmit={submit} aria-busy={write.busy}>
    <header className="studio-form-heading"><h2>{create ? 'Informasi ' + config.label : 'Edit ' + config.label}</h2>{(kind === 'course' || kind === 'lesson') && <Status value={data.status} />}</header>
    {restored && <div className="studio-draft" role="status">Draf lokal dipulihkan. Perubahan ini belum disimpan ke server.<button type="button" className="studio-button secondary compact" disabled={write.busy} onClick={() => { setValues(initial); setRestored(false); setUncertain(false); write.clear(); }}>Gunakan data server</button></div>}
    {choicesLoading && <p role="status" className="studio-footnote">Menyiapkan kategori dan bahasa…</p>}
    {choicesError && <Problem error={choicesError} retry={refresh} />}
    <fieldset disabled={write.busy || choicesLoading || Boolean(choicesError) || uncertain}>
      {input(titleKey, taxonomy ? 'Nama' : 'Judul', { required: true, maxLength: 255 })}
      <div className="studio-fields-row">{input('slug', 'Slug / alamat', { required: !create, maxLength: 255, pattern: '[a-z0-9]+(-[a-z0-9]+)*', disabled: lockedSlug })}{(kind === 'chapter' || kind === 'lesson') && input('position', 'Posisi urutan', { type: 'number', required: true, min: 1, max: 2147483647, step: 1 })}</div>
      {(taxonomy || kind === 'course') && <div className="studio-field"><label htmlFor="studio-description">Deskripsi</label><textarea id="studio-description" rows={4} maxLength={10000} value={values.description} onChange={event => change('description', event.target.value)} /></div>}
      {kind === 'course' && <><fieldset className="studio-checks"><legend>Thumbnail kelas</legend>{input('thumbnail_url', 'URL gambar thumbnail', {maxLength:2048})}{input('thumbnail_alt', 'Deskripsi gambar thumbnail', {maxLength:255})}<small>Gunakan URL HTTP/HTTPS atau path aset seperti /images/nama-gambar.webp.</small>{/^\/(?!\/)|^https?:\/\//i.test(values.thumbnail_url) && <img src={values.thumbnail_url} alt={values.thumbnail_alt||'Pratinjau thumbnail'} width={120} height={120} style={{objectFit:'contain'}} />}</fieldset><div className="studio-fields-row"><div className="studio-field"><label htmlFor="studio-category">Kategori</label><select id="studio-category" required value={values.category_id} onChange={event => change('category_id', event.target.value)}><option value="">Pilih kategori</option>{categoryOptions.rows?.map(item => <option key={item.id} value={item.id}>{item.name}</option>)}</select>{categoryOptions.rows?.length === 0 && <small>Buat kategori melalui menu Kategori terlebih dahulu.</small>}</div><div className="studio-field"><label htmlFor="studio-difficulty">Tingkat kesulitan</label><select id="studio-difficulty" value={values.difficulty} onChange={event => change('difficulty', event.target.value)}>{Object.entries(difficulties).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select></div></div><fieldset className="studio-checks"><legend>Alur belajar</legend><label><input type="checkbox" checked={values.sequential_learning} onChange={event => change('sequential_learning', event.target.checked)} />Belajar berurutan: buka lesson berikutnya setelah lesson sebelumnya selesai.</label></fieldset><fieldset className="studio-checks"><legend>Bahasa pemrograman</legend>{languageOptions.rows?.length ? languageOptions.rows.map(language => <label key={language.id}><input type="checkbox" checked={values.language_ids.includes(language.id)} onChange={event => change('language_ids', event.target.checked ? [...values.language_ids, language.id] : values.language_ids.filter(id => id !== language.id))} />{language.name}</label>) : <p>Belum ada bahasa. Tambahkan melalui menu Bahasa bila diperlukan.</p>}</fieldset></>}
      {kind === 'lesson' && <div className="studio-field">{data.activity && <p className="studio-problem">Lesson ini memakai aktivitas interaktif. Materi Markdown menjadi referensi tambahan. Ubah langkah melalui tab Aktivitas interaktif.</p>}<div className="studio-markdown-heading"><label htmlFor="studio-content">Materi lesson</label><button className="studio-button secondary compact" type="button" aria-pressed={preview} onClick={() => setPreview(value => !value)}><FontAwesomeIcon icon={preview ? faPen : faEye} aria-hidden="true" />{preview ? 'Edit Markdown' : 'Pratinjau'}</button></div>{preview ? <div className="studio-markdown-preview" role="region" aria-label="Pratinjau materi"><Markdown skipHtml components={{ a: ({ node, ...props }) => <a {...props} target="_blank" rel="noopener noreferrer" /> }}>{values.content || '*Materi masih kosong.*'}</Markdown></div> : <textarea id="studio-content" className="studio-markdown-editor" rows={18} maxLength={100000} spellCheck={false} aria-describedby="studio-markdown-help" value={values.content} onChange={event => change('content', event.target.value)} onKeyDown={event => handleCodeEditorKeyDown(event, value => change('content', value))} />}<small id="studio-markdown-help">Markdown · Tab: 2 spasi · Shift+Tab: kurangi indentasi · Escape lalu Tab: pindah fokus. Pratinjau tidak menjalankan HTML atau kode.</small></div>}
    </fieldset>
    <Problem error={write.error} />
    {uncertain && <div className="studio-problem" role="alert"><p>Respons penyimpanan belum dapat dipastikan. Periksa data server melalui daftar sebelum mengirim ulang, agar tidak membuat duplikat.</p><Link className="studio-button secondary" to={returnTo}>Periksa daftar</Link></div>}
    <footer className="studio-form-actions"><span>{dirty ? 'Perubahan belum disimpan.' : create && publishable ? 'Konten baru disimpan sebagai draft.' : create ? 'Lengkapi informasi sebelum menyimpan.' : 'Data sesuai server.'}</span><button className="studio-button" type="submit" disabled={write.busy || choicesLoading || Boolean(choicesError) || uncertain || (!create && !dirty)}>{write.busy ? 'Menyimpan…' : create ? publishable ? 'Simpan draft' : 'Simpan ' + config.label : 'Simpan perubahan'}</button></footer>
    {!create && <div className="studio-publication">{(kind === 'course' || kind === 'lesson') && <><p>{data.status === 'published' ? 'Konten ini berstatus terbit. Simpan perubahan sebelum mengubah publikasi.' : 'Lengkapi isi dan simpan sebelum menerbitkan. Lesson hanya terlihat jika kelas induknya juga terbit.'}</p><button className="studio-button secondary" type="button" disabled={write.busy || dirty || uncertain} onClick={() => write.run(path + (data.status === 'published' ? '/unpublish' : '/publish'), { method: 'POST', body: {} }, () => { notice(data.status === 'published' ? 'Konten dikembalikan ke draft.' : 'Konten berhasil diterbitkan.'); refresh(); })}>{data.status === 'published' ? 'Jadikan draft' : 'Terbitkan'}</button></>}<button className="studio-button text-danger" type="button" disabled={write.busy} onClick={() => deleteEntry({ path, title: data.title || data.name, label: config.label, done: () => navigate(returnTo, { replace: true }) })}><FontAwesomeIcon icon={faTrashCan} aria-hidden="true" />Hapus {config.label}</button></div>}
  </form>;
}

function Tabs({ active, tabs }) { return <nav className="studio-tabs" aria-label="Bagian pengelolaan">{tabs.map(([id, label, to]) => <Link key={id} to={to} aria-current={active === id ? 'page' : undefined}>{label}</Link>)}</nav>; }

export function CourseAdmin({ create = false }) {
  const { courseId } = useParams(), { revision } = useStudio();
  const result = useStudioApi(create ? null : '/admin/courses/' + encode(courseId));
  const [params] = useSearchParams(), tab = params.get('tab') === 'curriculum' ? 'curriculum' : 'info';
  if (create) return <><Heading title="Buat kelas" back={{ to: '/studio/courses', label: 'Daftar kelas' }} /><EntityForm kind="course" path="/admin/courses" create returnTo="/studio/courses" afterCreate={entry => courseUrl(entry.id) + '?tab=curriculum'} /></>;
  return <Load result={result}>{({ data }) => <><Heading title={data.title} back={{ to: '/studio/courses', label: 'Daftar kelas' }} action={data.status === 'published' && <Link className="studio-button secondary" to={'/courses/' + encode(data.slug)} target="_blank" rel="noopener noreferrer"><FontAwesomeIcon icon={faEye} aria-hidden="true" />Lihat kelas</Link>} /><Tabs active={tab} tabs={[[ 'info', 'Informasi kelas', courseUrl(data.id)], ['curriculum', 'Kurikulum', courseUrl(data.id) + '?tab=curriculum']]} />{tab === 'curriculum' ? <ChildList key={data.id} kind="chapter" parent={data} /> : <><EntityForm key={data.id + ':' + revision} kind="course" data={data} path={'/admin/courses/' + data.id} returnTo="/studio/courses" /><PrerequisitesAdmin key={'prerequisites:'+data.id+':'+revision} course={data}/></>}</>}</Load>;
}

export function ChapterAdmin({ create = false }) {
  const { courseId, chapterId } = useParams(), { revision } = useStudio();
  const parent = useStudioApi('/admin/courses/' + encode(courseId));
  const result = useStudioApi(create ? null : '/admin/chapters/' + encode(chapterId));
  const back = courseUrl(courseId) + '?tab=curriculum';
  return <Load result={parent}>{({ data: course }) => create ? <><Heading title="Tambah bab" text={course.title} back={{ to: back, label: 'Kurikulum kelas' }} /><EntityForm kind="chapter" path={'/admin/courses/' + course.id + '/chapters'} create returnTo={back} afterCreate={entry => chapterUrl(course.id, entry.id)} /></> : <Load result={result}>{({ data }) => Number(data.course_id) !== Number(course.id) ? <NotFound /> : <><Heading title={data.title} text={course.title} back={{ to: back, label: 'Kurikulum kelas' }} /><EntityForm key={data.id + ':' + revision} kind="chapter" data={data} path={'/admin/chapters/' + data.id} returnTo={back} /><ChildList key={'lessons:' + data.id} kind="lesson" parent={data} courseId={course.id} /></>}</Load>}</Load>;
}

export function LessonAdmin({ create = false }) {
  const { courseId, chapterId, lessonId } = useParams(), { revision } = useStudio();
  const [tab, setTab] = useState('activities');
  const parent = useStudioApi('/admin/chapters/' + encode(chapterId));
  const result = useStudioApi(create ? null : '/admin/lessons/' + encode(lessonId));
  const back = chapterUrl(courseId, chapterId);
  return <Load result={parent}>{({ data: chapter }) => Number(chapter.course_id) !== Number(courseId) ? <NotFound /> : create ? <><Heading title="Tambah lesson" text={chapter.title} back={{ to: back, label: 'Kembali ke bab' }} /><EntityForm kind="lesson" path={'/admin/chapters/' + chapter.id + '/lessons'} create returnTo={back} afterCreate={entry => back + '/lessons/' + entry.id} /></> : <Load result={result}>{({ data }) => Number(data.chapter_id) !== Number(chapter.id) ? <NotFound /> : <><Heading title={data.title} text={chapter.title} back={{ to: back, label: 'Kembali ke bab' }} /><nav className="studio-lesson-tabs" role="tablist" aria-label="Editor lesson" onKeyDown={event => { if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return; event.preventDefault(); const ids=['activities','reference','files','quizzes'],position=ids.indexOf(tab),next=event.key==='Home'?ids[0]:event.key==='End'?ids.at(-1):ids[(position+(event.key==='ArrowRight'?1:ids.length-1))%ids.length];setTab(next);event.currentTarget.querySelector('#studio-lesson-tab-'+next)?.focus(); }}>{[['activities','Aktivitas interaktif'],['reference','Materi & informasi'],['files','Media & lampiran'],['quizzes','Evaluasi bab']].map(([id,label])=><button key={id} id={'studio-lesson-tab-'+id} role="tab" type="button" aria-selected={tab===id} aria-controls={'studio-lesson-content-'+id} tabIndex={tab===id?0:-1} onClick={()=>setTab(id)}>{label}</button>)}</nav><div className="studio-lesson-content" id="studio-lesson-content-activities" role="tabpanel" aria-labelledby="studio-lesson-tab-activities" hidden={tab!=='activities'}><ActivityBuilder key={data.id} lesson={data} /></div><div className="studio-lesson-content" id="studio-lesson-content-reference" role="tabpanel" aria-labelledby="studio-lesson-tab-reference" hidden={tab!=='reference'}><EntityForm key={data.id + ':' + revision} kind="lesson" data={data} path={'/admin/lessons/' + data.id} returnTo={back} /></div><div className="studio-lesson-content" id="studio-lesson-content-files" role="tabpanel" aria-labelledby="studio-lesson-tab-files" hidden={tab!=='files'}><LessonFiles lesson={data}/><CodeExamplesAdmin lesson={data}/></div><div className="studio-lesson-content" id="studio-lesson-content-quizzes" role="tabpanel" aria-labelledby="studio-lesson-tab-quizzes" hidden={tab!=='quizzes'}><LessonQuizzes lesson={data}/></div></>}</Load>}</Load>;
}

function TaxonomyList({ kind }) {
  const [page, setPage] = usePage(), result = useStudioApi(kinds[kind].collection + '?per_page=12&page=' + page);
  const base = '/studio/' + kind, label = kinds[kind].label;
  return <><Heading title={kind === 'categories' ? 'Kategori' : 'Bahasa pemrograman'} text={kind === 'categories' ? 'Kelompokkan kelas berdasarkan bidang belajar.' : 'Tentukan bahasa yang digunakan oleh kelas.'} action={<Link className="studio-button" to={base + '/new'}><FontAwesomeIcon icon={faPlus} aria-hidden="true" />Tambah {label}</Link>} /><Load result={result}>{({ data, meta }) => <>{!data.length ? <Empty text={'Belum ada ' + label + '.'} /> : <div className="studio-table-wrap"><table className="studio-table"><thead><tr><th>Nama</th><th>Deskripsi</th><th>Aksi</th></tr></thead><tbody>{data.map(entry => <tr key={entry.id}><td data-label="Nama"><Link className="studio-title-link" to={base + '/' + entry.id}>{entry.name}</Link><small>{entry.slug}</small></td><td className="studio-description-cell" data-label="Deskripsi">{entry.description || '—'}</td><td data-label="Aksi"><RowActions to={base + '/' + entry.id} entry={entry} path={kinds[kind].collection + '/' + entry.id} label={label} /></td></tr>)}</tbody></table></div>}<Pager meta={meta} page={page} setPage={setPage} /></>}</Load></>;
}
function TaxonomyEditor({ kind, create = false }) {
  const { id } = useParams(), { revision } = useStudio(), base = '/studio/' + kind;
  const result = useStudioApi(create ? null : kinds[kind].collection + '/' + encode(id));
  const render = data => <><Heading title={(create ? 'Tambah ' : 'Edit ') + kinds[kind].label} back={{ to: base, label: kind === 'categories' ? 'Daftar kategori' : 'Daftar bahasa' }} /><EntityForm key={kind + ':' + (data.id || 'new') + ':' + revision} kind={kind} data={data} path={kinds[kind].collection + (create ? '' : '/' + data.id)} create={create} returnTo={base} afterCreate={entry => base + '/' + entry.id} /></>;
  return create ? render({}) : <Load result={result}>{({ data }) => render(data)}</Load>;
}
export function TaxonomyAdmin({ kind }) { return <Routes><Route index element={<TaxonomyList key={kind} kind={kind} />} /><Route path="new" element={<TaxonomyEditor kind={kind} create />} /><Route path=":id" element={<TaxonomyEditor kind={kind} />} /><Route path="*" element={<NotFound />} /></Routes>; }
