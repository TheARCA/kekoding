import { useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faEye, faEyeSlash } from '@fortawesome/free-solid-svg-icons';

export function AuthField({ id, label, icon, hint, error, action, type = 'text', ...inputProps }) {
  const [visible, setVisible] = useState(false);
  const isPassword = type === 'password';
  const toggleLabel = (visible ? 'Sembunyikan ' : 'Tampilkan ') + label.toLowerCase();

  return <div className="auth-field">
    <div className="auth-label-row"><label htmlFor={id}>{label}</label>{action}</div>
    <div className={'register-input' + (isPassword ? ' register-input-password' : '')}>
      <span className="register-input-icon" aria-hidden="true"><FontAwesomeIcon icon={icon} /></span>
      <input {...inputProps} id={id} type={isPassword && visible ? 'text' : type}
        aria-invalid={Boolean(error)}
        aria-describedby={[hint && id + '-hint', error && id + '-error'].filter(Boolean).join(' ') || undefined} />
      {isPassword && <button type="button" className="register-password-toggle"
        aria-label={toggleLabel} title={toggleLabel} aria-pressed={visible} aria-controls={id}
        disabled={inputProps.disabled} onClick={() => setVisible((current) => !current)}>
        <FontAwesomeIcon key={visible ? 'visible' : 'hidden'} icon={visible ? faEyeSlash : faEye} aria-hidden="true" />
      </button>}
    </div>
    {hint && <p className="auth-hint" id={id + '-hint'}>{hint}</p>}
    {error && <p className="auth-field-error" id={id + '-error'}>{error}</p>}
  </div>;
}
