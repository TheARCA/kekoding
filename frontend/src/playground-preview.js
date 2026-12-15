const studyImage = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="640" height="480" viewBox="0 0 640 480"><rect width="640" height="480" fill="#d9eefb"/><rect x="70" y="350" width="500" height="20" rx="4" fill="#5a4839"/><rect x="155" y="120" width="330" height="220" rx="12" fill="#263e4e"/><rect x="173" y="138" width="294" height="180" rx="3" fill="#fffef9"/><path d="M265 200l-35 28 35 28m110-56 35 28-35 28m-42-42-25 84" fill="none" stroke="#bd332e" stroke-width="12"/><path d="M125 340h390l-30 20H155z" fill="#263e4e"/><rect x="475" y="290" width="65" height="60" rx="7" fill="#ffd957"/></svg>');

export const imageExample = '<img src="gambar/kegiatan.svg" alt="Ilustrasi laptop di meja belajar" width="640" height="480">';

export function previewDocument(html, css) {
  const doc = new DOMParser().parseFromString(html, 'text/html');
  // Source remains editable/savable verbatim. Only this preview copy is restricted.
  doc.querySelectorAll('script, iframe, frame, frameset, object, embed, base, link, portal, template').forEach(node => node.remove());
  doc.querySelectorAll('meta[http-equiv]').forEach(node => node.remove());
  for (const node of doc.querySelectorAll('*')) {
    for (const attribute of [...node.attributes]) {
      const name = attribute.name.toLowerCase();
      if (name.startsWith('on') || ['srcdoc', 'action', 'formaction', 'target', 'formtarget', 'xml:base', 'ping', 'srcset'].includes(name)
        || (name.endsWith('href') && !attribute.value.startsWith('#'))) node.removeAttribute(attribute.name);
      else if (name.endsWith('href') && attribute.value.startsWith('#')) node.setAttribute(attribute.name, 'about:srcdoc' + attribute.value);
    }
    if (node.tagName === 'IMG' && ['gambar/kegiatan.svg', 'gambar/kegiatan.jpg'].includes(node.getAttribute('src'))) node.setAttribute('src', studyImage);
  }
  const policy = doc.createElement('meta');
  policy.httpEquiv = 'Content-Security-Policy';
  policy.content = "default-src 'none'; script-src 'none'; style-src 'unsafe-inline'; img-src data:; connect-src 'none'; form-action 'none'; base-uri 'none'; object-src 'none'; frame-src 'none'";
  doc.head.prepend(policy);
  if (!doc.querySelector('meta[name="viewport"]')) {
    const viewport = doc.createElement('meta');
    viewport.name = 'viewport';
    viewport.content = 'width=device-width, initial-scale=1';
    doc.head.append(viewport);
  }
  const style = doc.createElement('style');
  style.textContent = css.replace(/</g, '\\3c ');
  doc.head.append(style);
  return '<!doctype html>\n' + doc.documentElement.outerHTML;
}
