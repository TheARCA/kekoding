import { useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faGithub } from '@fortawesome/free-brands-svg-icons';
import { useLocation } from 'react-router-dom';
import { request } from './api';
import { useAuthSecurity } from './auth-security';
import { rememberChallenge } from './login-otp';
import { rememberVerification } from './verification-state';

export function SocialAuth({ disabled = false, linkGithub = false, githubConnected = false }) {
  const security = useAuthSecurity();
  const location = useLocation();
  const [pending, setPending] = useState('');
  const [error, setError] = useState('');
  const providers = [{ id: 'google', name: 'Google', origin: 'https://accounts.google.com' }, { id: 'github', name: 'GitHub', origin: 'https://github.com' }].filter(p => (!linkGithub || p.id === 'github') && security.value?.data?.[p.id]?.enabled);
  if (linkGithub && githubConnected) return <p className="auth-hint"><FontAwesomeIcon icon={faGithub} aria-hidden="true" /> GitHub sudah terhubung.</p>;
  if (!providers.length) return null;

  async function start(provider) {
    if (disabled || pending) return;
    setPending(provider.id); setError('');
    try {
      const { data } = await request('/auth/' + provider.id, { method: 'POST', body: { from: location.state?.from || null, ...(linkGithub ? { link: true } : {}) } });
      if (new URL(data.url).origin !== provider.origin) throw new Error('Alamat masuk ' + provider.name + ' belum tersedia.');
      rememberChallenge(null); rememberVerification(null);
      window.location.assign(data.url);
    } catch (failure) {
      setError(failure.message || provider.name + ' belum dapat dihubungi. Coba lagi sebentar.');
      setPending('');
    }
  }

  return <div className="auth-social auth-google">
    <div className="auth-provider-list">
      {providers.map(provider => <button key={provider.id} className={'google-sign-in ' + provider.id + '-sign-in'} type="button" disabled={disabled || Boolean(pending)} onClick={() => start(provider)}
        aria-label={pending === provider.id ? 'Menghubungkan ke ' + provider.name : (linkGithub ? 'Hubungkan ' : 'Lanjut dengan ') + provider.name} aria-busy={pending === provider.id}>
        {provider.id === 'google' ? <span className="google-sign-in-mark"><img src="/images/google-g.png" alt="" width="18" height="18" /></span> : <span className="github-sign-in-mark"><FontAwesomeIcon icon={faGithub} aria-hidden="true" /></span>}
        <span>{pending === provider.id ? 'Menghubungkan…' : (linkGithub ? 'Hubungkan ' : 'Lanjut dengan ') + provider.name}</span>
        {pending === provider.id && <span className="google-sign-in-spinner" aria-hidden="true" />}
      </button>)}
    </div>
    {error && <p className="auth-error" role="alert">{error}</p>}
    {!linkGithub && <div className="auth-social-divider"><span>atau dengan email</span></div>}
  </div>;
}
