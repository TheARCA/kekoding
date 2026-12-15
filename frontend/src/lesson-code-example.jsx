import { Children, isValidElement, useEffect, useId, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faCheck, faCopy } from '@fortawesome/free-solid-svg-icons';
import './learning-editor-theme.css';
import './lesson-code-example.css';

export function LessonCodeExample({ code, language = 'html', disabled = false }) {
  const [highlighted, setHighlighted] = useState(null), [status, setStatus] = useState('');
  const tooltipId = useId();
  useEffect(() => {
    let current = true;
    import('./code-example-highlight').then(module => module.highlightExample(code, language)).then(parts => {
      if (current) setHighlighted({ code, language, parts });
    }).catch(() => { if (current) setHighlighted(null); });
    return () => { current = false; };
  }, [code, language]);
  useEffect(() => {
    if (!status) return;
    const timer = setTimeout(() => setStatus(''), 2500);
    return () => clearTimeout(timer);
  }, [status]);
  async function copy() {
    if (disabled) return;
    try { await navigator.clipboard.writeText(code); setStatus('copied'); }
    catch { setStatus('failed'); }
  }
  const parts = highlighted?.code === code && highlighted.language === language ? highlighted.parts : [{ text: code }];
  return <div className="lesson-code-example">
    <pre tabIndex={0} aria-label={'Contoh kode ' + language.toUpperCase()}><code>{parts.map((part,index) => part.className ? <span key={index} className={part.className}>{part.text}</span> : part.text)}</code></pre>
    <button type="button" onClick={copy} disabled={disabled} aria-label={status === 'copied' ? 'Kode tersalin' : 'Salin kode'} aria-describedby={tooltipId}><FontAwesomeIcon icon={status === 'copied' ? faCheck : faCopy} aria-hidden="true"/></button>
    <span id={tooltipId} role="tooltip" className="code-example-tooltip">{status === 'copied' ? 'Kode tersalin' : 'Salin kode'}</span>
    <span role="status" className={status === 'failed' ? 'code-example-copy-error' : 'reader-sr-only'}>{status === 'copied' ? 'Kode berhasil disalin.' : status === 'failed' ? 'Pilih teks kode untuk menyalinnya secara manual.' : ''}</span>
  </div>;
}

export function MarkdownCodeExample({ children, disabled = false }) {
  const block = Children.toArray(children).find(isValidElement);
  const code = String(block?.props.children || '').replace(/\n$/, '');
  const language = block?.props.className?.replace('language-', '').toLowerCase() || 'text';
  return <LessonCodeExample code={code} language={language} disabled={disabled}/>;
}
