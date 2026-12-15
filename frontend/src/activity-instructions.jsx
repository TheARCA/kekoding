import './activity-instructions.css';
import Markdown from 'react-markdown';
import { LessonCodeExample, MarkdownCodeExample } from './lesson-code-example';
import { LessonHint } from './lesson-hint';

// Shared by the learner and Studio preview; every lesson text comes from its activity data.
export function ActivityInstructions({ step, passed = false, completedInstructions = [] }) {
  const sequential = Boolean(step.sequential_instructions || step.instruction_checks?.length);
  return <div className="activity-instructions">
    {step.explanation && <div className="guided-explanation lesson-introduction"><Markdown components={{pre:MarkdownCodeExample,a:({node,...props})=><a {...props} target="_blank" rel="noopener noreferrer"/>}}>{step.explanation}</Markdown></div>}
    {['html','reading'].includes(step.type) && step.instructions?.length > 0 && <section className="guided-task" aria-label="Tugas latihan" data-passed={passed}><h3>Instruksi</h3><ol className="guided-instructions">{step.instructions.map((instruction,index) => {
      const complete = passed || (sequential && completedInstructions.includes(index));
      const locked = sequential && !passed && Array.from({length:index},(_,i)=>i).some(i=>!completedInstructions.includes(i));
      const hint = step.instruction_hints ? step.instruction_hints[index] : index === 0 ? {text:step.hint,code:step.example} : null;
      return <li key={index} data-sequential={sequential || undefined} data-complete={complete || undefined} data-locked={locked || undefined} data-current={sequential && !locked && !complete || undefined} aria-disabled={locked || undefined}><span className="guided-instruction-check" aria-hidden="true">{complete ? '✓' : ''}</span>{sequential && <span className="guided-instruction-number" aria-hidden="true">{index+1}.</span>}<div className="guided-instruction-copy lesson-introduction" inert={locked}><Markdown components={{pre:props=><MarkdownCodeExample {...props} disabled={locked}/>}}>{instruction}</Markdown></div>{step.type==='html' && hint && !locked && <LessonHint key={step.id+':'+index} hint={hint} instructionNumber={index+1}/>} {locked && <span className="reader-sr-only">Instruksi {index+1} terkunci. Jalankan dan selesaikan instruksi sebelumnya.</span>}</li>;
    })}</ol>{passed && <span className="reader-sr-only">Instruksi latihan telah terpenuhi.</span>}</section>}
    {step.type === 'choice' && step.example && <LessonCodeExample code={step.example} language="html"/>}
  </div>;
}
