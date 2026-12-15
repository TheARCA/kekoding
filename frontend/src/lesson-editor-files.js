export function lessonEditorFiles(lesson) {
  if (Array.isArray(lesson.activity?.editor_files)) return lesson.activity.editor_files.includes('css') ? ['html', 'css'] : ['html'];
  const usesCss = /```css\s/i.test(lesson.content || '') || lesson.code_examples?.some(example => /^css$/i.test(example.language?.slug || example.language?.name || ''));
  return usesCss ? ['html', 'css'] : ['html'];
}
