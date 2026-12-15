import { useEffect, useState } from 'react';
import { request } from './api';

export function useApi(path, token) {
  const [result, setResult] = useState(null);

  useEffect(() => {
    if (!path) return undefined;
    const controller = new AbortController();
    request(path, { token, signal: controller.signal })
      .then((value) => {
        if (!controller.signal.aborted) setResult({ path, token, value });
      })
      .catch((error) => {
        if (!controller.signal.aborted) setResult({ path, token, error });
      });

    return () => controller.abort();
  }, [path, token]);

  return result?.path === path && result?.token === token ? result : { loading: Boolean(path) };
}
