import './html-element-diagram.css';

export function HtmlElementDiagram({ visual }) {
  if (!visual || visual.type !== 'html-element') return null;
  const opening = '<' + visual.tag + '>', closing = '</' + visual.tag + '>';
  return <figure className="html-anatomy" aria-label={'Anatomi elemen ' + visual.tag}>
    <figcaption>Satu elemen HTML</figcaption>
    <div className="anatomy-bracket" aria-hidden="true"/>
    <div className="anatomy-parts">
      <div className="anatomy-part anatomy-opening"><code>{opening}</code><span className="anatomy-connector" aria-hidden="true"/><span className="anatomy-part-label"><small>01</small>Tag pembuka</span></div>
      <div className="anatomy-part anatomy-content"><span className="anatomy-content-text">{visual.content}</span><span className="anatomy-connector" aria-hidden="true"/><span className="anatomy-part-label"><small>02</small>Isi elemen</span></div>
      <div className="anatomy-part anatomy-closing"><code>{closing}</code><span className="anatomy-connector" aria-hidden="true"/><span className="anatomy-part-label"><small>03</small>Tag penutup</span></div>
    </div>
    <p className="anatomy-caption">Tag pembuka + isi + tag penutup membentuk satu elemen.</p>
  </figure>;
}
