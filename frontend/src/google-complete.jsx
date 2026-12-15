import { useEffect, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { request } from './api';
import { PageMeta } from './components';
import { PageLoading } from './page-loading';
import { useSession } from './session';
import { rememberChallenge } from './login-otp';
import { rememberVerification } from './verification-state';
import './auth.css';

export const googleErrors = {
  cancelled: 'Login Google dibatalkan. Kamu bisa mencoba lagi atau masuk dengan email.',
  session_expired: 'Permintaan login Google kedaluwarsa. Silakan mulai lagi dari halaman masuk.',
  identity_invalid: 'Email akun Google belum dapat diverifikasi. Gunakan akun Google lain atau masuk dengan email.',
  account_unavailable: 'Akun belum dapat digunakan. Hubungi pengelola untuk bantuan.',
  account_link_required: 'Email ini sudah terdaftar. Masuk menggunakan password atau pulihkan password akunmu terlebih dahulu.',
  already_signed_in: 'Kamu sudah masuk di tab lain. Kembali ke beranda untuk melanjutkan.',
  provider_unavailable: 'Google belum dapat dihubungi. Coba lagi sebentar atau masuk dengan email.',
};

export function GoogleComplete({ provider = 'google' }) {
  const providerName = provider === 'github' ? 'GitHub' : 'Google';
  const errors = Object.fromEntries(Object.entries(googleErrors).map(([key, message]) => [key, message.replaceAll('Google', providerName)]));
  if (provider === 'github') {
    errors.account_link_required = 'Email ini sudah terdaftar. Masuk ke akun Kekoding terlebih dahulu, lalu pilih Hubungkan GitHub di Profil → Keamanan akun.';
    errors.account_link_conflict = 'Akun GitHub belum dapat dihubungkan. Gunakan GitHub dengan email utama yang sama dan belum terhubung ke akun Kekoding lain.';
  }
  const navigate = useNavigate();
  const pending = useRef(null);
  const [error, setError] = useState('');
  useEffect(() => {
    let active = true;
    // A callback result is single-use; StrictMode must reuse the same request.
    if (pending.current?.provider !== provider) pending.current = { provider, promise: request('/auth/' + provider + '/result') };
    pending.current.promise.then(async ({ data }) => {
      if (!active) return;
      if (data.error) {
        const message = errors[data.error] || errors.provider_unavailable;
        if (provider === 'github' && useSession.getState().token) { setError(message); return; }
        navigate('/login', { replace: true, state: { googleError: message } });
        return;
      }
      rememberChallenge(null);
      if (data.verification) {
        rememberVerification(data.verification);
        navigate('/verify-email', { replace: true, state: { email: data.verification.email } });
        return;
      }
      const session = await request('/auth/session');
      if (!active) return;
      if (!data.success || !session.data) throw new Error('Sesi login belum tersedia. Silakan coba kembali.');
      rememberVerification(null);
      useSession.getState().signIn({ user: session.data });
      navigate(data.destination || '/', { replace: true });
    }).catch(failure => { if (active) setError(failure.message || errors.provider_unavailable); });
    return () => { active = false; };
  }, [navigate, provider]);
  return <section className="auth-card auth-form-card">
    <PageMeta title={'Login ' + providerName + ' | Kekoding'} seo={{ robots: 'noindex,nofollow' }} />
    {error ? <><h1>Belum dapat melanjutkan</h1><p className="auth-error" role="alert">{error}</p><Link to={useSession.getState().token ? '/profile#account-security' : '/login'}>Kembali</Link></> : <PageLoading label={'Menyelesaikan login ' + providerName} />}
  </section>;
}
