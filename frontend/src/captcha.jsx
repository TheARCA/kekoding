import { useEffect, useRef, useState } from 'react';
import { useAuthSecurity } from './auth-security';
import { useTheme } from './theme';

let scriptPromise;

function loadRecaptcha() {
  if (window.grecaptcha?.render) return Promise.resolve(window.grecaptcha);
  if (!scriptPromise) {
    scriptPromise = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = 'https://www.google.com/recaptcha/api.js?render=explicit&hl=id';
      script.async = true;
      script.onload = () => window.grecaptcha.ready(() => resolve(window.grecaptcha));
      script.onerror = () => {
        scriptPromise = undefined;
        script.remove();
        reject(new Error('CAPTCHA gagal dimuat. Muat ulang halaman untuk mencoba lagi.'));
      };
      document.head.append(script);
    });
  }
  return scriptPromise;
}

export function Captcha({ onChange, resetKey }) {
  const result = useAuthSecurity();
  const settings = result.value?.data?.captcha;
  const { theme } = useTheme();
  const wrapper = useRef(null);
  const container = useRef(null);
  const widget = useRef(null);
  const [size, setSize] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    const element = wrapper.current;
    if (!element) return;
    const update = () => setSize(element.getBoundingClientRect().width >= 304 ? 'normal' : 'compact');
    update();
    const observer = new ResizeObserver(update);
    observer.observe(element);
    return () => observer.disconnect();
  }, [settings?.enabled]);

  useEffect(() => {
    onChange({ ready: false, token: '' });
    if (!settings) return;
    if (!settings.enabled) {
      onChange({ ready: true, token: '' });
      return;
    }
    if (!settings.site_key) return;
    if (!size) return;
    let active = true;
    const element = container.current;
    setError('');
    loadRecaptcha().then((api) => {
      if (!active) return;
      widget.current = api.render(element, {
        sitekey: settings.site_key,
        theme,
        size,
        callback: (token) => active && onChange({ ready: true, token }),
        'expired-callback': () => active && onChange({ ready: false, token: '' }),
        'error-callback': () => {
          if (!active) return;
          onChange({ ready: false, token: '' });
          setError('CAPTCHA belum berhasil. Periksa koneksi dan muat ulang halaman.');
        },
      });
    }).catch((failure) => active && setError(failure.message));
    return () => {
      active = false;
      if (widget.current !== null) window.grecaptcha?.reset(widget.current);
      widget.current = null;
      element?.replaceChildren();
    };
  }, [settings, theme, size, onChange]);

  useEffect(() => {
    if (widget.current === null) return;
    window.grecaptcha.reset(widget.current);
    onChange({ ready: false, token: '' });
  }, [resetKey, onChange]);

  if (settings?.enabled === false) return null;
  return <div className="auth-captcha" ref={wrapper}>
    <div ref={container} className="auth-captcha-widget" data-size={size || 'normal'} />
    {(error || result.error || (settings?.enabled && !settings.site_key)) && <p className="auth-field-error" role="alert">
      {error || 'Verifikasi keamanan belum tersedia. Silakan coba lagi nanti.'}
    </p>}
  </div>;
}
