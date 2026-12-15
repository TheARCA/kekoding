import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useApi } from './use-api';
import { useSession } from './session';
import { useWrite, Failure } from './library-common';

export function BookmarkAction({kind,id}) {
  const token=useSession(state=>state.token),result=useApi('/me/bookmarks?type='+kind+'&'+kind+'_id='+id,token),write=useWrite(),[override,setOverride]=useState(undefined),[message,setMessage]=useState('');
  const bookmark=override===undefined?result.value?.data?.[0]:override,saved=Boolean(bookmark);
  return <><button className="library-button" disabled={write.pending||result.loading||Boolean(result.error)} aria-pressed={saved} onClick={()=>write.run(saved?'/me/bookmarks/'+bookmark.id:'/me/bookmarks/'+(kind==='course'?'courses':'lessons')+'/'+id,{method:saved?'DELETE':'PUT',...(saved?{}:{body:{}})},response=>{setOverride(response?.data||null);setMessage(saved?'Bookmark dihapus.':'Tersimpan di Bookmark.');})}>{write.pending?'Menyimpan…':saved?'Hapus bookmark':'Simpan bookmark'}</button>{message && <span role="status">{message} <Link to="/bookmarks">Kelola</Link></span>}<Failure error={write.error||result.error}/></>;
}
export function LessonPersonalTools({lesson,enrolled}) {
  const user=useSession(state=>state.user);
  if(user?.role!=='student')return null;
  return <div className="library-lesson-tools"><BookmarkAction kind="lesson" id={lesson.id}/>{enrolled && <Link className="library-button" to={'/notes/new?lesson='+lesson.id+'&title='+encodeURIComponent(lesson.title)}>Tulis catatan</Link>}<Link className="library-button" to="/notes">Catatanku</Link></div>;
}
