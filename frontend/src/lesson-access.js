export function isLessonLocked(course, lessons, lessonId, completed, student = true) {
  if (!student || !course.sequential_learning) return false;
  const position = lessons.findIndex(lesson => lesson.id === lessonId);
  return position > 0 && lessons.slice(0, position).some(lesson => !completed.has(lesson.id));
}
