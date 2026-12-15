import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useApi } from './use-api';
import { useSession } from './session';
import { LibraryFrame, Loading, Field, ReadMarkdown, useWrite, Failure } from './library-common';
import { AiHelp } from './ai-tools';
import { submissionNames } from './personal-library';

export function ChallengePage(){
  const {slug}=useParams(),token=useSession(state=>state.token),result=useApi('/challenges/'+encodeURIComponent(slug),token);
  return <Loading result={result}>{({data})=><ChallengeEditor key={data.id} data={data}/>}</Loading>;
}
function ChallengeEditor({data}){
  const [code,setCode]=useState(data.starter_code||''),[result,setResult]=useState(null),write=useWrite(),user=useSession(state=>state.user);
  return <LibraryFrame title={data.title} seo={data.seo} action={<Link className="library-button" to="/challenges">← Semua tantangan</Link>}><div className="library-split"><div><article className="library-panel"><ReadMarkdown>{data.description}</ReadMarkdown><h2>Contoh pengujian</h2><ul className="library-list">{data.test_cases?.filter(item=>item.is_public).map(item=><li key={item.id}><strong>{item.label}</strong><pre className="library-code">{JSON.stringify(item.arguments)} → {JSON.stringify(item.expected)}</pre></li>)}</ul></article><AiHelp code={code} challengeId={data.id}/></div><form className="library-panel" onSubmit={event=>{event.preventDefault();write.run('/me/challenges/'+data.id+'/submissions',{method:'POST',body:{code}},response=>setResult(response.data));}}><Field label="Solusi JavaScript — fungsi solve" multiline code rows={20} required maxLength={16000} value={code} onChange={setCode}/><Failure error={write.error}/><button className="library-button primary" disabled={write.pending||user?.role!=='student'}>{write.pending?'Menguji kode…':'Uji dan kirim'}</button><p className="library-subtitle">Hasil pengujian tersimpan di <Link to="/submissions">Riwayat kode</Link>.</p>{result&&<div role="status"><h2>{submissionNames[result.result]}</h2><p>{result.passed_cases}/{result.total_cases} pengujian lulus.</p><ul>{result.public_results?.map((item,index)=><li key={index}>{item.label}: {submissionNames[item.result]}</li>)}</ul><Link className="library-button" to={'/submissions/'+result.id}>Detail pengiriman</Link></div>}</form></div></LibraryFrame>;
}
