const key = 'kekoding-pending-verification';

export function rememberVerification(value) {
  try { if (value) sessionStorage.setItem(key, JSON.stringify(value)); else sessionStorage.removeItem(key); } catch { /* The page also works during the current visit. */ }
}

export function restoreVerification() {
  try {
    const value = JSON.parse(sessionStorage.getItem(key));
    if (/^[a-f0-9]{64}$/.test(value?.token) && Date.parse(value.expires_at) > Date.now()) return value;
  } catch { /* Invalid metadata does not grant access. */ }
  rememberVerification(null);
  return null;
}
