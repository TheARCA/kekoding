import { useState } from 'react';
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faArrowRight, faCheck, faEnvelope, faEnvelopeOpenText, faKey, faLinkSlash, faLock } from '@fortawesome/free-solid-svg-icons';
import { AuthField } from './auth-field';
import { Captcha } from './captcha';
import { PageMeta } from './components';
import { request } from './api';
import { useSession } from './session';
import './auth.css';

export function ForgotPassword() {
  const location = useLocation();
  const [email, setEmail] = useState(location.state?.email || '');
  const [pending, setPending] = useState(false);
  const [sent, setSent] = useState(false);
  const [error, setError] = useState('');
  const [fieldError, setFieldError] = useState('');
  const [captcha, setCaptcha] = useState({ ready: false, token: '' });
  const [captchaReset, setCaptchaReset] = useState(0);

  async function submit(event) {
    event.preventDefault();
    if (pending || !captcha.ready) return;
    setPending(true);
    setError('');
    setFieldError('');
    try {
      await request('/auth/forgot-password', { method: 'POST', body: { email: email.trim(), captcha_token: captcha.token || undefined } });
      setSent(true);
    } catch (failure) {
      setFieldError(failure.fields?.email?.[0] || '');
      setError(failure.fields?.captcha_token?.[0] || (failure.status === 429 ? 'Terlalu banyak permintaan. Tunggu sebentar sebelum mencoba lagi.' : failure.message));
    } finally {
      setCaptchaReset((value) => value + 1);
      setPending(false);
    }
  }

  return <section className="auth-card auth-login auth-form-card auth-recovery" aria-labelledby="forgot-title">
    <PageMeta title="Lupa password | Kekoding" seo={{ robots: 'noindex,nofollow' }} />
    <span className="auth-state-icon" aria-hidden="true"><FontAwesomeIcon icon={sent ? faEnvelopeOpenText : faKey} /></span>
    <span className="register-form-kicker">Akses akunmu kembali</span>
    <h1 id="forgot-title">{sent ? 'Periksa emailmu' : 'Lupa password?'}</h1>
    {sent ? <>
      <p className="auth-description" role="status">Jika akun aktif terdaftar, tautan reset akan dikirim ke email ini.</p>
      <p className="auth-email-tag"><FontAwesomeIcon icon={faEnvelope} aria-hidden="true" />{email.trim()}</p>
      <p className="auth-hint">Periksa juga folder spam. Tautan berlaku satu jam dan hanya bisa digunakan sekali.</p>
      <button className="auth-secondary auth-full-button" type="button" onClick={() => { setSent(false); setError(''); }}>Gunakan email lain</button>
    </> : <>
      <p className="auth-description">Masukkan email akunmu. Kami akan mengirimkan tautan untuk membuat password baru.</p>
      <form onSubmit={submit} aria-busy={pending}>
        <fieldset disabled={pending}>
          <AuthField id="recovery-email" label="Email" icon={faEnvelope} placeholder="kamu@contoh.com" type="email" autoComplete="email" maxLength={254} required value={email} error={fieldError} onChange={(event) => { setEmail(event.target.value); setFieldError(''); }} />
          <Captcha onChange={setCaptcha} resetKey={captchaReset} />
          {error && <p className="auth-error" role="alert">{error}</p>}
          <button className="auth-submit register-submit" disabled={pending || !captcha.ready} type="submit"><span>{pending ? 'Mengirim…' : 'Kirim tautan reset'}</span><FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button>
        </fieldset>
      </form>
    </>}
    <Link className="auth-back-link" to="/login" state={{ email: email.trim(), from: location.state?.from }}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" />Kembali ke masuk</Link>
  </section>;
}

export function ResetPassword() {
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const signOut = useSession((state) => state.signOut);
  const email = params.get('email') || '';
  const token = params.get('token') || '';
  const [password, setPassword] = useState('');
  const [confirmation, setConfirmation] = useState('');
  const [pending, setPending] = useState(false);
  const [error, setError] = useState('');
  const [fields, setFields] = useState({});
  const [invalid, setInvalid] = useState(false);
  const invalidLink = invalid || !email || email.length > 254 || !token || token.length > 255;

  async function submit(event) {
    event.preventDefault();
    if (pending || invalidLink) return;
    setFields({});
    setError('');
    if (password !== confirmation) {
      setFields({ password_confirmation: ['Konfirmasi password belum cocok.'] });
      document.getElementById('reset-password_confirmation').focus();
      return;
    }
    setPending(true);
    try {
      await request('/auth/reset-password', { method: 'POST', body: { email, token, password, password_confirmation: confirmation } });
      signOut();
      navigate('/login', { replace: true, state: { passwordReset: true, email } });
    } catch (failure) {
      setFields(failure.fields || {});
      if (failure.fields?.token || failure.fields?.email) setInvalid(true);
      setError(failure.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar sebelum mencoba lagi.' : failure.message);
    } finally {
      setPending(false);
    }
  }

  return <section className="auth-card auth-login auth-form-card auth-recovery" aria-labelledby="reset-title">
    <PageMeta title="Reset password | Kekoding" seo={{ robots: 'noindex,nofollow' }} />
    <meta name="referrer" content="no-referrer" />
    <span className={'auth-state-icon' + (invalidLink ? ' auth-state-error' : '')} aria-hidden="true"><FontAwesomeIcon icon={invalidLink ? faLinkSlash : faLock} /></span>
    <span className="register-form-kicker">Password baru, langkah baru</span>
    <h1 id="reset-title">{invalidLink ? 'Tautan tidak berlaku' : 'Buat password baru'}</h1>
    {invalidLink ? <>
      <p className="auth-description" role="alert">Tautan reset tidak lengkap, sudah digunakan, atau kedaluwarsa. Minta tautan baru untuk melanjutkan.</p>
      <Link className="auth-submit auth-full-button" to="/forgot-password" state={{ email }}>Minta tautan baru</Link>
    </> : <>
      <p className="auth-description">Buat password baru untuk akunmu. Setelah disimpan, masuk kembali di perangkat yang kamu gunakan.</p>
      <p className="auth-email-tag"><FontAwesomeIcon icon={faEnvelope} aria-hidden="true" />{email}</p>
      <form onSubmit={submit} aria-busy={pending}>
        <fieldset disabled={pending}>
          <AuthField id="reset-password" label="Password baru" icon={faLock} type="password" placeholder="Buat password baru" autoComplete="new-password" minLength={12} maxLength={72} required value={password} hint="Minimal 12 karakter." error={fields.password?.[0]} onChange={(event) => setPassword(event.target.value)} />
          <AuthField id="reset-password_confirmation" label="Konfirmasi password" icon={faCheck} type="password" placeholder="Ulangi password baru" autoComplete="new-password" minLength={12} maxLength={72} required value={confirmation} error={fields.password_confirmation?.[0]} onChange={(event) => setConfirmation(event.target.value)} />
          {error && <p className="auth-error" role="alert">{error}</p>}
          <button className="auth-submit register-submit" type="submit"><span>{pending ? 'Menyimpan…' : 'Simpan password'}</span><FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button>
        </fieldset>
      </form>
    </>}
    <Link className="auth-back-link" to="/login" state={{ email }}><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" />Kembali ke masuk</Link>
  </section>;
}
