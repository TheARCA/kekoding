import { useEffect, useRef, useState } from 'react';
import { Link, Navigate } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faArrowUp, faBookmark, faBookOpen, faCheck, faClockRotateLeft, faCode, faFlagCheckered, faPlay, faRotateRight, faTerminal } from '@fortawesome/free-solid-svg-icons';
import { PageMeta } from './components';
import { ClassCard, ClassCardSkeleton } from './class-card';
import { Progress } from './dashboard';
import { useApi } from './use-api';
import { useSession } from './session';
import './member-home.css';

const classPath = course => '/courses/' + encodeURIComponent(course.slug);
const activityLabels = {course_enrolled:'Mulai mengikuti kelas',lesson_visited:'Membuka materi',lesson_completed:'Materi selesai',lesson_reopened:'Mengulang materi'};
const activityIcons = {course_enrolled:faBookOpen,lesson_visited:faCode,lesson_completed:faCheck,lesson_reopened:faRotateRight};
const activityDate = new Intl.DateTimeFormat('id-ID', {day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'});
const statistics = [
  {key:'enrolled_courses',label:'Kelas diikuti',icon:faBookOpen},
  {key:'completed_lessons',label:'Materi tuntas',icon:faCheck},
  {key:'completed_courses',label:'Kelas selesai',icon:faFlagCheckered},
  {key:'bookmarks',label:'Bookmark',icon:faBookmark},
];

function useHomeData(path, token) {
  const result = useApi(path, token);
  const [previous, setPrevious] = useState(null);
  useEffect(() => { if (result.value) setPrevious({token,value:result.value}); }, [result.value,token]);
  return {...result,value:result.value || (result.loading && previous?.token === token ? previous?.value : undefined)};
}

function PanelHeading({number, title, id, children}) {
  return <div className="member-section-heading"><h2 id={id}><span className="member-panel-number" aria-hidden="true">{number}</span>{title}</h2>{children}</div>;
}

function Failure({message, retry}) {
  return <div className="member-error" role="alert"><p>{message}</p><button type="button" onClick={retry}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true"/>Coba lagi</button></div>;
}

export function MemberHome() {
  const token = useSession(state => state.token), user = useSession(state => state.user), signOut = useSession(state => state.signOut);
  const [refresh,setRefresh] = useState(0);
  const root = useRef(null);
  const learning = useHomeData('/me/dashboard?home_refresh='+refresh,token);
  const classes = useHomeData('/courses?sort=newest&per_page=3&home_refresh='+refresh);
  const data = learning.value?.data, resume = data?.continue_learning;
  const resumePath = typeof resume?.lesson?.path === 'string' && resume.lesson.path.startsWith('/courses/') && !resume.lesson.path.includes('\\')
    ? resume.lesson.path : resume?.course?.available ? classPath(resume.course) : '/courses';

  useEffect(() => { if (learning.error?.status === 401) signOut(); },[learning.error,signOut]);
  useEffect(() => {
    const element = root.current;
    if (!element || !window.IntersectionObserver || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const panels = [...element.querySelectorAll('[data-reveal]:not(.is-revealed)')];
    panels.forEach(panel => {if(panel.getBoundingClientRect().top < window.innerHeight) panel.classList.add('is-revealed');});
    element.classList.add('comic-motion-ready');
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
      if(entry.isIntersecting){entry.target.classList.add('is-revealed');observer.unobserve(entry.target);}
    }),{threshold:.08});
    panels.forEach(panel => observer.observe(panel));
    return () => observer.disconnect();
  },[data,classes.value]);

  if (learning.error?.status === 401) return <Navigate to="/login" replace state={{from:'/'}}/>;
  if (learning.error?.code === 'email_verification_required') return <Navigate to="/verify-email" replace state={{from:'/'}}/>;
  function reload(){setRefresh(value => value+1);}

  return <div ref={root} className="member-home">
    <PageMeta title="Beranda | Kekoding" seo={{robots:'noindex,nofollow'}}/>
    <header className="member-masthead">
      <div><span className="member-small-label"><FontAwesomeIcon icon={faTerminal} aria-hidden="true"/>Ruang belajarmu</span><h1>Halaman baru,<br className="member-mobile-break"/><span> ide baru.</span></h1><p>Halo, <strong>{user?.name || 'teman belajar'}</strong>. Mau ngoding apa hari ini?</p></div>
    </header>

    <div className="member-comic-layout">
      <section className={'member-lead member-panel '+(resume?'has-resume':'')} aria-labelledby="member-next-title" aria-busy={learning.loading}>
        <div className="member-lead-caption"><span><FontAwesomeIcon icon={resume?faPlay:faBookOpen} aria-hidden="true"/>{resume?'Lanjut dari sini':'Mulai ceritamu'}</span><span className="member-caption-rule" aria-hidden="true"/></div>
        <div className="member-lead-content">
          <div className="member-lead-copy">
            {learning.loading&&!data ? <><h2 id="member-next-title" className="reader-sr-only">Langkah belajar berikutnya</h2><div className="member-note-skeleton" aria-hidden="true"><i/><i/><i/></div></> : learning.error ? <><h2 id="member-next-title">Beranda belum bisa diperbarui.</h2><Failure message={learning.error.message} retry={reload}/></> : data ? <>
              <h2 id="member-next-title">{resume?resume.course.title:<>Satu konsep dulu.<br/><span>Lalu, coba kodenya.</span></>}</h2>
              <p className="member-lead-description">{resume?<><FontAwesomeIcon icon={faCode} aria-hidden="true"/>{resume.lesson.title}</>:data.statistics.enrolled_courses===0?'Pilih topik yang bikin penasaran. Dari baris pertama, sampai jadi sesuatu.':'Temukan topik baru untuk melanjutkan belajarmu.'}</p>
              {resume&&<Progress progress={resume.progress}/>}
              <Link className="member-button member-primary-action" to={resume?resumePath:'/courses'}><FontAwesomeIcon icon={resume?faPlay:faBookOpen} aria-hidden="true"/>{resume?'Lanjut belajar':'Temukan kelas'}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></Link>
            </> : null}
          </div>
          <div className="member-book-scene" aria-hidden="true"><div className="member-book-back"/><div className="member-comic-book"><span className="member-book-spine"/><span className="member-book-caption">BELAJAR. COBA. PAHAMI.</span><FontAwesomeIcon icon={faCode}/><span className="member-book-line"/><span className="member-book-brand">KEKODING<span>01</span></span></div></div>
        </div>
      </section>

      <section className="member-journal member-panel" aria-labelledby="member-journal-title" aria-busy={learning.loading}>
        <div className="member-journal-title"><h2 id="member-journal-title">Catatan progres</h2><FontAwesomeIcon icon={faBookmark} aria-hidden="true"/></div>
        <dl className="member-summary">{statistics.map(stat => <div key={stat.key}><dt><FontAwesomeIcon icon={stat.icon} aria-hidden="true"/>{stat.label}</dt><dd key={stat.key+':'+(data?.statistics[stat.key]??'pending')}>{data?data.statistics[stat.key]:learning.loading?<span className="member-counter-skeleton" aria-hidden="true"/>:'—'}</dd></div>)}</dl>
        <Link className="member-progress-link" to="/dashboard">Lihat progres belajarmu<FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></Link>
      </section>

      <section className="member-classroom member-panel" aria-labelledby="member-classes" aria-busy={learning.loading} data-reveal>
        <PanelHeading number="01" title="Kelas di rakmu" id="member-classes"><Link to="/dashboard">Belajarku<FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></Link></PanelHeading>
        {learning.loading&&!data&&<div className="member-classroom-skeleton" aria-hidden="true"><i/><i/></div>}
        {learning.error&&<p className="member-muted">Kelasmu akan ditampilkan setelah koneksi pulih.</p>}
        {data&&(data.recent_enrollments.length ? <ul className="member-enrollment-grid">{data.recent_enrollments.slice(0,3).map(enrollment => <li key={enrollment.id}>{enrollment.course.available ? <Link className="member-enrolled-card" to={classPath(enrollment.course)}><span className="member-enrolled-icon" aria-hidden="true"><FontAwesomeIcon icon={faBookOpen}/></span><div><h3>{enrollment.course.title}</h3><Progress progress={enrollment.progress}/></div><FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></Link> : <div className="member-enrolled-card is-unavailable"><span className="member-enrolled-icon" aria-hidden="true"><FontAwesomeIcon icon={faBookOpen}/></span><div><h3>Kelas sedang tidak tersedia</h3><p>Progres belajarmu tetap tersimpan.</p></div></div>}</li>)}</ul> : <div className="member-empty-shelf"><span className="member-shelf-books" aria-hidden="true"><i/><i/><i/></span><div><h3>Rakmu masih kosong.</h3><p>Kelas yang kamu ikuti akan tersusun di sini, lengkap dengan progresmu.</p><a href="#member-discover">Lihat pilihan kelas di bawah<FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></a></div></div>)}
      </section>

      <section className="member-activity member-panel" aria-labelledby="member-activity-title" data-reveal>
        <PanelHeading number="02" title="Jejak belajarmu" id="member-activity-title"/>
        {learning.loading&&!data&&<div className="member-activity-skeleton" aria-hidden="true"><i/><i/><i/></div>}
        {learning.error&&<p className="member-muted">Jejak aktivitas belum bisa ditampilkan.</p>}
        {data&&(data.recent_activity.length ? <ol className="member-activity-list">{data.recent_activity.slice(0,4).map(activity => {
          const label=activity.lesson?.available?activity.lesson.title:activity.course.available?activity.course.title:'Konten sedang tidak tersedia';
          const time=activity.occurred_at&&Number.isFinite(Date.parse(activity.occurred_at))?activityDate.format(new Date(activity.occurred_at)):null;
          return <li key={activity.id}><span className="member-activity-icon" aria-hidden="true"><FontAwesomeIcon icon={activityIcons[activity.type]||faClockRotateLeft}/></span><div><p>{activityLabels[activity.type]||'Aktivitas belajar'}</p><strong>{label}</strong>{time&&<time dateTime={activity.occurred_at}>{time}</time>}</div></li>;
        })}</ol> : <div className="member-activity-empty"><FontAwesomeIcon icon={faClockRotateLeft} aria-hidden="true"/><p>Belum ada jejak?<br/><span>Baris pertamamu menunggu.</span></p><small>Aktivitasmu tercatat saat mulai belajar.</small></div>)}
      </section>
    </div>

    <section className="member-section member-discover" aria-labelledby="member-discover" aria-busy={classes.loading} data-reveal>
      <PanelHeading number="03" title="Jelajahi kelas" id="member-discover"><Link to="/courses">Semua kelas<FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></Link></PanelHeading>
      {classes.loading&&!classes.value&&<div className="member-discover-grid" aria-hidden="true">{[1,2,3].map(item=><ClassCardSkeleton key={item}/>)}</div>}
      {classes.error&&<Failure message={classes.error.message} retry={reload}/>}
      {classes.value?.data.length===0&&<p className="member-no-classes">Kelas baru sedang disiapkan. Pilihannya akan muncul di sini setelah diterbitkan.</p>}
      {classes.value?.data.length>0&&<ul className="member-discover-grid" data-single={classes.value.data.length===1?'true':undefined}>{classes.value.data.map((course,index)=><li key={course.id} data-reveal style={{'--reveal-order':index}}><ClassCard course={course}/></li>)}</ul>}
    </section>

    <footer className="member-footer" aria-label="Footer Kekoding"><div><Link className="member-footer-brand" to="/"><span aria-hidden="true"><FontAwesomeIcon icon={faTerminal}/></span>Kekoding</Link><p>Belajar. Ngoding. Berkembang.</p></div><nav aria-label="Tautan belajar"><Link to="/courses">Kelas</Link><Link to="/dashboard">Belajarku</Link><Link to="/privacy">Privasi</Link><Link to="/terms">Ketentuan</Link></nav><a className="member-back-top" href="#main" aria-label="Kembali ke atas"><FontAwesomeIcon icon={faArrowUp} aria-hidden="true"/></a><p className="member-copyright">© {new Date().getFullYear()} Kekoding. Satu baris, satu langkah.</p></footer>
  </div>;
}
