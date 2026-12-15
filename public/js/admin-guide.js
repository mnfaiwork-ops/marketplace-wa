(() => {
  const form = document.getElementById('guide-form');
  if (!form) return;
  let n = 0;
  const fresh = () => `n${++n}`;
  const html = (id) => document.getElementById(id).innerHTML.replaceAll('__i__', fresh());
  const rowsOf = (time) => form.querySelector(`[data-rows="${time}"]`);

  const syncEmpty = () => form.querySelectorAll('[data-rows]').forEach(r => {
    form.querySelector(`[data-empty="${r.dataset.rows}"]`).hidden = r.children.length > 0;
    const chip = form.querySelector(`[data-count="${r.dataset.rows}"]`);
    chip.textContent = `${chip.textContent.split(' · ')[0]} · ${r.children.length}`;
  });

  const addRow = (time) => {
    rowsOf(time).insertAdjacentHTML('beforeend', html('row-tpl'));
    const row = rowsOf(time).lastElementChild;
    row.querySelector('[data-time]').value = time;
    row.querySelector('input').focus();
    syncEmpty();
  };

  form.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    const row = b.closest('[data-row]');
    if (b.dataset.add) addRow(b.dataset.add);
    else if (b.hasAttribute('data-add-tip')) form.querySelector('[data-tips]').insertAdjacentHTML('beforeend', html('tip-tpl'));
    else if (b.hasAttribute('data-del')) { (row || b.closest('.guide-tip')).remove(); syncEmpty(); }
    else if (b.hasAttribute('data-up') && row.previousElementSibling) row.previousElementSibling.before(row);
    else if (b.hasAttribute('data-down') && row.nextElementSibling) row.nextElementSibling.after(row);
    if (b.hasAttribute('data-up') || b.hasAttribute('data-down')) b.focus();
  });

  form.addEventListener('change', (e) => {
    if (!e.target.matches('[data-time]')) return;
    rowsOf(e.target.value).append(e.target.closest('[data-row]'));
    syncEmpty();
  });

  // Drag by the grip. The arrow buttons stay for keyboard use. A row can be dropped into any time-of-day list.
  let dragged = null;
  form.addEventListener('pointerdown', (e) => {
    const row = e.target.closest('[data-grip]')?.closest('[data-row]');
    if (row) row.draggable = true;
  });
  form.addEventListener('dragstart', (e) => {
    dragged = e.target.closest?.('[data-row]');
    if (!dragged) return;
    dragged.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', '');
  });
  form.addEventListener('dragover', (e) => {
    if (!dragged) return;
    const list = e.target.closest('[data-rows]');
    if (!list) return;
    e.preventDefault();
    form.querySelectorAll('.drop-before').forEach(r => r.classList.remove('drop-before'));
    const over = e.target.closest('[data-row]');
    if (over && over !== dragged) over.classList.add('drop-before');
  });
  form.addEventListener('drop', (e) => {
    if (!dragged) return;
    const list = e.target.closest('[data-rows]');
    if (!list) return;
    e.preventDefault();
    const over = e.target.closest('[data-row]');
    if (over && over !== dragged) over.before(dragged); else if (!over) list.append(dragged);
    dragged.querySelector('[data-time]').value = list.dataset.rows;
    syncEmpty();
  });
  form.addEventListener('dragend', () => {
    dragged?.classList.remove('dragging');
    dragged && (dragged.draggable = false);
    form.querySelectorAll('.drop-before').forEach(r => r.classList.remove('drop-before'));
    dragged = null;
  });
})();
