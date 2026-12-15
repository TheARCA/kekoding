import { useEffect, useRef, useState } from 'react';
import { request } from './api';
import { useApi } from './use-api';
import { useSession } from './session';
import { useAiAvailability } from './ai-quota';
import { Failure, Field } from './library-common';

export function AiAnswer({value}) {
  return <div className="library-ai-answer" role="status">{value.summary&&<p>{value.summary}</p>}{value.explanation&&<p>{value.explanation}</p>}{value.hint&&<p>{value.hint}</p>}{value.next_step&&<p>{value.next_step}</p>}{['steps','possible_causes','next_steps'].map(key=>Array.isArray(value[key])&&<ul key={key}>{value[key].map((text,index)=><li key={index}>{text}</li>)}</ul>)}{Array.isArray(value.findings)&&<>{!value.findings.length&&<p>Tidak ada temuan pada tinjauan ini. Tetap uji hasil kodemu.</p>}<ul>{value.findings.map((item,index)=><li key={index}><strong>{item.issue}</strong><p>{item.suggestion}</p></li>)}</ul></>}</div>;
}
export function AiHelp({code='',language='JavaScript',lessonId,challengeId}) {
  const token=useSession(state=>state.token),user=useSession(state=>state.user),availability=useAiAvailability();
  const [task,setTask]=useState(challengeId?'challenge-hint':'explain-code'),[errorText,setErrorText]=useState(''),[value,setValue]=useState(null),[failure,setFailure]=useState(null),[pending,setPending]=useState(false),controller=useRef(null);
  const limits=useApi(user?.role==='student'?'/me/ai-limits':null,token);
  useEffect(()=>()=>controller.current?.abort(),[]);
  if(user?.role!=='student')return null;
  async function send(event){
    event.preventDefault();if(pending||availability.blocked)return;
    const body=task==='challenge-hint'?{challenge_id:challengeId,attempt:code.slice(0,6000)}:{language,...(lessonId?{lesson_id:lessonId}:{}),...(task==='explain-error'?{error:errorText,...(code.trim()?{code}:{})}:{code})};
    setPending(true);setFailure(null);setValue(null);const operation=new AbortController();controller.current=operation;
    try{const response=await request('/me/ai/'+task,{method:'POST',token,body,signal:operation.signal});if(!operation.signal.aborted)setValue(response.data);}catch(error){if(!operation.signal.aborted)setFailure(error);}finally{if(!operation.signal.aborted)setPending(false);}
  }
  const tooLong=Array.from(code).length>(task==='challenge-hint'?6000:12000);
  return <section className="library-panel library-ai"><h2>Bantuan kode</h2><form onSubmit={send}><label className="library-field">Jenis bantuan<select aria-label="Jenis bantuan" value={task} disabled={pending} onChange={event=>{setTask(event.target.value);setValue(null);setFailure(null);}}>{challengeId&&<option value="challenge-hint">Petunjuk tantangan</option>}<option value="explain-code">Jelaskan kode</option><option value="explain-error">Jelaskan error</option><option value="code-review">Tinjau kode</option></select></label>{task==='explain-error'&&<Field label="Pesan error" multiline required rows={3} value={errorText} onChange={setErrorText} maxLength={4000}/>}<p className="library-ai-limits">{limits.value?`Maks. ${limits.value.data.per_day} permintaan per hari, jeda ${limits.value.data.cooldown_seconds} detik.`:'Permintaan dibatasi bersama dengan bantuan AI lainnya.'} Kode dikirim ke Gemini saat kamu meminta bantuan.</p>{tooLong&&<p role="alert">Pilih cuplikan yang lebih pendek: maksimal {task==='challenge-hint'?'6.000':'12.000'} karakter.</p>}<Failure error={failure}/><button className="library-button" disabled={pending||availability.blocked||tooLong||(task!=='explain-error'&&!code.trim())}>{pending?'Menyiapkan jawaban…':availability.remaining?'Tunggu '+availability.remaining+' dtk':'Minta bantuan'}</button></form>{value&&<AiAnswer value={value}/>}</section>;
}
