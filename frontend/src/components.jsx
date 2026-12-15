import { Link } from 'react-router-dom';

export function NotFound() {
  return <section className="not-found" aria-labelledby="not-found-title">
    <PageMeta title="404 | Kekoding" seo={{ robots: 'noindex,nofollow' }} />
    <h1 id="not-found-title">404</h1><p>Halaman tidak ditemukan.</p>
    <Link to="/">Kembali ke beranda</Link>
  </section>;
}

export function PageMeta({ title, seo }) {
  return <>
    <title>{seo?.title || title}</title>
    {seo?.description && <meta name="description" content={seo.description} />}
    {seo?.robots && <meta name="robots" content={seo.robots} />}
    {seo?.canonical_url && <link rel="canonical" href={seo.canonical_url} />}
    {Object.entries(seo?.open_graph || {}).map(([key, value]) =>
      value && <meta key={key} property={`og:${key}`} content={value} />)}
  </>;
}

export function ApiContent({ result, children }) {
  if (result.loading) return <p className="notice" role="status">Memuat data…</p>;
  if (result.error) return <p className="notice" role="alert">{result.error.message}</p>;
  if (!result.value) return null;

  return children(result.value);
}

export const difficulties = {
  beginner: 'Pemula', intermediate: 'Menengah', advanced: 'Lanjutan',
};
