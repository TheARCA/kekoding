export function PageLoading({ label = 'Memuat halaman' }) {
  return <div className="session-loading" role="status" aria-label={label}><span className="session-spinner" aria-hidden="true"/></div>;
}
