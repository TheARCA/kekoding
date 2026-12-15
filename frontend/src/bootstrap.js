// Only the current document may supply this server-generated, non-executable data.
// Development/static previews retain the normal API fallback.
function readBootstrap() {
  const element = document.getElementById('kekoding-bootstrap');
  if (!element || element.type !== 'application/json') return null;
  try {
    const value = JSON.parse(element.textContent);
    return value.version === 1 && value.path === window.location.pathname ? value : null;
  } catch { return null; }
}

export const bootstrap = readBootstrap();
