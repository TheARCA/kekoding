import { useEffect, useRef, useState } from 'react';
import { flushSync } from 'react-dom';
import { Link, Navigate, useLocation } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faArrowRight, faCheck, faCircle, faCircleCheck, faCode, faEnvelope, faGraduationCap, faKey, faLock, faRotateRight, faShieldHalved, faTerminal, faUser } from '@fortawesome/free-solid-svg-icons';
import { PageMeta } from './components';
import { AuthField } from './auth-field';
import { request } from './api';
import { useApi } from './use-api';
import { useSession } from './session';
import './auth.css';
import './profile.css';
import { IdenticonAvatar } from './avatar';
import { SocialAuth } from './social-auth';

export function Profile() {
  const token = useSession(state => state.token);
  const updateUser = useSession(state => state.updateUser);
  const signOut = useSession(state => state.signOut);
  const [refresh, setRefresh] = useState(0);
  const [exitState, setExitState] = useState(null);
  const result = useApi(token ? '/auth/me?profile_refresh=' + refresh : null, token);
  const unauthorized = [401, 403].includes(result.error?.status);
  useEffect(() => {
    if (useSession.getState().token !== token) return;
    if (unauthorized) signOut();
    else if (result.value?.data) updateUser(result.value.data);
  }, [result.value, unauthorized, token, signOut, updateUser]);

  function exitToLogin(state) {
    // Keep the intended message through the synchronous session clear and router transition.
    flushSync(() => setExitState(state));
    signOut();
  }
  if (exitState) return <Navigate to="/login" replace state={exitState} />;
  if (!token || unauthorized) return <Navigate to="/login" replace state={{ from: '/profile' }} />;
  return <div className="account-profile">
    <PageMeta title="Profil akun | Kekoding" seo={{ robots: 'noindex,nofollow' }} />
    <Link className="profile-back" to="/"><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" />Kembali ke beranda</Link>
    <header className="profile-page-heading"><h1>Profil akun</h1><p>Atur nama dan keamanan akunmu.</p></header>
    {result.loading ? <div className="profile-loading" role="status"><span className="profile-sr-only">Menyiapkan profil akun</span><i /><div><i /></div></div> : result.error ? <section className="profile-card profile-load-error" role="alert"><h2>Profil belum bisa dibuka.</h2><p>Periksa koneksi lalu coba lagi.</p><button className="profile-action profile-secondary" type="button" onClick={() => setRefresh(value => value + 1)}><FontAwesomeIcon icon={faRotateRight} aria-hidden="true" />Coba lagi</button></section> : result.value && <ProfileForms key={token + ':' + result.value.data.id} user={result.value.data} token={token} onExit={exitToLogin} />}
  </div>;
}

