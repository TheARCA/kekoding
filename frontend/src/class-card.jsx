import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faCode } from '@fortawesome/free-solid-svg-icons';
import { difficulties } from './components';
import './class-card.css';

export function ClassCard({ course }) {
  return <Link className="class-card member-course-card" to={'/courses/' + encodeURIComponent(course.slug)} aria-label={'Lihat kelas ' + course.title}>
    <div className="member-course-cover">{course.thumbnail_url ? <img className="class-thumbnail" src={course.thumbnail_url} alt={course.thumbnail_alt || ''} loading="lazy" decoding="async"/> : <FontAwesomeIcon icon={faCode} aria-hidden="true" />}<span className="member-course-level">{difficulties[course.difficulty] || course.difficulty}</span></div>
    <div className="member-course-body"><div className="member-course-meta">{course.category?.name && <p className="member-small-label">{course.category.name}</p>}{course.languages?.length > 0 && <div className="member-course-languages">{course.languages.slice(0,2).map(language=><span key={language.id}>{language.name}</span>)}</div>}</div><div className="member-course-copy"><h3>{course.title}</h3><p className="member-course-description">{course.description}</p></div><span className="member-course-cta">Lihat kelas <FontAwesomeIcon icon={faArrowRight} aria-hidden="true" /></span></div>
  </Link>;
}

export function ClassCardSkeleton() {
  return <div className="class-card member-course-card member-discover-skeleton" aria-hidden="true">
    <div className="member-course-cover"><span className="member-placeholder-cover" /></div>
    <div className="member-course-body"><i className="member-placeholder-line" /><i className="member-placeholder-title" /><i className="member-placeholder-description" /><i className="member-placeholder-cta" /></div>
  </div>;
}
