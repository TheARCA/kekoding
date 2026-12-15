import './activity-instructions.css';
import Markdown from 'react-markdown';

export function LessonIntroduction({ introduction, onContinue }) {
  return <div className="lesson-introduction">
    <h2>{introduction.title}</h2>
    <Markdown skipHtml components={{a:({node,...props})=><a {...props} target="_blank" rel="noopener noreferrer"/>}}>{introduction.body}</Markdown>
    {onContinue && <button type="button" className="guided-action guided-continue" onClick={onContinue}>Lanjut ke aktivitas <span aria-hidden="true">→</span></button>}
  </div>;
}
