// Load syntax parsers only when a code example is displayed, without mounting an editor.
export async function highlightExample(code, language) {
  if (!['html', 'css'].includes(language)) return [{ text: code }];
  const [{ highlightTree, tagHighlighter, tags }, syntax] = await Promise.all([
    import('@lezer/highlight'),
    language === 'css' ? import('@codemirror/lang-css') : import('@codemirror/lang-html'),
  ]);
  const highlighter = tagHighlighter([
    { tag: tags.tagName, class: 'code-token-tag' },
    { tag: tags.attributeName, class: 'code-token-attribute' },
    { tag: tags.string, class: 'code-token-string' },
    { tag: tags.keyword, class: 'code-token-keyword' },
    { tag: tags.comment, class: 'code-token-comment' },
    { tag: tags.number, class: 'code-token-number' },
    { tag: tags.angleBracket, class: 'code-token-bracket' },
    { tag: tags.propertyName, class: 'code-token-property' },
  ]);
  const parser = language === 'css' ? syntax.cssLanguage.parser : syntax.htmlLanguage.parser;
  const parts = [];
  let position = 0;
  highlightTree(parser.parse(code), highlighter, (from, to, className) => {
    if (from > position) parts.push({ text: code.slice(position, from) });
    parts.push({ text: code.slice(from, to), className });
    position = to;
  });
  if (position < code.length) parts.push({ text: code.slice(position) });
  return parts;
}
