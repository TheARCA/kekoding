import { useLayoutEffect, useRef } from 'react';
import { basicSetup } from 'codemirror';
import { Annotation, Compartment, EditorState, Prec, Transaction } from '@codemirror/state';
import { EditorView, keymap } from '@codemirror/view';
import { indentWithTab } from '@codemirror/commands';
import { HighlightStyle, indentUnit, syntaxHighlighting } from '@codemirror/language';
import { html } from '@codemirror/lang-html';
import { css } from '@codemirror/lang-css';
import { tags } from '@lezer/highlight';
import './learning-editor-theme.css';

const external = Annotation.define();
const editorTheme = EditorView.theme({
  '&': { height: '100%', backgroundColor: 'var(--code-paper, #151b2c)', color: 'var(--code-ink, #e5eafa)', fontSize: 'var(--code-font-size,15px)' },
  '.cm-scroller': { fontFamily: 'ui-monospace, SFMono-Regular, Consolas, monospace', lineHeight: '1.75', overflow: 'auto' },
  '.cm-content': { padding: '18px 0', caretColor: 'var(--code-caret, #ffdc54)' },
  '.cm-line': { padding: '0 16px 0 10px' },
  '.cm-gutters': { backgroundColor: 'var(--code-raised)', color: 'var(--code-muted)', borderRight: '1px solid var(--code-line)', minWidth: '44px' },
  '.cm-activeLineGutter': { backgroundColor: 'var(--code-active)', color: 'var(--code-ink)' },
  '.cm-activeLine': { backgroundColor: 'var(--code-active)' },
  '.cm-cursor': { borderLeftColor: 'var(--code-caret)' },
  '&.cm-focused .cm-selectionBackground, .cm-selectionBackground': { backgroundColor: 'var(--code-selection)' },
  '.cm-matchingBracket': { backgroundColor: 'transparent', outline: 'none' },
  '&.cm-focused .cm-matchingBracket': { backgroundColor: 'var(--code-match)', outline: '1px solid var(--code-muted)' },
  '.cm-panels': { backgroundColor: 'var(--code-raised)', color: 'var(--code-ink)', borderColor: 'var(--home-line)' },
  '.cm-tooltip': { backgroundColor: 'var(--code-raised)', borderColor: 'var(--home-line)', color: 'var(--code-ink)' },
}, { dark: true });
const colors = HighlightStyle.define([
  { tag: tags.tagName, color: 'var(--code-tag)' }, { tag: tags.attributeName, color: 'var(--code-attribute)' },
  { tag: tags.string, color: 'var(--code-string)' }, { tag: tags.keyword, color: 'var(--code-keyword)' },
  { tag: tags.comment, color: 'var(--code-muted)', fontStyle: 'italic' }, { tag: tags.number, color: 'var(--code-number)' },
  { tag: tags.angleBracket, color: 'var(--code-bracket)' }, { tag: tags.propertyName, color: 'var(--code-property)' },
]);

export default function LearningCodeEditor({ value, language, onChange, onRun, editorRef, wrap }) {
  const host = useRef(null), view = useRef(null), files = useRef(new Map()), active = useRef(language), latest = useRef(null);
  const wrapping = useRef(new Compartment());
  latest.current = { onChange, onRun, value, wrap };
  function stateFor(file, doc) {
    return EditorState.create({ doc, extensions: [
      basicSetup, editorTheme, syntaxHighlighting(colors), indentUnit.of('  '), EditorState.tabSize.of(2),
      file === 'css' ? css() : html(),
      Prec.highest(keymap.of([{ key: 'Mod-Enter', run: () => { latest.current.onRun(); return true; } }, indentWithTab])),
      EditorView.contentAttributes.of({ 'aria-label': 'Kode ' + file.toUpperCase(), 'aria-describedby': 'learning-editor-help', spellcheck: 'false' }),
      EditorState.transactionFilter.of(transaction => transaction.newDoc.length > 20000 ? [] : transaction),
      EditorView.updateListener.of(update => {
        if (update.docChanged && !update.transactions.some(transaction => transaction.annotation(external))) latest.current.onChange(update.state.doc.toString());
      }),
      wrapping.current.of(latest.current.wrap ? EditorView.lineWrapping : []),
    ] });
  }
  useLayoutEffect(() => {
    const instance = new EditorView({ state: stateFor(language, value), parent: host.current });
    view.current = instance;
    const handle = {
      focus: () => instance.focus(),
      selectedCode: () => {
        const selection = instance.state.selection.main;
        return selection.empty ? '' : instance.state.sliceDoc(selection.from, selection.to);
      },
    };
    if (editorRef) editorRef.current = handle;
    return () => { instance.destroy(); view.current = null; if (editorRef?.current === handle) editorRef.current = null; };
  }, []);
  useLayoutEffect(() => {
    const instance = view.current;
    if (!instance) return;
    if (active.current !== language) {
      files.current.set(active.current, instance.state);
      let state = files.current.get(language) || stateFor(language, value);
      if (state.doc.toString() !== value) state = state.update({ changes: { from: 0, to: state.doc.length, insert: value }, annotations: [external.of(true), Transaction.addToHistory.of(false)] }).state;
      instance.setState(state); active.current = language;
    } else if (instance.state.doc.toString() !== value) {
      instance.dispatch({ changes: { from: 0, to: instance.state.doc.length, insert: value }, annotations: [external.of(true), Transaction.addToHistory.of(false)] });
    }
    instance.dispatch({ effects: wrapping.current.reconfigure(wrap ? EditorView.lineWrapping : []) });
  }, [value, language, wrap]);
  return <div ref={host} className="learning-code-editor" />;
}
