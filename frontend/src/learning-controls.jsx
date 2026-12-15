import { useState } from 'react';
import { Link, Navigate, useLocation } from 'react-router-dom';
import { useApi } from './use-api';
import { useSession } from './session';
import { request } from './api';

export function LearningControls({ courseId, courseSlug, lessonId }) {
  const token = useSession((state) => state.token);
  const user = useSession((state) => state.user);
  const location = useLocation();
  const [refresh, setRefresh] = useState(0);
  const [pending, setPending] = useState(false);
  const [error, setError] = useState(null);
  const student = token && user?.role === 'student';
  const course = useApi(student && !courseId ? '/courses/' + encodeURIComponent(courseSlug) + '?learning_refresh=' + refresh : null);
  const id = courseId || course.value?.data?.id;
  const result = useApi(student && id && user.email_verified !== false ? '/me/enrollments/' + id + '?refresh=' + refresh : null, token);
  const enrollment = result.value?.data;
  const completed = enrollment?.completed_lesson_ids?.includes(lessonId);
  const failure = error || (result.error?.status !== 404 && result.error) || course.error;

  if (!token) return <div className="panel course-learning-controls"><p>Ikuti kelas untuk menyimpan progres belajarmu.</p><Link to="/register" state={{ from: location.pathname }}>Mulai belajar</Link></div>;
  if (!student) return null;
  if (failure?.status === 401) return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  if (user.email_verified === false || failure?.code === 'email_verification_required') return <div className="panel course-learning-controls"><p>Verifikasi email untuk menyimpan progres belajarmu.</p><Link to="/verify-email" state={{ from: location.pathname }}>Verifikasi email</Link></div>;

  async function save() {
    if (pending || !id) return;
    setPending(true);
    setError(null);
    try {
      if (!enrollment) {
        await request('/me/enrollments/' + id, { method: 'PUT', token, body: {} });
        if (lessonId) await request('/me/enrollments/' + id + '/lessons/' + lessonId + '/visit', { method: 'POST', token, body: {} });
      } else if (lessonId) {
        await request('/me/enrollments/' + id + '/lessons/' + lessonId + '/completion', { method: completed ? 'DELETE' : 'PUT', token, body: {} });
      }
      setRefresh((value) => value + 1);
    } catch (failure) {
      setError(failure);
    } finally {
      setPending(false);
    }
  }

  return <div className="panel course-learning-controls" aria-busy={pending || result.loading || course.loading}>
    <p>{enrollment ? enrollment.progress.completed_lessons + ' dari ' + enrollment.progress.total_lessons + ' materi selesai · ' + enrollment.progress.percentage + '%' : 'Ikuti kelas untuk menyimpan progres belajarmu.'}</p>
    {failure && <p role="alert">{failure.message}</p>}
    {failure && !enrollment ? <button type="button" disabled={pending} onClick={() => { setError(null); setRefresh((value) => value + 1); }}>Coba lagi</button> : (!enrollment || lessonId) && <button type="button" disabled={pending || result.loading || course.loading || !id} onClick={save}>{pending ? 'Menyimpan…' : !enrollment ? 'Ikuti kelas' : completed ? 'Tandai belum selesai' : 'Tandai selesai'}</button>}
    {enrollment && <Link to="/dashboard">Lihat progres di Belajarku</Link>}
  </div>;
}
