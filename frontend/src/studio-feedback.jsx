import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faBoxOpen, faCircleCheck, faClock, faCircleMinus } from '@fortawesome/free-solid-svg-icons';

const states = {
  active: ['Aktif', 'success', faCircleCheck],
  suspended: ['Ditangguhkan', 'warning', faCircleMinus],
  pending: ['Menunggu tinjauan', 'waiting', faClock],
  approved: ['Disetujui', 'success', faCircleCheck],
  rejected: ['Ditolak', 'warning', faCircleMinus],
};

export function StateLabel({ value }) {
  const [label, tone, icon] = states[value] || [value, 'neutral', faClock];
  return <span className="studio-state-label" data-tone={tone}><FontAwesomeIcon icon={icon} aria-hidden="true" />{label}</span>;
}

export function StudioEmpty({ title, text, action }) {
  return <div className="studio-empty studio-empty-refined"><span className="studio-empty-symbol" aria-hidden="true"><FontAwesomeIcon icon={faBoxOpen} /></span><h2>{title}</h2><p>{text}</p>{action && <div className="studio-empty-action">{action}</div>}</div>;
}
