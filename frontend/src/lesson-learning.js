import { useEffect, useRef, useState } from 'react';
import { request } from './api';
import { useApi } from './use-api';

// Serialize visits so a slow previous request cannot overwrite the newest lesson.
const visits = new Map();
function recordVisit(courseId, lessonId, token) {
  const key = token + ':' + courseId;
  const previous = visits.get(key) || Promise.resolve();
  const current = previous.catch(() => {}).then(() => request('/me/enrollments/' + courseId + '/lessons/' + lessonId + '/visit', { method: 'POST', token, body: {} }));
  visits.set(key, current);
  const clear = () => { if (visits.get(key) === current) visits.delete(key); };
  current.then(clear, clear);
  return current;
}

export function useLessonLearning({ courseId, lessonId, token, student }) {
  const [refresh, setRefresh] = useState(0);
  const [saved, setSaved] = useState(null);
  const [pending, setPending] = useState(false);
  const [mutationError, setMutationError] = useState(null);
  const [visitError, setVisitError] = useState(null);
  const [visitRetry, setVisitRetry] = useState(0);
  const lock = useRef(false);
  const visit = useRef(null);
  const result = useApi(student ? '/me/enrollments/' + courseId + '?reader_lesson=' + lessonId + '&refresh=' + refresh : null, token);
  const enrollment = saved || result.value?.data;
  const error = mutationError || (result.error?.status !== 404 ? result.error : null);
  const completed = Boolean(enrollment?.completed_lesson_ids?.includes(lessonId));

  useEffect(() => {
    if (!student || !enrollment?.id) return;
    let active = true;
    // Reuse the same promise during React Strict Mode's effect replay.
    if (!visit.current || visit.current.attempt !== visitRetry) {
      visit.current = { attempt: visitRetry, promise: recordVisit(courseId, lessonId, token) };
    }
    visit.current.promise.then(() => { if (active) setVisitError(null); }, failure => { if (active) setVisitError(failure); });
    return () => { active = false; };
  }, [student, enrollment?.id, courseId, lessonId, token, visitRetry]);

  async function save(mode = 'toggle') {
    if (!student || lock.current || result.loading || error || (mode === 'complete' && !enrollment)) return false;
    lock.current = true;
    setPending(true);
    setMutationError(null);
    try {
      const base = '/me/enrollments/' + courseId;
      const reader = '?reader_lesson=' + lessonId;
      let response;
      if (!enrollment) {
        await request(base, { method: 'PUT', token, body: {} });
        response = await request(base + reader, { token });
      } else if (completed && mode !== 'complete') {
        await request(base + '/lessons/' + lessonId + '/completion', { method: 'DELETE', token });
        response = await request(base + reader, { token });
      } else {
        response = await request(base + '/lessons/' + lessonId + '/completion' + reader, { method: 'PUT', token, body: {} });
      }
      setSaved(response.data);
      return true;
    } catch (failure) { setMutationError(failure); return false; }
    finally { lock.current = false; setPending(false); }
  }

  function retry() { setMutationError(null); setSaved(null); setRefresh(value => value + 1); }
  function retryVisit() { setVisitError(null); setVisitRetry(value => value + 1); }

  return { enrollment, completed, pending, loading: result.loading, error, visitError, save, complete: () => save('complete'), retry, retryVisit, refresh: () => { setSaved(null); setRefresh(value => value + 1); } };
}
