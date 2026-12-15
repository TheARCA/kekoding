import { useState } from 'react';
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faBookmark, faBookOpen, faCheck, faCode, faEnvelope, faEye, faEyeSlash, faFlagCheckered, faLock, faTerminal, faUser } from '@fortawesome/free-solid-svg-icons';
import { request } from './api';
import { PageMeta } from './components';
import { useSession } from './session';
import './auth.css';
import { Captcha } from './captcha';
import { SocialAuth } from './social-auth';
import { rememberVerification } from './verification-state';
import { rememberChallenge } from './login-otp';

const fields = [
  { name: 'name', label: 'Nama', icon: faUser, placeholder: 'Nama panggilanmu', type: 'text', autoComplete: 'name', maxLength: 255 },
  { name: 'email', label: 'Email', icon: faEnvelope, placeholder: 'kamu@contoh.com', type: 'email', autoComplete: 'email', maxLength: 254 },
  { name: 'password', label: 'Password', icon: faLock, placeholder: 'Buat password', type: 'password', autoComplete: 'new-password', minLength: 12, maxLength: 72 },
  { name: 'password_confirmation', label: 'Konfirmasi password', icon: faCheck, placeholder: 'Ulangi password', type: 'password', autoComplete: 'new-password', minLength: 12, maxLength: 72 },
];

