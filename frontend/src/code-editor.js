const releaseTab = new WeakSet();

// Keep textarea editing native where possible so Tab changes can be undone.
export function handleCodeEditorKeyDown(event, onChange) {
  const editor = event.currentTarget;
  if (event.isComposing || event.nativeEvent?.isComposing || editor.readOnly || editor.disabled) return false;
  if (['Shift', 'Control', 'Meta', 'Alt'].includes(event.key)) return false;
  if (event.key === 'Escape') {
    releaseTab.add(editor);
    editor.addEventListener('blur', () => releaseTab.delete(editor), { once: true });
    event.preventDefault();
    event.stopPropagation();
    return true;
  }
  if (event.key !== 'Tab') { releaseTab.delete(editor); return false; }
  if (releaseTab.delete(editor) || event.ctrlKey || event.metaKey || event.altKey) return false;
  event.preventDefault();

  const { value, selectionStart: start, selectionEnd: end, selectionDirection: direction } = editor;
  let from = start, to = end, replacement = '  ', nextStart = start + 2, nextEnd = start + 2;
  if (event.shiftKey || value.slice(start, end).includes('\n')) {
    from = value.slice(0, start).lastIndexOf('\n') + 1;
    const last = end > start && value[end - 1] === '\n' ? end - 1 : end;
    to = value.indexOf('\n', last);
    if (to === -1) to = value.length;
    let offset = from;
    const changes = [];
    replacement = value.slice(from, to).split('\n').map(line => {
      const removed = event.shiftKey ? (line.match(/^(?:\t| {1,2})/)?.[0].length || 0) : 0;
      const inserted = event.shiftKey ? '' : '  ';
      changes.push({ at: offset, removed, inserted: inserted.length });
      offset += line.length + 1;
      return inserted + line.slice(removed);
    }).join('\n');
    const mapPosition = position => changes.reduce((mapped, change) => change.at <= position
      ? mapped + change.inserted - Math.min(change.removed, position - change.at) : mapped, position);
    nextStart = mapPosition(start);
    nextEnd = mapPosition(end);
  }
  const nextValue = value.slice(0, from) + replacement + value.slice(to);
  if (nextValue === value || (editor.maxLength >= 0 && nextValue.length > editor.maxLength)) return true;

  editor.setSelectionRange(from, to);
  const nativeEdit = editor.ownerDocument.execCommand?.('insertText', false, replacement);
  if (!nativeEdit) editor.setRangeText(replacement, from, to, 'end');
  onChange(editor.value);
  editor.setSelectionRange(nextStart, nextEnd, direction);
  requestAnimationFrame(() => {
    if (editor.ownerDocument.activeElement === editor && editor.value === nextValue) editor.setSelectionRange(nextStart, nextEnd, direction);
  });
  return true;
}
