import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useApi } from './use-api';
import { useSession } from './session';
import { LibraryFrame, Loading, Empty, Pager, SearchForm, usePageQuery, useWrite, Failure, ReadMarkdown, RefLink, safePath } from './library-common';

const names = { resources:'Sumber belajar', cheatsheets:'Ringkasan', glossary:'Glosarium', roadmaps:'Jalur belajar', challenges:'Tantangan coding' };
export function LibraryCatalog({ kind }) {
  const token = useSession(state => state.token), {page,q,query,update} = usePageQuery();
  const result = useApi('/' + kind + '?' + query, ['resources','cheatsheets','glossary'].includes(kind) ? token : undefined);
  return <LibraryFrame publicPage={['roadmaps','challenges'].includes(kind)} title={names[kind]} description={kind === 'roadmaps' ? 'Pilih tujuan belajar, lalu ikuti urutan materinya.' : kind === 'challenges' ? 'Latih logika dengan menulis dan menguji fungsi JavaScript.' : 'Bahan pendamping yang bisa kamu baca kembali saat belajar.'}>
    <SearchForm q={q} onSearch={value => update({q:value,page:null})}/><Loading result={result}>{({data,meta}) => <>{data.length ? <div className="library-grid">{data.map(item => <article className="library-card" key={item.id}><small>{item.difficulty ? ({beginner:'Pemula',intermediate:'Menengah',advanced:'Lanjutan'}[item.difficulty]) : item.steps_count !== undefined ? item.steps_count + ' materi' : names[kind]}</small><h2><Link to={'/' + kind + '/' + encodeURIComponent(item.slug)}>{item.title}</Link></h2>{item.description && <p>{item.description}</p>}<Link className="library-button" to={'/' + kind + '/' + encodeURIComponent(item.slug)}>Buka {kind === 'roadmaps' ? 'jalur' : kind === 'challenges' ? 'tantangan' : 'materi'} →</Link></article>)}</div> : <Empty>{q ? 'Tidak ada hasil untuk pencarian ini.' : 'Belum ada konten yang diterbitkan.'}</Empty>}<Pager meta={meta} page={page} onChange={value => update({page:value})}/></>}</Loading>
  </LibraryFrame>;
}
export function ReferencePage({kind}) {
  const {slug} = useParams(), token = useSession(state => state.token), result = useApi('/'+kind+'/'+encodeURIComponent(slug),token);
  return <Loading result={result}>{({data}) => <LibraryFrame title={data.title} seo={data.seo} action={<Link className="library-button" to={'/'+kind}>← {names[kind]}</Link>}><article className="library-panel">{data.description && <p>{data.description}</p>}<ReadMarkdown>{data.content}</ReadMarkdown>{/^https?:\/\//.test(data.url || '') && <a className="library-button primary" href={data.url} target="_blank" rel="noopener noreferrer">Buka sumber asli ↗</a>}</article></LibraryFrame>}</Loading>;
}
export function RoadmapPage() {
  const {slug} = useParams(), token = useSession(state => state.token), result = useApi('/roadmaps/'+encodeURIComponent(slug),token);
  return <Loading result={result}>{({data}) => <RoadmapDetail key={data.id} data={data}/>}</Loading>;
}
function RoadmapDetail({data}) {
  const token = useSession(state => state.token), user = useSession(state => state.user), [revision,setRevision] = useState(0), write = useWrite();
  const status = useApi(user?.role === 'student' ? '/me/roadmaps/'+data.id+'/progress?refresh='+revision : null,token), progress = status.value?.data;
  return <LibraryFrame title={data.title} description={data.description} seo={data.seo} action={<Link className="library-button" to="/roadmaps">← Semua jalur</Link>}>
    {progress && <div className="library-panel"><p>{progress.completed_steps} dari {progress.total_steps} materi ditandai selesai</p><progress className="library-progress" value={progress.percentage} max="100" aria-label="Progres jalur belajar"/></div>}<Failure error={status.error || write.error}/>
    <ol className="library-list">{data.steps?.map((step,index) => {const done = progress?.completed_step_ids.includes(step.id); return <li key={step.id}><article className="library-panel"><div className="library-row"><h2>{index+1}. {step.title}</h2>{progress && <button className="library-button" disabled={write.pending || status.loading} aria-pressed={Boolean(done)} onClick={() => write.run('/me/roadmaps/'+data.id+'/steps/'+step.id+'/completion',{method:done?'DELETE':'PUT',...(done?{}:{body:{}})},()=>setRevision(value=>value+1))}>{done?'Sudah selesai ✓':'Tandai selesai'}</button>}</div><ReadMarkdown>{step.description}</ReadMarkdown>{step.course && <RefLink item={step.course}/>}</article></li>;})}</ol>
  </LibraryFrame>;
}
const typeNames={course:'Kelas',lesson:'Materi',roadmap:'Jalur belajar',challenge:'Tantangan',resource:'Sumber belajar',cheatsheet:'Ringkasan',glossary:'Glosarium'};
export function GlobalSearch() {
  const {page,q,params,query,update} = usePageQuery(), type = params.get('type') || '', result = useApi(q.trim() ? '/search?'+query : null);
  return <LibraryFrame title="Cari di Kekoding" description="Temukan kelas, materi, jalur belajar, dan referensi."><SearchForm q={q} placeholder="Apa yang ingin kamu pelajari?" onSearch={value=>update({q:value,page:null})}><label><span className="reader-sr-only">Jenis hasil</span><select aria-label="Jenis hasil" value={type} onChange={event=>update({type:event.target.value,page:null})}><option value="">Semua jenis</option>{Object.entries(typeNames).map(([key,label])=><option value={key} key={key}>{label}</option>)}</select></label></SearchForm>{!q.trim() ? <Empty>Tulis kata kunci untuk mulai mencari.</Empty> : <Loading result={result}>{({data,meta})=><>{data.length ? <ul className="library-list">{data.map(item=><li key={item.type+':'+item.id}><small className="library-subtitle">{typeNames[item.type]}</small><h2><Link to={safePath(item.path)}>{item.title}</Link></h2></li>)}</ul>:<Empty>Tidak ada hasil. Coba kata kunci lain.</Empty>}<Pager meta={meta} page={page} onChange={value=>update({page:value})}/></>}</Loading>}</LibraryFrame>;
}
