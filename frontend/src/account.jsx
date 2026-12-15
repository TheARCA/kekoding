import { useState } from 'react';
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faEnvelope, faLock, faTerminal } from '@fortawesome/free-solid-svg-icons';
import { request } from './api';
import { PageMeta } from './components';
import { useSession } from './session';
import './auth.css';
import { Captcha } from './captcha';
import { SocialAuth } from './social-auth';
import { AuthField } from './auth-field';
import { LoginOtp, rememberChallenge, restoreChallenge } from './login-otp';
import { rememberVerification } from './verification-state';

export { RequireAccount } from './require-account';

export function Login() {
  const location = useLocation();
  const [email, setEmail] = useState(location.state?.email || '');
  const [challenge, setChallenge] = useState(restoreChallenge);
  const [password, setPassword] = useState('');
  const [pending, setPending] = useState(false);
  const [error, setError] = useState('');
  const [captcha, setCaptcha] = useState({ ready: false, token: '' });
  const [captchaReset, setCaptchaReset] = useState(0);
  const signIn = useSession((state) => state.signIn);
  const currentUser = useSession(state => state.user), currentToken = useSession(state => state.token);
  const navigate = useNavigate();

  async function submit(event) {
    event.preventDefault();
    if (pending || !captcha.ready) return;
    setPending(true);
    setError('');
    try {
      const { data } = await request('/auth/login', { method: 'POST', body: { email, password, captcha_token: captcha.token || undefined } });
      if (data.requires_verification) {
        rememberChallenge(null); setChallenge(null); rememberVerification(data.verification); setPassword('');
        navigate('/verify-email',{replace:true,state:{email:data.verification.email,from:location.state?.from}});
      }
      else if (data.requires_otp) { rememberChallenge(data); setChallenge(data); setPassword(''); }
      else complete(data);
    } catch (failure) {
      setError(failure.fields?.captcha_token?.[0] || failure.fields?.email?.[0] || failure.fields?.password?.[0] || failure.message);
      setCaptchaReset((value) => value + 1);
    } finally {
      setPending(false);
    }
  }

  function complete(data) {
      if (!data?.user) throw new Error('Login belum selesai. Silakan coba kembali.');
      rememberChallenge(null);
      rememberVerification(null);
      setChallenge(null);
      signIn(data);
      const destination = location.state?.from;
      const safeDestination = typeof destination === 'string' && destination.startsWith('/') && !destination.startsWith('//') && !destination.includes('\\') && !/^\/(?:login|register|verify-email|forgot-password|reset-password)(?:[/?#]|$)/.test(destination);
      if (data.user.email_verified === false && !(safeDestination && destination.startsWith('/verify-email'))) {
        navigate('/verify-email', { replace: true, state: { from: safeDestination ? destination : undefined } });
      } else {
        navigate(safeDestination ? destination : data.user.role === 'admin' ? '/studio' : '/', { replace: true });
      }
  }
  function updateChallenge(data) { rememberChallenge(data); setChallenge(data); }
  if (currentToken && currentUser) {
    const destination=location.state?.from;
    const safe=typeof destination==='string' && destination.startsWith('/') && !destination.startsWith('//') && !destination.includes('\\') && !/^\/(?:login|register|verify-email|forgot-password|reset-password)(?:[/?#]|$)/.test(destination);
    return <Navigate replace to={currentUser.email_verified===false ? '/verify-email' : safe ? destination : currentUser.role==='admin' ? '/studio' : '/'} />;
  }
  if (challenge) return <LoginOtp challenge={challenge} updateChallenge={updateChallenge} onAuthenticated={complete} back={() => {rememberChallenge(null);setChallenge(null);setPassword('');setError('');setCaptchaReset(value=>value+1);}} />;

  return <section className="auth-card auth-login auth-form-card" aria-labelledby="login-title">
    <PageMeta title="Masuk | Kekoding" seo={{ robots: 'noindex,nofollow' }} />
    <span className="register-form-kicker"><FontAwesomeIcon icon={faTerminal} aria-hidden="true" /> Lanjutkan langkahmu</span>
    <h1 id="login-title">Masuk</h1>
    <p className="auth-switch">Belum punya akun? <Link to="/register" state={{ from: location.state?.from }}>Daftar<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link></p>
    {location.state?.registered && <p className="auth-success" role="status">Akun berhasil dibuat. Verifikasi emailmu sebelum masuk.</p>}
    {location.state?.verified && <p className="auth-success" role="status">Email berhasil diverifikasi. Masuk untuk mulai belajar.</p>}
    {location.state?.passwordReset && <p className="auth-success" role="status">Password berhasil diperbarui. Masuk dengan password barumu.</p>}
    {location.state?.passwordChanged && <p className="auth-success" role="status">Password berhasil diperbarui. Semua sesi telah keluar. Masuk dengan password baru.</p>}
    {location.state?.studio && <p>Masuk sebagai admin untuk membuka Kekoding Studio.</p>}
    {location.state?.from && <p>Masuk ke akunmu untuk melanjutkan belajar.</p>}
    <SocialAuth disabled={pending} />
    {location.state?.googleError && <p className="auth-error" role="alert">{location.state.googleError}</p>}
    <form onSubmit={submit} aria-busy={pending}>
      <fieldset disabled={pending}>
        <AuthField id="email" label="Email" icon={faEnvelope} placeholder="kamu@contoh.com" type="email" autoComplete="username" maxLength={254} required value={email} onChange={(event) => setEmail(event.target.value)} />
        <AuthField id="password" label="Password" icon={faLock} placeholder="Password akunmu" type="password" autoComplete="current-password" required value={password} onChange={(event) => setPassword(event.target.value)}
          action={<Link className="auth-field-link" to="/forgot-password" state={{ email, from: location.state?.from }}>Lupa password?<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link>} />
        <Captcha onChange={setCaptcha} resetKey={captchaReset} />
        {error && <p className="auth-error" role="alert">{error}</p>}
        <button className="auth-submit register-submit" disabled={pending || !captcha.ready} type="submit"><span>{pending ? 'Sedang masuk…' : 'Masuk'}</span><FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button>
      </fieldset>
    </form>
  </section>;
}
