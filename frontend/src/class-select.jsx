import { useEffect, useRef, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faCheck, faChevronDown } from '@fortawesome/free-solid-svg-icons';

// Select-only combobox: focus stays on the trigger while the active option changes.
export function ClassSelect({ id, label, value, options, disabled = false, onChange }) {
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState(0);
  const [position, setPosition] = useState({ side: 'bottom', height: 288 });
  const root = useRef(null);
  const trigger = useRef(null);
  const menu = useRef(null);
  const typing = useRef({ text: '', time: 0 });
  const selected = options.findIndex(option => option.value === value);
  const activeOption = Math.min(active, options.length - 1);

  useEffect(() => { setOpen(false); }, [value, disabled]);

  useEffect(() => {
    if (!open) return;
    function place() {
      const rect = trigger.current.getBoundingClientRect();
      const below = window.innerHeight - rect.bottom - 16;
      const above = rect.top - 16;
      const side = below < Math.min(288, options.length * 44 + 12) && above > below ? 'top' : 'bottom';
      setPosition({ side, height: Math.min(288, Math.max(44, side === 'top' ? above : below)) });
    }
    function outside(event) { if (!root.current?.contains(event.target)) setOpen(false); }
    place();
    document.addEventListener('pointerdown', outside);
    window.addEventListener('resize', place);
    window.addEventListener('scroll', place, true);
    return () => {
      document.removeEventListener('pointerdown', outside);
      window.removeEventListener('resize', place);
      window.removeEventListener('scroll', place, true);
    };
  }, [open, options.length]);

  useEffect(() => {
    if (open) menu.current?.children[activeOption]?.scrollIntoView({ block: 'nearest' });
  }, [open, activeOption]);

  function expand(index = Math.max(0, selected)) {
    setActive(index);
    setOpen(true);
  }

  function choose(index) {
    if (!options[index]) return;
    setOpen(false);
    onChange(options[index].value);
  }

  function onKeyDown(event) {
    if (event.key === 'Tab') { setOpen(false); return; }
    if (event.key === 'Escape') { if (open) { event.preventDefault(); event.stopPropagation(); setOpen(false); } return; }
    if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
      event.preventDefault();
      if (event.key === 'Home') expand(0);
      else if (event.key === 'End') expand(options.length - 1);
      else if (!open) expand();
      else setActive(index => Math.max(0, Math.min(options.length - 1, index + (event.key === 'ArrowDown' ? 1 : -1))));
      return;
    }
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      if (open) choose(activeOption); else expand();
      return;
    }
    if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
      event.preventDefault();
      const now = Date.now();
      const previous = now - typing.current.time < 700 ? typing.current.text : '';
      const text = previous + event.key.toLocaleLowerCase();
      typing.current = { text, time: now };
      // Repeated letters cycle matching options, just like a native select.
      const prefix = [...text].every(char => char === text[0]) ? text[0] : text;
      const start = prefix.length === 1 ? (open ? activeOption : selected) + 1 : 0;
      for (let offset = 0; offset < options.length; offset++) {
        const index = (start + offset + options.length) % options.length;
        if (options[index].label.toLocaleLowerCase().startsWith(prefix)) { expand(index); break; }
      }
    }
  }

  return <div className="class-filter-field">
    <label id={id + '-label'} htmlFor={id}>{label}</label>
    <div className="class-select-wrap" ref={root}>
      <button ref={trigger} id={id} type="button" className="class-select-trigger" role="combobox" aria-labelledby={id + '-label'} aria-controls={id + '-options'} aria-expanded={open} aria-haspopup="listbox" aria-activedescendant={open && activeOption >= 0 ? id + '-option-' + activeOption : undefined} disabled={disabled} onKeyDown={onKeyDown} onBlur={() => setOpen(false)} onClick={() => { typing.current = { text: '', time: 0 }; if (open) setOpen(false); else expand(); }}>
        <span>{options[selected]?.label || value}</span><FontAwesomeIcon icon={faChevronDown} aria-hidden="true" />
      </button>
      {open && <ul ref={menu} id={id + '-options'} className="class-select-menu" role="listbox" aria-labelledby={id + '-label'} data-side={position.side} style={{ maxHeight: position.height }}>
        {options.map((option, index) => <li id={id + '-option-' + index} key={option.value} role="option" aria-selected={index === selected} data-active={index === activeOption ? 'true' : undefined} onPointerMove={event => { if (event.pointerType === 'mouse') setActive(index); }} onMouseDown={event => event.preventDefault()} onClick={() => { choose(index); trigger.current?.focus({ preventScroll: true }); }}>
          <span>{option.label}</span>{index === selected && <FontAwesomeIcon icon={faCheck} aria-hidden="true" />}
        </li>)}
      </ul>}
    </div>
  </div>;
}
