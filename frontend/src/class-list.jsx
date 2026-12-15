import { useEffect, useRef, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faArrowRight, faBookOpen, faChevronDown, faMagnifyingGlass, faRotateRight, faSliders, faTerminal, faXmark } from '@fortawesome/free-solid-svg-icons';
import { ClassCard, ClassCardSkeleton } from './class-card';
import { ClassSelect } from './class-select';
import { difficulties, PageMeta } from './components';
import { request } from './api';
import { useApi } from './use-api';
import { useSession } from './session';
import './class-list.css';

function useOptions(endpoint, refresh) {
  const [state, setState] = useState({ loading: true, data: [] });
  useEffect(() => {
    const controller = new AbortController();
    setState({ loading: true, data: [] });
    (async () => {
      const first = await request(endpoint + '?per_page=50&page=1', { signal: controller.signal });
      const data = [...first.data];
      for (let page = 2; page <= (first.meta?.last_page || 1); page++) {
        const response = await request(endpoint + '?per_page=50&page=' + page, { signal: controller.signal });
        data.push(...response.data);
      }
      if (!controller.signal.aborted) setState({ data, loading: false });
    })().catch(error => { if (!controller.signal.aborted) setState({ data: [], error, loading: false }); });
    return () => controller.abort();
  }, [endpoint, refresh]);
  return state;
}

function FilterSelect({ id, label, value, options, loading, onChange, empty }) {
  const selectedExists = options.some(option => option.value === value);
  return <ClassSelect id={id} label={label} value={value} disabled={loading} onChange={onChange} options={[{ value: '', label: empty }, ...(value && !selectedExists ? [{ value, label: value }] : []), ...options]} />;
}

