import { useEffect, useId, useRef, useState } from 'react'; import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faUser, faShieldHalved, faEnvelope, faArrowRight, faCheck, faMagnifyingGlass } from '@fortawesome/free-solid-svg-icons';
import { Heading, Load, Pager, Problem, useStudio, useStudioApi, useStudioWrite } from './studio-common';
import { AdminField } from './studio-learning-admin';
import { StateLabel, StudioEmpty } from './studio-feedback';

const roleName = role => role === 'admin' ? 'Administrator' : 'Pelajar';

export function UsersAdmin() {
  const [q, setQ] = useState(''), [search, setSearch] = useState(''), [page, setPage] = useState(1), [selected, setSelected] = useState(null);
  const opener = useRef(null);
  const result = useStudioApi('/admin/users?' + new URLSearchParams({ q: search, page, per_page: 15 }));
  function close() { setSelected(null); requestAnimationFrame(() => opener.current?.isConnected && opener.current.focus()); }
  return <>
    <Heading title="Pengguna" text="Kelola identitas dan akses akun di Kekoding." action={<Link className="studio-button" to="/studio/users/new">Tambah pengguna</Link>} />
    <form className="studio-toolbar" role="search" aria-label="Cari pengguna" onSubmit={event => { event.preventDefault(); setSearch(q.trim()); setPage(1); }}>
      <AdminField label="Cari nama atau email" value={q} onChange={setQ} maxLength={150} placeholder="Nama atau alamat email" />
      <button className="studio-button" type="submit"><FontAwesomeIcon icon={faMagnifyingGlass} aria-hidden="true" />Cari</button>
      {search && <button className="studio-button secondary" type="button" onClick={() => { setQ(''); setSearch(''); setPage(1); }}>Hapus pencarian</button>}
    </form>
    <Load result={result}>{({ data, meta }) => data.length ? <>
      <p className="studio-count" role="status">{meta.total} pengguna{search && <> untuk “{search}”</>}</p>
      <div className="studio-table-wrap"><table className="studio-table"><thead><tr><th scope="col">Pengguna</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead><tbody>{data.map(user => <tr key={user.id}>
        <td data-label="Pengguna"><strong>{user.name}</strong><small>{user.email}</small><span className="studio-account-verification"><FontAwesomeIcon icon={user.email_verified ? faCheck : faEnvelope} aria-hidden="true" />{user.email_verified ? 'Email terverifikasi' : 'Email belum terverifikasi'}</span></td>
        <td data-label="Peran">{roleName(user.role)}</td><td data-label="Status"><StateLabel value={user.status} /></td>
        <td data-label="Tindakan"><button type="button" className="studio-button secondary compact" aria-label={'Kelola akun ' + user.name} onClick={event => { opener.current = event.currentTarget; setSelected(user.id); }}>Kelola<FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></button></td>
      </tr>)}</tbody></table></div><Pager meta={meta} page={page} setPage={setPage} />
    </> : <StudioEmpty title={search ? 'Pengguna tidak ditemukan' : 'Belum ada pengguna'} text={search ? 'Coba nama lain atau periksa kembali alamat emailnya.' : 'Akun yang terdaftar akan muncul di sini.'} action={search && <button className="studio-button secondary" type="button" onClick={() => { setQ(''); setSearch(''); setPage(1); }}>Tampilkan semua pengguna</button>} />}</Load>
    {selected && <AccountDetails key={selected} id={selected} close={close} />}
  </>;
}

function AccountDetails({ id, close }) {
  const result = useStudioApi('/admin/users/' + id);
  return <Load result={result}>{({ data }) => <AccountEditor key={JSON.stringify(data)} user={data} close={close} />}</Load>;
}

function AccountEditor({ user, close }) {
  const [name, setName] = useState(user.name), [role, setRole] = useState(user.role), [status, setStatus] = useState(user.status);
  const write = useStudioWrite(), { refresh, notice, deleteEntry } = useStudio(), title = useRef(null), roleId = useId(), statusId = useId();
  useEffect(() => { title.current?.focus(); }, []);
  const save = (field, value) => write.run('/admin/users/' + user.id + (field === 'name' ? '' : '/' + field), { method: 'PATCH', body: { [field]: value } }, () => { refresh(); notice('Akun diperbarui.'); });
  return <section className="studio-panel studio-account-editor" aria-labelledby={'account-editor-' + user.id}>
    <header className="studio-account-editor-heading"><div><span className="studio-section-label">PENGATURAN PENGGUNA</span><h2 id={'account-editor-' + user.id} tabIndex={-1} ref={title}>{user.name}</h2><p>{user.email}</p></div><button type="button" className="studio-button secondary compact" onClick={close}>Tutup</button></header>
    <form className="studio-account-section" onSubmit={event => { event.preventDefault(); save('name', name.trim()); }}>
      <h3><FontAwesomeIcon icon={faUser} aria-hidden="true" />Identitas</h3><AdminField label="Nama pengguna" value={name} onChange={setName} maxLength={255} required disabled={write.busy} />
      <button type="submit" className="studio-button secondary" disabled={write.busy || !name.trim() || name.trim() === user.name}>Simpan nama</button>
    </form>
    <div className="studio-account-section"><h3><FontAwesomeIcon icon={faShieldHalved} aria-hidden="true" />Hak akses</h3><p>Perubahan berlaku langsung. Setidaknya satu administrator aktif harus tetap tersedia.</p>
      <div className="studio-account-access-row"><div className="studio-field"><label htmlFor={roleId}>Peran</label><select id={roleId} value={role} disabled={write.busy} onChange={event => setRole(event.target.value)}><option value="student">Pelajar</option><option value="admin">Administrator</option></select></div><button type="button" className="studio-button secondary" disabled={write.busy || role === user.role} onClick={() => save('role', role)}>Terapkan peran</button></div>
      <div className="studio-account-access-row"><div className="studio-field"><label htmlFor={statusId}>Status akun</label><select id={statusId} value={status} disabled={write.busy} onChange={event => setStatus(event.target.value)}><option value="active">Aktif</option><option value="suspended">Ditangguhkan</option></select></div><button type="button" className="studio-button secondary" disabled={write.busy || status === user.status} onClick={() => save('status', status)}>Terapkan status</button></div>
    </div><Problem error={write.error} />
    <div className="studio-account-danger"><div><h3>Hapus akun</h3><p>{user.status === 'suspended' ? 'Data yang masih terhubung ke riwayat belajar dapat membatasi penghapusan.' : 'Tangguhkan akun terlebih dahulu untuk mengaktifkan penghapusan.'}</p></div><button type="button" className="studio-button danger" disabled={write.busy || user.status !== 'suspended'} onClick={() => deleteEntry({ title: user.name, label: 'akun', path: '/admin/users/' + user.id, done: close })}>Hapus akun</button></div>
  </section>;
}

