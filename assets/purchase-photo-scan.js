(() => {
  const panel = document.getElementById('purchase-photo-scan');
  const form = document.getElementById('purchaseForm');
  if (!panel || !form) return;

  const status = document.getElementById('purchase-photo-status');
  const inputs = {
    date: 'Date', supplier: 'Supplier', address: 'Address', tin: 'TIN',
    description: 'Description', project_name: 'Project Name', net_view: 'Net',
    reference: 'Reference',
  };
  const suggested = new Map();
  const edited = new Set();
  const buttons = [...panel.querySelectorAll('[data-photo-picker]')];
  const initialDate = form.elements.date.value;
  const preview = document.getElementById('purchase-photo-preview');
  const original = document.getElementById('purchase-photo-original');
  const image = document.getElementById('purchase-photo-image');
  let photoUrl = null;

  function clearPhoto() {
    if (photoUrl) URL.revokeObjectURL(photoUrl);
    photoUrl = null;
    preview.hidden = true;
    preview.open = false;
    original.removeAttribute('href');
    image.removeAttribute('src');
  }

  function clearReview(input) {
    input.classList.remove('border-warning', 'border-success', 'border-2');
  }

  for (const name of Object.keys(inputs)) {
    const input = form.elements[name];
    input.addEventListener('input', event => {
      if (event.isTrusted) {
        edited.add(name);
        suggested.delete(name);
        clearReview(input);
      }
    });
  }

  form.addEventListener('purchase:branch-confirmed', () => {
    for (const name of ['supplier', 'address', 'tin']) {
      edited.add(name);
      suggested.delete(name);
      clearReview(form.elements[name]);
    }
  });

  form.addEventListener('reset', () => {
    clearPhoto();
    edited.clear();
    suggested.clear();
    for (const name of Object.keys(inputs)) clearReview(form.elements[name]);
    status.textContent = '';
  });

  async function scan(file) {
    clearPhoto();
    if (['image/jpeg', 'image/png'].includes(file.type) && file.size <= 10 * 1024 * 1024) {
      photoUrl = URL.createObjectURL(file);
      original.href = photoUrl;
      image.src = photoUrl;
      preview.hidden = false;
    }
    const body = new FormData();
    body.append('photo', file);
    body.append('csrf_token', panel.dataset.csrf);
    buttons.forEach(button => { button.disabled = true; });
    status.textContent = 'Reading photo…';
    try {
      const response = await fetch('purchase_photo_scan.php', { method: 'POST', body });
      const data = await response.json();
      if (!response.ok) throw new Error(data.message);

      const supplier = form.elements.supplier;
      const scanSupplier = String(data.fields.supplier || '').trim().toLowerCase();
      const currentSupplier = supplier.value.trim().toLowerCase();
      const supplierConflict = scanSupplier && currentSupplier && scanSupplier !== currentSupplier &&
        (edited.has('supplier') || suggested.get('supplier') !== supplier.value);
      const needsReview = [];
      const filled = [];
      for (const [name, label] of Object.entries(inputs)) {
        const input = form.elements[name];
        const value = data.fields[name];
        const previous = suggested.get(name);
        const isBranchField = name === 'address' || name === 'tin';
        const canFill = !(supplierConflict && isBranchField) && !edited.has(name) && (
          !input.value.trim() || previous === input.value ||
          (name === 'date' && input.value === initialDate)
        );
        clearReview(input);
        if (value && canFill) {
          input.value = value;
          // Use the existing purchase calculator when applying the amount.
          if (name === 'net_view') input.dispatchEvent(new Event('input', { bubbles: true }));
          suggested.set(name, input.value);
          input.classList.add('border-success', 'border-2');
          filled.push(label);
        } else if (input.required && (canFill || (value && value !== input.value))) {
          input.classList.add('border-warning', 'border-2');
          needsReview.push(label);
          if (!value && (previous === input.value || (name === 'date' && input.value === initialDate))) {
            input.value = '';
            suggested.delete(name);
            if (name === 'net_view') input.dispatchEvent(new Event('input', { bubbles: true }));
          }
        }
      }
      const messages = [];
      if (filled.length) messages.push('Filled from photo: ' + filled.join(', ') + '.');
      if (needsReview.length) messages.push('Check or complete: ' + needsReview.join(', ') + '.');
      if (!filled.length && !needsReview.length) messages.push('No form values changed.');
      preview.open = needsReview.length > 0 && !preview.hidden;
      status.textContent = messages.join(' ');
      form.dispatchEvent(new CustomEvent('purchase:photo-reviewed', { detail: { supplier: data.fields.supplier, tin: data.fields.tin } }));
    } catch (error) {
      status.textContent = error instanceof SyntaxError
        ? 'The scan could not finish. Refresh your session or enter the purchase manually.'
        : (error.message || 'The scan could not finish.');
    } finally {
      buttons.forEach(button => { button.disabled = false; });
    }
  }

  for (const button of buttons) {
    const picker = document.getElementById(button.dataset.photoPicker);
    button.addEventListener('click', () => picker.click());
    picker.addEventListener('change', () => {
      const file = picker.files[0];
      picker.value = '';
      if (file && !button.disabled) scan(file);
    });
  }
})();