export function Catalog() {
  const [filters, setFilters] = useSearchParams();
  const token = useSession(state => state.token);
  const user = useSession(state => state.user);
  const search = filters.get('q') || '';
  const category = filters.get('category') || '';
  const language = filters.get('language') || '';
  const difficulty = filters.get('difficulty') || '';
  const sort = filters.get('sort') || 'newest';
  const [draft, setDraft] = useState(search);
  const [filtersOpen, setFiltersOpen] = useState(false);
  const [reload, setReload] = useState(0);
  const [optionReload, setOptionReload] = useState(0);
  const searchRef = useRef(null);
  const resultsRef = useRef(null);
  const headingRef = useRef(null);
  const categories = useOptions('/categories', optionReload);
  const languages = useOptions('/programming-languages', optionReload);
  const query = new URLSearchParams(filters);
  query.set('per_page', '9');
  if (reload) query.set('_refresh', String(reload));
  const result = useApi('/courses?' + query);
  const rows = result.value?.data;
  const meta = result.value?.meta;
  const categoryOptions = categories.data.map(item => ({ value: item.slug, label: item.name }));
  const languageOptions = languages.data.map(item => ({ value: item.slug, label: item.name }));
  const active = [
    search && { key: 'q', label: 'Pencarian', value: search },
    category && { key: 'category', label: 'Kategori', value: categoryOptions.find(item => item.value === category)?.label || category },
    language && { key: 'language', label: 'Bahasa', value: languageOptions.find(item => item.value === language)?.label || language },
    difficulty && { key: 'difficulty', label: 'Level', value: difficulties[difficulty] || difficulty },
  ].filter(Boolean);
  const hasFilters = filters.toString().length > 0;
  const outsidePage = rows?.length === 0 && meta?.total > 0;

  useEffect(() => { setDraft(search); }, [search]);

  function changeFilter(key, value) {
    const next = new URLSearchParams(filters);
    next.delete('page');
    if (value) next.set(key, value); else next.delete(key);
    if (key !== 'q') {
      if (draft.trim()) next.set('q', draft.trim()); else next.delete('q');
    }
    setFilters(next);
  }

  function removeFilter(key) {
    const next = new URLSearchParams(filters);
    next.delete(key);
    next.delete('page');
    if (key === 'q') setDraft('');
    setFilters(next);
  }

  function reset() { setDraft(''); setFilters({}); }

  function pageLink(page) {
    const next = new URLSearchParams(filters);
    if (page === 1) next.delete('page'); else next.set('page', String(page));
    return { pathname: '/courses', search: next.toString() };
  }

  function showResults() {
    setFiltersOpen(false);
    requestAnimationFrame(() => {
      resultsRef.current?.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
      headingRef.current?.focus({ preventScroll: true });
    });
  }

  const pageNumbers = meta ? [...new Set([1, meta.current_page - 1, meta.current_page, meta.current_page + 1, meta.last_page])].filter(page => page >= 1 && page <= meta.last_page).sort((a, b) => a - b) : [];

  return <div className="class-catalog">
    <PageMeta title={search ? 'Hasil “' + search + '” | Kelas | Kekoding' : 'Kelas | Kekoding'} seo={{ description: 'Temukan kelas pemrograman di Kekoding. Pilih kategori, bahasa, dan tingkat kesulitan yang sesuai dengan langkah belajarmu.' }} />
    <header className="class-page-heading"><h1>Kelas</h1>
      <form className="class-search" role="search" onSubmit={event => { event.preventDefault(); changeFilter('q', draft.trim()); }}>
        <label className="class-sr-only" htmlFor="class-search">Cari kelas</label><div className="class-search-input"><FontAwesomeIcon icon={faMagnifyingGlass} aria-hidden="true" /><input ref={searchRef} id="class-search" type="search" name="q" value={draft} maxLength={150} placeholder="Cari judul kelas" onChange={event => setDraft(event.target.value)} />{draft && <button type="button" aria-label="Kosongkan pencarian" onClick={() => { setDraft(''); changeFilter('q', ''); searchRef.current?.focus(); }}><FontAwesomeIcon icon={faXmark} aria-hidden="true" /></button>}</div>
        <button className="class-primary" type="submit">Cari</button>
      </form>
    </header>

    <div className="class-layout">
      <aside className="class-filter-panel" aria-labelledby="class-filter-title"><div className="class-filter-heading"><h2 id="class-filter-title"><FontAwesomeIcon icon={faSliders} aria-hidden="true" />Filter kelas</h2>{hasFilters && <button type="button" onClick={reset}>Reset</button>}<button className="class-filter-toggle" type="button" aria-label={filtersOpen ? 'Tutup filter' : 'Buka filter'} aria-expanded={filtersOpen} aria-controls="class-filter-options" onClick={() => setFiltersOpen(open => !open)}><FontAwesomeIcon icon={faChevronDown} aria-hidden="true" /></button></div>
        <div className="class-filter-options" id="class-filter-options" data-open={filtersOpen ? 'true' : undefined}>
          <FilterSelect id="class-category" label="Kategori" empty="Semua kategori" value={category} options={categoryOptions} loading={categories.loading || Boolean(categories.error)} onChange={value => changeFilter('category', value)} />
          <FilterSelect id="class-language" label="Bahasa" empty="Semua bahasa" value={language} options={languageOptions} loading={languages.loading || Boolean(languages.error)} onChange={value => changeFilter('language', value)} />
          <FilterSelect id="class-difficulty" label="Tingkat kesulitan" empty="Semua tingkat" value={difficulty} options={Object.entries(difficulties).map(([value, label]) => ({ value, label }))} onChange={value => changeFilter('difficulty', value)} />
          {(categories.error || languages.error) && <div className="class-filter-error" role="alert"><p>Sebagian pilihan filter belum tersedia.</p><button type="button" onClick={() => setOptionReload(value => value + 1)}>Muat ulang filter</button></div>}
          <button className="class-filter-done" type="button" onClick={showResults}>Lihat hasil<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button>
        </div>
      </aside>

      <section className="class-results" ref={resultsRef} aria-labelledby="class-results-title" aria-busy={result.loading}>
        <div className="class-results-top"><div><h2 ref={headingRef} tabIndex={-1} id="class-results-title">{active.length ? 'Hasil pencarianmu' : 'Pilihan kelas'}</h2><p className="class-result-count" role="status">{result.loading ? <span className="class-count-placeholder" aria-hidden="true" /> : meta ? rows.length > 0 ? meta.from + '–' + meta.to + ' dari ' + meta.total + ' kelas' : meta.total === 0 ? '0 kelas ditemukan' : meta.total + ' kelas tersedia' : 'Hasil kelas belum tersedia'}</p></div><div className="class-sort"><ClassSelect id="class-sort" label="Urutkan" value={sort} onChange={value => changeFilter('sort', value)} options={[{ value: 'newest', label: 'Terbaru' }, { value: 'oldest', label: 'Terlama' }, { value: 'title', label: 'Judul A–Z' }, ...(!['newest', 'oldest', 'title'].includes(sort) ? [{ value: sort, label: sort }] : [])]} /></div></div>
        {active.length > 0 && <div className="class-active-filters" aria-label="Filter aktif">{active.map(item => <button key={item.key} type="button" aria-label={'Hapus filter ' + item.label.toLowerCase()} onClick={() => removeFilter(item.key)}><span>{item.label}: {item.value}</span><FontAwesomeIcon icon={faXmark} aria-hidden="true" /></button>)}<button className="class-reset-all" type="button" onClick={reset}>Hapus semua</button></div>}
        {result.loading && <div className="class-list-grid" aria-hidden="true">{[1, 2, 3].map(item => <ClassCardSkeleton key={item} />)}</div>}
        {result.error && <div className="class-result-state class-result-error" role="alert"><span className="class-state-icon" aria-hidden="true"><FontAwesomeIcon icon={faRotateRight} /></span><h3>Kelas belum bisa ditampilkan.</h3><p>{result.error.status === 422 ? 'Periksa pencarian atau filter yang kamu gunakan.' : result.error.message}</p><div><button className="class-secondary" type="button" onClick={() => setReload(value => value + 1)}>Coba lagi</button>{hasFilters && <button className="class-secondary" type="button" onClick={reset}>Reset pencarian</button>}</div></div>}
        {rows?.length === 0 && <div className="class-result-state"><span className="class-state-icon" aria-hidden="true"><FontAwesomeIcon icon={outsidePage || active.length ? faMagnifyingGlass : faBookOpen} /></span><h3>{outsidePage ? 'Halaman ini belum memiliki kelas.' : active.length ? 'Belum ada kelas yang cocok.' : 'Kelas sedang disiapkan.'}</h3><p>{outsidePage ? 'Kembali ke halaman pertama untuk melihat kelas yang tersedia.' : active.length ? 'Coba kata kunci yang lebih singkat atau kurangi filter yang digunakan.' : 'Kelas yang sudah diterbitkan akan muncul di sini.'}</p>{outsidePage ? <Link className="class-secondary" to={pageLink(1)} onClick={showResults}>Ke halaman pertama</Link> : hasFilters && <button className="class-secondary" type="button" onClick={reset}>Hapus semua filter</button>}</div>}
        {rows?.length > 0 && <ul className="class-list-grid" aria-label="Daftar kelas">{rows.map(course => <li key={course.id}><ClassCard course={course} /></li>)}</ul>}
        {meta?.last_page > 1 && rows.length > 0 && <nav className="class-pagination" aria-label="Halaman kelas">{meta.current_page > 1 ? <Link className="class-page-arrow" to={pageLink(meta.current_page - 1)} onClick={showResults} aria-label="Halaman sebelumnya"><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" /></Link> : <span className="class-page-arrow" aria-disabled="true"><FontAwesomeIcon icon={faArrowLeft} aria-hidden="true" /></span>}<div>{pageNumbers.map((page, index) => <span className="class-page-item" key={page}>{index > 0 && pageNumbers[index - 1] < page - 1 && <span className="class-page-gap" aria-hidden="true">…</span>}{page === meta.current_page ? <span className="class-page-number" aria-current="page">{page}</span> : <Link className="class-page-number" to={pageLink(page)} aria-label={'Halaman ' + page} onClick={showResults}>{page}</Link>}</span>)}</div>{meta.current_page < meta.last_page ? <Link className="class-page-arrow" to={pageLink(meta.current_page + 1)} onClick={showResults} aria-label="Halaman berikutnya"><FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></Link> : <span className="class-page-arrow" aria-disabled="true"><FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></span>}</nav>}
      </section>
    </div>
    <footer className="class-footer"><Link to="/" className="class-footer-brand"><FontAwesomeIcon icon={faTerminal} aria-hidden="true" />Kekoding</Link><p>Belajar. Ngoding. Berkembang.</p><nav aria-label="Tautan kelas"><Link to="/">Beranda</Link><Link to={token ? user?.role === 'admin' ? '/studio' : '/dashboard' : '/login'}>{token ? user?.role === 'admin' ? 'Studio' : 'Belajarku' : 'Masuk akun'}</Link></nav></footer>
  </div>;
}
