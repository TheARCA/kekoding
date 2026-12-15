import { useEffect, useSyncExternalStore } from 'react';
import { request } from './api';

let snapshot = { loading: true };
let pending;
const listeners = new Set();
const subscribe = (listener) => { listeners.add(listener); return () => listeners.delete(listener); };
const current = () => snapshot;

export function useAuthSecurity() {
  const result = useSyncExternalStore(subscribe, current);
  useEffect(() => {
    if (pending || !snapshot.loading) return;
    pending = request('/auth/security').then(value => { snapshot = { value }; })
      .catch(error => { snapshot = { error }; })
      .finally(() => { pending = null; listeners.forEach(listener => listener()); });
  }, []);
  return result;
}