export function Register() {
  const token = useSession((state) => state.token);
  const user = useSession((state) => state.user);
  const navigate = useNavigate();
  const location = useLocation();
  const [values, setValues] = useState({ name: '', email: '', password: '', password_confirmation: '' });
  const [errors, setErrors] = useState({});
  const [error, setError] = useState('');
  const [pending, setPending] = useState(false);
  const [visiblePasswords, setVisiblePasswords] = useState({});
  const [captcha, setCaptcha] = useState({ ready: false, token: '' });
  const [captchaReset, setCaptchaReset] = useState(0);

  if (token) return <Navigate to={user?.email_verified === false ? '/verify-email' : user?.role === 'admin' ? '/studio' : '/'} replace />;

  function updateField(event) {
    const { name, value } = event.target;
    setValues((current) => ({ ...current, [name]: value }));
    setErrors((current) => ({ ...current, [name]: undefined }));
    setError('');
  }

  async function submit(event) {
    event.preventDefault();
    if (pending || !captcha.ready) return;
    setError('');
    setErrors({});
    if (values.password !== values.password_confirmation) {
      setErrors({ password_confirmation: ['Konfirmasi password belum cocok.'] });
      document.getElementById('register-password_confirmation').focus();
      return;
    }
    setPending(true);
    try {
      const { data, verification } = await request('/auth/register', {
        method: 'POST',
        body: { ...values, name: values.name.trim(), email: values.email.trim(), captcha_token: captcha.token || undefined },
      });
      rememberChallenge(null);
      rememberVerification(verification);
      navigate('/verify-email', {
        replace: true,
        state: { registered: true, email: data.email, from: location.state?.from },
      });
    } catch (failure) {
      const fieldErrors = failure.fields || {};
      const firstField = Object.keys(fieldErrors)[0];
      setErrors(fieldErrors);
      setError(fieldErrors.captcha_token?.[0] || (firstField ? 'Periksa kembali isian yang ditandai.' : failure.status ? failure.message : 'Gagal terhubung. Periksa koneksi lalu coba lagi.'));
      document.getElementById('register-' + firstField)?.focus();
      setCaptchaReset((value) => value + 1);
    } finally {
      setPending(false);
    }
  }

  return <section className="auth-register" aria-labelledby="register-title">
    <PageMeta title="Buat akun | Kekoding" seo={{ robots: 'noindex,nofollow' }} />
    <aside className="auth-intro">
      <span className="register-kicker"><FontAwesomeIcon icon={faBookmark} aria-hidden="true" /> Catatan belajarmu</span>
      <div className="register-intro-copy">
        <h2>Simpan progres.<br /><span>Lanjut kapan saja.</span></h2>
        <p>Satu akun untuk mengikuti kelas, mengerjakan latihan, dan melihat perkembangan belajarmu.</p>
      </div>
      <div className="register-art" aria-hidden="true">
        <div className="register-editor">
          <div className="register-editor-bar"><span><FontAwesomeIcon icon={faTerminal} /> index.html</span><span className="register-editor-dots"><i /><i /><i /></span></div>
          <div className="register-code">
            <div><span>1</span><code>&lt;body&gt;</code></div>
            <div><span>2</span><code>&nbsp; &lt;h1&gt;<b>Hello World!</b>&lt;/h1&gt;</code></div>
            <div><span>3</span><code>&lt;/body&gt;</code></div>
          </div>
        </div>
        <div className="register-save-note"><span><FontAwesomeIcon icon={faBookmark} /></span><div>Langkah kecil hari ini.<br /><strong>Bekal untuk besok.</strong></div><FontAwesomeIcon icon={faCheck} /></div>
        <span className="register-spark register-spark-one">✦</span><span className="register-spark register-spark-two">✦</span>
      </div>
      <div className="register-features"><span><FontAwesomeIcon icon={faBookOpen} aria-hidden="true" /> Kelas</span><span><FontAwesomeIcon icon={faCode} aria-hidden="true" /> Latihan</span><span><FontAwesomeIcon icon={faFlagCheckered} aria-hidden="true" /> Progres</span></div>
    </aside>
    <div className="auth-card register-card">
      <span className="register-form-kicker"><FontAwesomeIcon icon={faUser} aria-hidden="true" />Mulai dari sini</span>
      <h1 id="register-title">Buat akun</h1>
      <p className="auth-switch">Sudah punya akun? <Link to="/login" state={{ from: location.state?.from }}>Masuk<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link></p>
      <SocialAuth disabled={pending} />
      <form onSubmit={submit} aria-busy={pending}>
        <fieldset disabled={pending}>
          {fields.map((field) => {
            const { label, icon, ...inputProps } = field;
            const fieldError = errors[field.name]?.[0];
            const hint = field.name === 'password' ? 'register-password-hint' : undefined;
            const isPassword = field.type === 'password';
            const visible = Boolean(visiblePasswords[field.name]);
            const toggleLabel = (visible ? 'Sembunyikan ' : 'Tampilkan ') + label.toLowerCase();
            return <div className="auth-field" key={field.name}>
              <label htmlFor={'register-' + field.name}>{label}</label>
              <div className={'register-input' + (isPassword ? ' register-input-password' : '')}>
                <span className="register-input-icon" aria-hidden="true"><FontAwesomeIcon icon={icon} /></span>
                <input
                  {...inputProps}
                  id={'register-' + field.name}
                  type={isPassword && visible ? 'text' : field.type}
                  value={values[field.name]}
                  onChange={updateField}
                  required
                  aria-invalid={Boolean(fieldError)}
                  aria-describedby={[hint, fieldError && 'register-' + field.name + '-error'].filter(Boolean).join(' ') || undefined}
                />
                {isPassword && <button
                  className="register-password-toggle"
                  type="button"
                  aria-label={toggleLabel}
                  title={toggleLabel}
                  aria-pressed={visible}
                  aria-controls={'register-' + field.name}
                  onClick={() => setVisiblePasswords((current) => ({ ...current, [field.name]: !current[field.name] }))}
                ><FontAwesomeIcon key={visible ? 'visible' : 'hidden'} icon={visible ? faEyeSlash : faEye} aria-hidden="true" /></button>}
              </div>
              {hint && <p className="auth-hint" id={hint}>Minimal 12 karakter.</p>}
              {fieldError && <p className="auth-field-error" id={'register-' + field.name + '-error'}>{fieldError}</p>}
            </div>;
          })}
          <p className="auth-hint">Dengan membuat akun, kamu menyetujui <Link to="/terms">ketentuan penggunaan</Link> dan telah membaca <Link to="/privacy">informasi privasi</Link>.</p>
          <Captcha onChange={setCaptcha} resetKey={captchaReset} />
          {error && <p className="auth-error" role="alert">{error}</p>}
          <button className="auth-submit register-submit" type="submit" disabled={!captcha.ready}><span>{pending ? 'Membuat akun…' : 'Buat akun'}</span><FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button>
        </fieldset>
      </form>
    </div>
  </section>;
}