function ProfileForms({ user, token, onExit }) {
  const { hash, key: locationKey } = useLocation();
  const [section, setSection] = useState(hash === '#account-security' ? 'security' : 'information');
  useEffect(() => { setSection(hash === '#account-security' ? 'security' : 'information'); }, [hash, locationKey]);
  const updateUser = useSession(state => state.updateUser);
  const [profile, setProfile] = useState(user);
  const [name, setName] = useState(user.name);
  const [passwords, setPasswords] = useState({ current_password: '', password: '', password_confirmation: '' });
  const [fields, setFields] = useState({});
  const [nameError, setNameError] = useState('');
  const [passwordError, setPasswordError] = useState('');
  const [saved, setSaved] = useState(false);
  const [pending, setPending] = useState(null);
  const [uncertain, setUncertain] = useState(false);
  const [cooldown, setCooldown] = useState(0);
  const [now, setNow] = useState(Date.now());
  const lock = useRef(false);
  const operation = useRef(null);
  const active = useRef(false);
  const remaining = Math.max(0, Math.ceil((cooldown - now) / 1000));
  const dirty = name.trim() !== profile.name;
  const enoughCharacters = Array.from(passwords.password).length >= 12;
  const confirmationMatches = Boolean(passwords.password_confirmation) && passwords.password_confirmation === passwords.password;
  useEffect(() => { if (hash === '#account-security') setSection('security'); else if (hash === '#account-information') setSection('information'); }, [hash]);
  useEffect(() => { active.current = true; return () => { active.current = false; operation.current?.abort(); }; }, []);
  useEffect(() => {
    if (cooldown <= Date.now()) return;
    const timer = setInterval(() => { const time = Date.now(); setNow(time); if (time >= cooldown) clearInterval(timer); }, 1000);
    return () => clearInterval(timer);
  }, [cooldown]);
  const currentSession = () => active.current && useSession.getState().token === token;
  function expire(error) {
    if (![401, 403].includes(error.status)) return false;
    onExit({ from: '/profile' }); return true;
  }
  function focusField(errors) {
    const first = Object.keys(errors)[0];
    requestAnimationFrame(() => document.getElementById('profile-' + first)?.focus());
  }
  function waitForRateLimit(error) {
    const seconds = /^\d+$/.test(error.retryAfter || '') ? Math.min(Number(error.retryAfter), 86400) : 60;
    const time = Date.now(); setNow(time); setCooldown(time + seconds * 1000);
  }

  async function saveName(event) {
    event.preventDefault();
    if (lock.current || !dirty || Date.now() < cooldown) return;
    const value = name.trim();
    if (!value) { setFields({ name: ['Nama wajib diisi.'] }); focusField({ name: true }); return; }
    lock.current = true; setPending('name'); setNameError(''); setSaved(false); setFields({});
    const controller = new AbortController(); operation.current = controller;
    try {
      const response = await request('/auth/me', { method: 'PATCH', token, body: { name: value }, signal: controller.signal });
      if (!currentSession() || controller.signal.aborted) return;
      setProfile(response.data); setName(response.data.name); updateUser(response.data); setSaved(true);
    } catch (error) {
      if (!currentSession() || controller.signal.aborted || expire(error)) return;
      if (error.status === 422) { setFields(error.fields); focusField(error.fields); }
      else if (error.status === 429) { waitForRateLimit(error); setNameError('Perubahan terlalu sering dikirim. Tunggu sebentar lalu coba lagi.'); }
      else setNameError('Nama belum berhasil disimpan. Periksa koneksi lalu coba lagi.');
    } finally { lock.current = false; if (currentSession()) setPending(null); }
  }

  function validatePasswords() {
    const errors = {};
    if (!passwords.current_password) errors.current_password = ['Masukkan password saat ini.'];
    if (Array.from(passwords.password).length < 12) errors.password = ['Gunakan minimal 12 karakter.'];
    else if (new TextEncoder().encode(passwords.password).length > 72) errors.password = ['Password terlalu panjang. Batasnya 72 byte; karakter beraksen dan emoji dapat memakai lebih dari satu byte.'];
    else if (passwords.password === passwords.current_password) errors.password = ['Gunakan password yang berbeda dari password saat ini.'];
    if (passwords.password !== passwords.password_confirmation) errors.password_confirmation = ['Konfirmasi password belum sama.'];
    return errors;
  }

  async function changePassword(event) {
    event.preventDefault();
    if (lock.current || uncertain || Date.now() < cooldown) return;
    const errors = validatePasswords();
    if (Object.keys(errors).length) { setFields(errors); focusField(errors); return; }
    lock.current = true; setPending('password'); setPasswordError(''); setFields({});
    const controller = new AbortController(); operation.current = controller;
    try {
      await request('/auth/password', { method: 'PUT', token, body: passwords, signal: controller.signal });
      if (!currentSession() || controller.signal.aborted) return;
      setPasswords({ current_password: '', password: '', password_confirmation: '' });
      onExit({ passwordChanged: true, email: profile.email, from: '/profile' });
    } catch (error) {
      if (!currentSession() || controller.signal.aborted || expire(error)) return;
      if (error.status === 422) { setFields(error.fields); focusField(error.fields); }
      else if (error.status === 429) { waitForRateLimit(error); setPasswordError('Percobaan terlalu sering. Tunggu sebelum mengganti password kembali.'); }
      else {
        setPasswords({ current_password: '', password: '', password_confirmation: '' });
        setUncertain(true); setPasswordError('Hasil perubahan password belum terkonfirmasi. Masuk ulang untuk memeriksa akunmu; jika permintaan tadi tersimpan, gunakan password baru.');
      }
    } finally { lock.current = false; if (currentSession()) setPending(null); }
  }

  return <div className="profile-layout">
    <aside className="profile-identity" aria-label="Ringkasan akun">
      <div className="profile-identity-cover"><span><FontAwesomeIcon icon={faTerminal} aria-hidden="true" />Kekoding</span><FontAwesomeIcon className="profile-cover-code" icon={faCode} aria-hidden="true" /></div>
      <div className="profile-identity-body"><div className="profile-avatar"><span className="profile-initials" aria-hidden="true"><IdenticonAvatar user={profile}/></span>{profile.email_verified && <span className="profile-avatar-verified" title="Email terverifikasi"><FontAwesomeIcon icon={faCheck} aria-hidden="true" /><span className="profile-sr-only">Email terverifikasi</span></span>}</div><h2>{profile.name}</h2><span className="profile-role"><FontAwesomeIcon icon={profile.role === 'admin' ? faShieldHalved : faGraduationCap} aria-hidden="true" />{profile.role === 'admin' ? 'Administrator' : 'Pelajar'}</span>
        <div className="profile-identity-footer"><Link className="profile-learning-link" to={profile.role === 'admin' ? '/studio' : '/dashboard'}>{profile.role === 'admin' ? 'Buka Studio' : 'Buka Belajarku'}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link></div>
      </div>
    </aside>
    <div className="profile-settings">
      <div className="profile-tabs" role="tablist" aria-label="Pengaturan akun">{[{ id: 'information', label: 'Informasi akun', icon: faUser }, { id: 'security', label: 'Keamanan', icon: faLock }].map((item, index) => <button key={item.id} type="button" role="tab" id={'profile-tab-' + item.id} aria-selected={section === item.id} aria-controls={'account-' + item.id} tabIndex={section === item.id ? 0 : -1} disabled={Boolean(pending)} onClick={() => setSection(item.id)} onKeyDown={event => {
        if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) { event.preventDefault(); const target = event.key === 'Home' ? 'information' : event.key === 'End' ? 'security' : item.id === 'information' ? 'security' : 'information'; setSection(target); document.getElementById('profile-tab-' + target)?.focus(); }
      }}><span aria-hidden="true">0{index + 1}</span><FontAwesomeIcon icon={item.icon} aria-hidden="true" />{item.label}</button>)}</div>
      <section className="profile-card" id="account-information" role="tabpanel" aria-labelledby="profile-tab-information" hidden={section !== 'information'}><header><span className="profile-section-icon"><FontAwesomeIcon icon={faUser} aria-hidden="true" /></span><div><h2 id="profile-information-title">Informasi akun</h2><p>Nama yang tampil saat kamu belajar.</p></div></header>
        <form onSubmit={saveName} aria-busy={pending === 'name'}><fieldset disabled={Boolean(pending)}><AuthField id="profile-name" label="Nama" icon={faUser} autoComplete="nickname" required maxLength={255} value={name} error={fields.name?.[0]} onChange={event => { setName(event.target.value); setSaved(false); setFields(previous => ({ ...previous, name: undefined })); }} />
          <dl className="profile-facts"><div className="profile-email-fact"><dt><FontAwesomeIcon icon={faEnvelope} aria-hidden="true" />Email akun</dt><dd>{profile.email}</dd><dd className="profile-email-caption">Untuk masuk dan menerima email dari Kekoding.</dd></div><div className="profile-verification-fact"><dt>Status email</dt><dd className="profile-verification"><span className={profile.email_verified ? 'profile-is-verified' : undefined}><FontAwesomeIcon icon={profile.email_verified ? faCircleCheck : faEnvelope} aria-hidden="true" />{profile.email_verified ? 'Sudah terverifikasi' : 'Belum terverifikasi'}</span>{!profile.email_verified && <Link className="profile-action profile-secondary" to="/verify-email" state={{ from: '/profile' }}>Verifikasi email<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link>}</dd></div></dl>
          <div className="profile-save-bar"><span className="profile-save-note">{dirty ? 'Perubahan belum disimpan.' : 'Nama digunakan di seluruh Kekoding.'}</span><div className="profile-form-actions">{dirty && <button type="button" className="profile-action profile-secondary" onClick={() => { setName(profile.name); setNameError(''); setFields({}); }}>Batal</button>}<button type="submit" className="profile-action" disabled={Boolean(pending) || !dirty || remaining > 0}>{pending === 'name' ? 'Menyimpan…' : remaining ? 'Tunggu ' + remaining + ' dtk' : 'Simpan nama'}<FontAwesomeIcon icon={faCheck} aria-hidden="true" /></button></div></div>
        </fieldset></form>
        {saved && <p className="profile-success" role="status"><FontAwesomeIcon icon={faCircleCheck} aria-hidden="true" />Nama berhasil disimpan.</p>}{nameError && <p className="profile-error" role="alert">{nameError}</p>}
      </section>
      <section className="profile-card" id="account-security" role="tabpanel" aria-labelledby="profile-tab-security" hidden={section !== 'security'}><header><span className="profile-section-icon profile-security-icon"><FontAwesomeIcon icon={faLock} aria-hidden="true" /></span><div><h2 id="profile-security-title">Keamanan akun</h2><p>Ganti password menggunakan password saat ini.</p></div></header>
        <SocialAuth disabled={Boolean(pending) || !profile.email_verified} linkGithub githubConnected={profile.github_connected} />
        <form onSubmit={changePassword} aria-busy={pending === 'password'}><fieldset disabled={Boolean(pending) || uncertain}>
          <AuthField id="profile-current_password" label="Password saat ini" icon={faLock} type="password" autoComplete="current-password" maxLength={72} required value={passwords.current_password} error={fields.current_password?.[0]} onChange={event => { setPasswords(previous => ({ ...previous, current_password: event.target.value })); setFields(previous => ({ ...previous, current_password: undefined })); }} action={<Link className="profile-forgot" to="/forgot-password" state={{ email: profile.email, from: '/profile' }}>Lupa password?</Link>} />
          <div className="profile-password-grid"><AuthField id="profile-password" label="Password baru" icon={faKey} type="password" autoComplete="new-password" minLength={12} maxLength={72} required value={passwords.password} error={fields.password?.[0]} onChange={event => { setPasswords(previous => ({ ...previous, password: event.target.value })); setFields(previous => ({ ...previous, password: undefined })); }} />
          <AuthField id="profile-password_confirmation" label="Konfirmasi password baru" icon={faCheck} type="password" autoComplete="new-password" minLength={12} maxLength={72} required value={passwords.password_confirmation} error={fields.password_confirmation?.[0]} onChange={event => { setPasswords(previous => ({ ...previous, password_confirmation: event.target.value })); setFields(previous => ({ ...previous, password_confirmation: undefined })); }} />
          </div><ul className="profile-password-checks" aria-label="Pemeriksaan password"><li data-met={enoughCharacters ? 'true' : undefined}><FontAwesomeIcon icon={enoughCharacters ? faCircleCheck : faCircle} aria-hidden="true" /><span className="profile-sr-only">{enoughCharacters ? 'Terpenuhi: ' : 'Belum terpenuhi: '}</span>Minimal 12 karakter</li><li data-met={confirmationMatches ? 'true' : undefined}><FontAwesomeIcon icon={confirmationMatches ? faCircleCheck : faCircle} aria-hidden="true" /><span className="profile-sr-only">{confirmationMatches ? 'Terpenuhi: ' : 'Belum terpenuhi: '}</span>Konfirmasi sama</li></ul>
          <div className="profile-password-note"><FontAwesomeIcon icon={faShieldHalved} aria-hidden="true" /><p>Setelah password diubah, semua sesi akun akan keluar. Masuk kembali dengan password baru untuk melanjutkan.</p></div>
          <div className="profile-security-actions"><button type="submit" className="profile-action" disabled={Boolean(pending) || remaining > 0 || uncertain}>{pending === 'password' ? 'Memperbarui…' : remaining ? 'Tunggu ' + remaining + ' dtk' : 'Ganti password'}<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button></div>
        </fieldset></form>
        {passwordError && <div className="profile-error" role="alert"><p>{passwordError}</p>{uncertain && <button type="button" className="profile-action profile-secondary" onClick={() => onExit({ email: profile.email, from: '/profile' })}>Masuk ulang<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button>}</div>}
      </section>
    </div>
  </div>;
}