export function SettingsAdmin() {
  const result = useStudioApi('/admin/site-settings');
  return <><Heading title="Pengaturan situs" text="Identitas dan metadata publik Kekoding." /><Load result={result}>{({ data }) => <SettingsForm key={JSON.stringify(data)} data={data} />}</Load></>;
}

function SettingsForm({ data }) {
  const [form, setForm] = useState(data), write = useStudioWrite(), { refresh, notice } = useStudio();
  const fields = [['site_name', 'Nama situs', 100], ['tagline', 'Tagline', 150], ['description', 'Deskripsi', 255], ['canonical_base_url', 'Alamat utama (HTTPS)', 512], ['default_og_image_url', 'URL gambar Open Graph', 2048]];
  const normalized = value => Object.fromEntries([...fields.map(([key]) => [key, value[key] || null]), ['indexing_enabled', Boolean(value.indexing_enabled)]]);
  const dirty = JSON.stringify(normalized(form)) !== JSON.stringify(normalized(data));
  return <form className="studio-panel studio-settings-form" onSubmit={event => { event.preventDefault(); write.run('/admin/site-settings', { method: 'PATCH', body: normalized(form) }, () => { refresh(); notice('Pengaturan situs disimpan.'); }); }}>
    <fieldset disabled={write.busy}><legend>Identitas situs</legend><div className="studio-fields-row">{fields.slice(0, 2).map(([key, label, max]) => <AdminField key={key} label={label} value={form[key] || ''} maxLength={max} required={key === 'site_name'} onChange={value => setForm({ ...form, [key]: value })} />)}</div>
      <AdminField label="Deskripsi situs" value={form.description || ''} maxLength={255} rows={3} onChange={value => setForm({ ...form, description: value })} />
      <div className="studio-settings-divider"><h2>Mesin pencari & pratinjau tautan</h2><p>Atur alamat utama dan gambar yang digunakan saat halaman dibagikan.</p></div>
      {fields.slice(3).map(([key, label, max]) => <AdminField key={key} label={label} type="url" value={form[key] || ''} maxLength={max} placeholder={key === 'canonical_base_url' ? data.canonical_url?.replace(/\/$/, '') : 'https://…'} onChange={value => setForm({ ...form, [key]: value })} />)}
      <p className="studio-field-note">Alamat utama boleh dikosongkan untuk mengikuti alamat situs pada konfigurasi server.</p>
      <label className="studio-indexing-option"><input type="checkbox" checked={Boolean(form.indexing_enabled)} onChange={event => setForm({ ...form, indexing_enabled: event.target.checked })} /><span>Izinkan halaman publik diindeks<small>Halaman akun dan ruang belajar tetap privat.</small></span></label>
    </fieldset><Problem error={write.error} />
    <footer className="studio-form-actions"><span>{dirty ? 'Ada perubahan yang belum disimpan.' : 'Pengaturan sesuai server.'}</span><button className="studio-button" type="submit" disabled={write.busy || !dirty}>{write.busy ? 'Menyimpan…' : 'Simpan pengaturan'}</button></footer>
    <p className="studio-footnote">SMTP, CAPTCHA, dan kunci AI dikelola melalui konfigurasi server.</p>
  </form>;
}

export function ActivityLogs() {
  const [page, setPage] = useState(1), result = useStudioApi('/admin/activity-logs?page=' + page);
  return <><Heading title="Log aktivitas" text="Riwayat perubahan yang dilakukan administrator." /><Load result={result}>{({ data, meta }) => data.length ? <>
    <div className="studio-table-wrap"><table className="studio-table"><thead><tr><th scope="col">Waktu</th><th scope="col">Pelaku</th><th scope="col">Tindakan</th><th scope="col">Hasil</th></tr></thead><tbody>{data.map(row => <tr key={row.id}><td data-label="Waktu"><time dateTime={row.created_at}>{new Date(row.created_at).toLocaleString('id-ID')}</time></td><td data-label="Pelaku">{row.actor?.name || 'Akun dihapus'}</td><td data-label="Tindakan">{row.action}<small>{row.method}</small></td><td data-label="Hasil"><span className="studio-log-result" data-success={row.status < 400}>{row.status}<small>{row.status < 400 ? 'Berhasil' : 'Tidak berhasil'}</small></span></td></tr>)}</tbody></table></div><Pager meta={meta} page={page} setPage={setPage} />
  </> : <StudioEmpty title="Belum ada aktivitas admin" text="Perubahan konten, akun, dan pengaturan akan dicatat di sini." />}</Load></>;
}
