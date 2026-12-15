import { useCallback, useEffect, useRef, useState } from 'react';
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faEnvelope, faEnvelopeOpenText, faRotateRight } from '@fortawesome/free-solid-svg-icons';
import { request } from './api';
import { PageMeta } from './components';
import { useSession } from './session';
import { rememberChallenge } from './login-otp';
import { rememberVerification, restoreVerification } from './verification-state';
import './auth.css';

export function VerifyEmail() {
  const location = useLocation(), navigate = useNavigate(), [params] = useSearchParams();
  const [ticket, setTicket] = useState(restoreVerification), [pending, setPending] = useState(false);
  const [message, setMessage] = useState(''), [error, setError] = useState(''), [stale, setStale] = useState(false), [refresh, setRefresh] = useState(0), [now, setNow] = useState(Date.now());
  const finishing = useRef(false);
  const hasLink = ['id', 'hash', 'expires', 'signature'].every(key => params.get(key));
  const linkKey = hasLink ? params.toString() : '';
  const wait = Math.max(0, Math.ceil((Date.parse(ticket?.resend_available_at || '') - now) / 1000)) || 0;

  const finish = useCallback(email => {
    if (finishing.current) return;
    finishing.current = true;
    // An old verification tab/link must never revoke an existing login.
    const session = useSession.getState();
    if (session.token && session.user?.email === email && session.user.email_verified === false) {
      session.updateUser({...session.user,email_verified:true});
    }
    rememberChallenge(null); rememberVerification(null);
    navigate('/login', {replace:true,state:{verified:true,email,from:location.state?.from}});
  }, [navigate, location.state?.from]);

  useEffect(() => {
    const timer = setInterval(() => setNow(Date.now()), 1000);
    return () => clearInterval(timer);
  }, []);

  useEffect(() => {
    if (!hasLink) return;
    const controller = new AbortController(); setPending(true); setError('');
    const query = new URLSearchParams({expires:params.get('expires'),signature:params.get('signature')});
    request('/auth/email/verify/'+encodeURIComponent(params.get('id'))+'/'+encodeURIComponent(params.get('hash'))+'?'+query, {signal:controller.signal,sessionless:true})
      .then(({data}) => { if (!controller.signal.aborted) finish(data.email); })
      .catch(failure => { if(!controller.signal.aborted)setError(failure.status===403?'Tautan tidak valid atau sudah kedaluwarsa. Minta email verifikasi baru.':failure.message); })
      .finally(() => { if(!controller.signal.aborted)setPending(false); });
    return () => controller.abort();
  }, [linkKey, refresh, finish]);

  useEffect(() => {
    if (hasLink || !ticket?.token || stale) return;
    let active=true, inFlight=false, timer;
    const controller=new AbortController();
    async function check() {
      if(!active||inFlight)return;
      if(document.hidden){timer=setTimeout(check,5000);return;}
      inFlight=true;
      try {
        const {data}=await request('/auth/email/verification/status',{method:'POST',body:{verification_token:ticket.token},signal:controller.signal,sessionless:true});
        if(!active)return;
        if(data.email_verified){await finish(data.email);return;}
        setError('');
        setTicket(current=>{const next={...current,resend_available_at:data.resend_available_at};rememberVerification(next);return next;});
      } catch(failure) {
        if(active){setError(failure.message);if(failure.status===410)setStale(true);}
      } finally {inFlight=false;if(active&&!finishing.current)timer=setTimeout(check,5000);}
    }
    const visible=()=>{if(!document.hidden){clearTimeout(timer);check();}};
    check();document.addEventListener('visibilitychange',visible);window.addEventListener('focus',visible);
    return()=>{active=false;clearTimeout(timer);controller.abort();document.removeEventListener('visibilitychange',visible);window.removeEventListener('focus',visible);};
  }, [hasLink, ticket?.token, stale, refresh, finish]);

  async function resend() {
    if(pending||wait>0||!ticket||stale)return;
    setPending(true);setError('');setMessage('');
    try {
      const {data}=await request('/auth/email/verification/resend',{method:'POST',body:{verification_token:ticket.token},sessionless:true});
      if(data.email_verified){await finish(data.email);return;}
      const next={...ticket,email_sent:true,resend_available_at:data.resend_available_at};setTicket(next);rememberVerification(next);
      setMessage('Email verifikasi sudah dikirim. Periksa kotak masuk atau folder spam.');
    } catch(failure) {
      setError(failure.message);
      if(failure.status===410)setStale(true);
      if(failure.status===429){const next={...ticket,resend_available_at:new Date(Date.now()+Math.max(1,Number(failure.retryAfter)||60)*1000).toISOString()};setTicket(next);rememberVerification(next);}
    } finally {setPending(false);setNow(Date.now());}
  }

  return <section className="auth-card auth-login auth-form-card auth-recovery" aria-labelledby="verification-title" aria-busy={pending}>
    <PageMeta title="Verifikasi email | Kekoding" seo={{robots:'noindex,nofollow'}}/><meta name="referrer" content="no-referrer"/>
    <span className="auth-state-icon" aria-hidden="true"><FontAwesomeIcon icon={faEnvelopeOpenText}/></span>
    <span className="register-form-kicker">Satu langkah lagi</span>
    <h1 id="verification-title">{hasLink&&!error?'Memverifikasi email…':'Verifikasi email'}</h1>
    {(ticket?.email||location.state?.email)&&<p className="auth-email-tag"><FontAwesomeIcon icon={faEnvelope} aria-hidden="true"/>{ticket?.email||location.state?.email}</p>}
    {ticket?.email_sent===false&&<p className="auth-error" role="alert">Akunmu sudah dibuat, tetapi email belum terkirim. Gunakan kirim ulang setelah tersedia.</p>}
    {error&&<p className="auth-error" role="alert">{error}</p>}
    {message&&<p className="auth-success" role="status">{message}</p>}
    {(ticket||hasLink)&&!stale?<>
      <p className="auth-description">{hasLink?'Tautan emailmu sedang diperiksa. Setelah berhasil, kamu akan diarahkan ke halaman masuk.':'Buka email dari Kekoding dan klik Verifikasi email untuk mengaktifkan akunmu.'}</p>
      {!hasLink&&<p className="auth-hint">Halaman ini akan otomatis berpindah ke halaman masuk setelah email terverifikasi.</p>}
      <div className="auth-actions">
        {ticket&&<button type="button" className="auth-secondary" disabled={pending||wait>0} onClick={resend}>{pending?'Memproses…':wait>0?'Kirim ulang dalam '+wait+' detik':'Kirim ulang email'}</button>}
        <button type="button" className="auth-password-toggle auth-refresh-button" disabled={pending} onClick={()=>setRefresh(value=>value+1)}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true"/>{hasLink?'Coba verifikasi kembali':'Saya sudah verifikasi'}</button>
      </div>
      <p className="auth-hint auth-verification-hint">Belum menemukan emailnya? Periksa folder spam. Tautan berlaku satu jam.</p>
    </>:<p className="auth-description">Daftar atau masuk kembali untuk meminta email verifikasi baru.</p>}
    <Link className="auth-field-link" to="/login" state={{email:ticket?.email||location.state?.email,from:location.state?.from}}>Kembali ke halaman masuk<FontAwesomeIcon icon={faArrowRight} aria-hidden="true"/></Link>
    {!ticket&&!hasLink&&<p className="auth-switch">Belum punya akun? <Link to="/register">Daftar</Link></p>}
  </section>;
}
