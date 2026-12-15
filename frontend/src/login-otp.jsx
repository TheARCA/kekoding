import { useEffect, useRef, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faArrowRight, faEnvelope, faShieldHalved } from '@fortawesome/free-solid-svg-icons';
import { request } from './api';
import { PageMeta } from './components';
import { AuthField } from './auth-field';
import './login-otp.css';

const storageKey = 'kekoding-login-challenge';
export function rememberChallenge(value) {
  try { if (value) sessionStorage.setItem(storageKey, JSON.stringify(value)); else sessionStorage.removeItem(storageKey); } catch { /* Optional refresh recovery. */ }
}
export function restoreChallenge() {
  try {
    const value = JSON.parse(sessionStorage.getItem(storageKey));
    if (value?.requires_otp && /^[a-f0-9]{64}$/.test(value.challenge_token) && Date.parse(value.expires_at) > Date.now()) return value;
  } catch { /* Invalid/expired metadata never authenticates an account. */ }
  rememberChallenge(null);
  return null;
}

export function LoginOtp({ challenge, updateChallenge, onAuthenticated, back }) {
  const [code, setCode] = useState(''), [busy, setBusy] = useState(''), [error, setError] = useState(''), [notice, setNotice] = useState('');
  const [now, setNow] = useState(Date.now()), [retryAt, setRetryAt] = useState(0), [closed, setClosed] = useState(false);
  const locked = useRef(false), codeInput = useRef(null);
  const expires = Math.max(0, Math.ceil((Date.parse(challenge.expires_at) - now) / 1000));
  const resend = Math.max(0, Math.ceil((Math.max(Date.parse(challenge.resend_available_at), retryAt) - now) / 1000));
  const expired = expires === 0, unavailable = closed || expired;
  useEffect(() => {
    const timer = setInterval(() => setNow(Date.now()), 1000);
    const tick = () => setNow(Date.now());
    document.addEventListener('visibilitychange', tick);
    codeInput.current?.focus();
    return () => { clearInterval(timer); document.removeEventListener('visibilitychange', tick); };
  }, []);

  async function run(kind) {
    if (locked.current || unavailable || (kind === 'resend' && resend > 0) || (kind === 'verify' && code.length !== 6)) return;
    locked.current = true; setBusy(kind); setError(''); setNotice('');
    try {
      const { data } = await request(kind === 'verify' ? '/auth/login/otp' : '/auth/login/otp/resend', {
        method: 'POST', body: { challenge_token: challenge.challenge_token, ...(kind === 'verify' ? { code } : {}) },
      });
      if (kind === 'verify') onAuthenticated(data);
      else { updateChallenge(data); setCode(''); setNotice('Kode baru sudah dikirim. Gunakan kode pada email terbaru.'); codeInput.current?.focus(); }
    } catch (failure) {
      // An interrupted response may have committed the login already. Check the cookie session once.
      if (kind === 'verify' && (!failure.status || failure.status >= 500)) {
        try { const { data } = await request('/auth/me'); onAuthenticated({ user: data, token_type: 'Session' }); return; } catch { /* Show the original error. */ }
      }
      setError(failure.fields?.code?.[0] || failure.message);
      if ([401, 410].includes(failure.status) || (kind === 'verify' && failure.status === 429)) setClosed(true);
      if (failure.status === 429) setRetryAt(Date.now() + Math.max(1, Number(failure.retryAfter) || 60) * 1000);
      if (failure.status === 422) codeInput.current?.select();
    } finally { locked.current = false; setBusy(''); setNow(Date.now()); }
  }

  return <section className="auth-card auth-login auth-form-card auth-otp" aria-labelledby="otp-title">
    <PageMeta title="Kode login | Kekoding" seo={{ robots: 'noindex,nofollow' }} />
    <span className="register-form-kicker"><FontAwesomeIcon icon={faShieldHalved} aria-hidden="true" />Verifikasi login</span>
    <h1 id="otp-title">Periksa emailmu.</h1>
    <p className="auth-otp-intro">Masukkan kode 6 digit yang dikirim ke <strong>{challenge.email_hint}</strong>.</p>
    <div className="auth-otp-destination"><FontAwesomeIcon icon={faEnvelope} aria-hidden="true" /><span>Password sudah diperiksa.<br />Satu langkah lagi untuk masuk.</span></div>
    <form onSubmit={event => { event.preventDefault(); run('verify'); }} aria-busy={Boolean(busy)}>
      <fieldset disabled={Boolean(busy) || unavailable}>
        <AuthField id="login-otp" label="Kode verifikasi" icon={faShieldHalved} type="text" inputMode="numeric" autoComplete="one-time-code" required pattern="[0-9]{6}" maxLength={6} placeholder="000000" value={code} onChange={event => setCode(event.target.value.replace(/\D/g, '').slice(0, 6))} ref={codeInput} />
        <p className="auth-hint auth-otp-expiry">Berlaku selama <strong>{Math.floor(expires / 60)}:{String(expires % 60).padStart(2, '0')}</strong></p>
        <button type="submit" className="auth-submit register-submit" disabled={Boolean(busy) || unavailable || code.length !== 6}><span>{busy === 'verify' ? 'Memeriksa kode…' : 'Verifikasi dan masuk'}</span><FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button>
      </fieldset>
    </form>
    {error && <p className="auth-error" role="alert">{error}</p>}
    {expired && !closed && <p className="auth-error" role="alert">Kode sudah kedaluwarsa. Masuk kembali untuk meminta kode baru.</p>}
    {notice && <p className="auth-success" role="status">{notice}</p>}
    <div className="auth-otp-resend"><p>Belum menerima kode? Periksa juga folder spam.</p><button type="button" disabled={Boolean(busy) || unavailable || resend > 0} onClick={() => run('resend')}>{busy === 'resend' ? 'Mengirim kode…' : resend > 0 ? 'Kirim ulang dalam ' + resend + ' detik' : 'Kirim ulang kode'}</button></div>
    <button type="button" className="auth-otp-back" disabled={Boolean(busy)} onClick={back}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" />{unavailable ? 'Masuk kembali' : 'Gunakan akun lain'}</button>
  </section>;
}
