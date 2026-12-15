import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faChevronDown } from '@fortawesome/free-solid-svg-icons';
import { LessonCodeExample, MarkdownCodeExample } from './lesson-code-example';
import Markdown from 'react-markdown';
import './lesson-hint.css';

export function LessonHint({ step, hint, instructionNumber }) {
  const text = hint ? hint.text : step?.hint;
  const code = hint ? hint.code : step?.type === 'html' ? step.example : '';
  if (!text && !code) return null;
  return <details className="lesson-hint" aria-label={instructionNumber ? 'Petunjuk instruksi ' + instructionNumber : 'Petunjuk'}>
    <summary><span>Petunjuk</span><FontAwesomeIcon icon={faChevronDown} aria-hidden="true"/></summary>
    <div className="lesson-hint-body lesson-introduction">{text && <Markdown components={{pre:MarkdownCodeExample}}>{text}</Markdown>}
      {code && <LessonCodeExample code={code} language="html"/>}
    </div>
  </details>;
}
