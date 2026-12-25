(() => {
  const dialog = document.getElementById('purchase-tin-dialog');
  if (!dialog) return;

  const form = document.getElementById('purchaseForm');
  const { supplier, address, tin, vat_nvat: vatMode } = form.elements;
  const controls = document.getElementById('purchase-tin-controls');
  const status = document.getElementById('purchase-tin-status');
  const choices = document.getElementById('purchase-tin-options');
  const prompt = document.getElementById('purchase-tin-prompt');
  const supplierKey = value => value.trim().toLowerCase();
  const tinKey = value => value.trim().replace(/[ -]/g, '');
  const multipleTins = rows => new Set(rows.map(branch => tinKey(branch.tin))).size > 1;
  let committedSupplier = supplierKey(supplier.value);
  let lookup;
  let branches = [];
  let invoiceTin = '';
  let needsChoice = false;
  let manualVat = false;

  function cancelLookup() {
    lookup?.abort();
    lookup = null;
  }

  function applyBranch(branch, confirmed = false) {
    address.value = branch.address || '';
    tin.value = branch.tin;
    const mode = String(branch.vat_nvat || '').toUpperCase();
    if (mode === 'VAT' || mode === 'NONVAT') {
      vatMode.value = mode === 'VAT' ? 'VAT' : 'NonVAT';
      window.__recalcPurchase?.();
    }
    if (confirmed) {
      manualVat = false;
      form.dispatchEvent(new Event('purchase:branch-confirmed'));
    }
    needsChoice = false;
    if (dialog.open) dialog.close();
    status.textContent = 'Supplier TIN and address selected. Check them against the invoice.';
  }

  function showChoices() {
    choices.replaceChildren();
    prompt.textContent = branches.length
      ? 'Select the TIN and address shown on the invoice.'
      : 'No saved TINs for this supplier. Add the TIN shown on the invoice.';
    for (const branch of branches) {
      const option = document.createElement('button');
      option.type = 'button';
      option.className = 'list-group-item list-group-item-action';
      const identifier = document.createElement('strong');
      identifier.textContent = branch.tin;
      const location = document.createElement('span');
      location.className = 'd-block small text-muted';
      location.textContent = branch.address || 'No address on the saved purchase';
      option.append(identifier, location);
      if (invoiceTin && tinKey(branch.tin) === tinKey(invoiceTin)) {
        option.classList.add('border-primary');
        const match = document.createElement('span');
        match.className = 'd-block small text-primary';
        match.textContent = 'Matches invoice TIN';
        option.append(match);
      }
      option.addEventListener('click', () => applyBranch(branch, true));
      choices.append(option);
    }
    if (!dialog.open) dialog.showModal();
  }

  function addNewTin() {
    cancelLookup();
    const oldBranch = branches.find(branch => tinKey(branch.tin) === tinKey(tin.value));
    // Keep an unfamiliar number already entered from the invoice.
    if (oldBranch) {
      tin.value = '';
      if (branches.some(branch => branch.address === address.value.trim())) address.value = '';
      if (!manualVat) {
        vatMode.value = 'VAT';
        window.__recalcPurchase?.();
      }
    }
    needsChoice = false;
    if (dialog.open) dialog.close();
    status.textContent = 'Enter the full TIN and branch address, and check the VAT status on the invoice.';
    tin.focus();
  }

  async function findBranches({ open = false, scannedTin = '', initial = false } = {}) {
    const name = supplier.value.trim();
    if (!name) {
      status.textContent = 'Enter a supplier first.';
      if (open) supplier.focus();
      return;
    }

    cancelLookup();
    const request = new AbortController();
    lookup = request;
    status.textContent = 'Looking up supplier TINs…';
    try {
      const params = new URLSearchParams({ type: 'supplier_branches', supplier: name });
      const response = await fetch('suggest.php?' + params, { signal: request.signal });
      if (!response.ok) throw new Error('Lookup failed');
      const results = await response.json();
      if (lookup !== request || supplierKey(supplier.value) !== supplierKey(name)) return;
      if (!Array.isArray(results)) throw new Error('Invalid lookup response');

      branches = results;
      invoiceTin = scannedTin;
      const hasMultipleTins = multipleTins(branches);
      controls.hidden = !hasMultipleTins;
      needsChoice = hasMultipleTins && !initial;
      if (initial) {
        status.textContent = '';
        return;
      }
      if (hasMultipleTins && (open || needsChoice)) {
        status.textContent = needsChoice ? 'Choose the invoice TIN or add a new one.' : '';
        showChoices();
        return;
      }

      const branch = branches[0];
      const matchesTin = branch && [tin.value, invoiceTin].every(value => !value || tinKey(value) === tinKey(branch.tin));
      const matchesAddress = branches.length === 1 && (!address.value.trim() || supplierKey(address.value) === supplierKey(branch.address || ''));
      if (matchesTin && matchesAddress && !manualVat) {
        // Preserve the invoice spelling of fields already entered or scanned.
        const enteredTin = tin.value;
        const enteredAddress = address.value;
        applyBranch(branch);
        if (enteredTin) tin.value = enteredTin;
        if (enteredAddress) address.value = enteredAddress;
      } else {
        status.textContent = branch
          ? 'Check the invoice details or use Choose TIN to see the saved branch.'
          : 'No saved TIN for this supplier. Enter the invoice TIN and branch address.';
      }
    } catch (error) {
      if (lookup === request) status.textContent = 'Could not load supplier TINs. Enter the invoice details manually or retry.';
    } finally {
      if (lookup === request) lookup = null;
    }
  }

  function commitSupplier() {
    const key = supplierKey(supplier.value);
    if (key === committedSupplier) return;
    if (committedSupplier) {
      address.value = '';
      tin.value = '';
      vatMode.value = 'VAT';
      manualVat = false;
      window.__recalcPurchase?.();
    }
    committedSupplier = key;
    branches = [];
    controls.hidden = true;
    needsChoice = false;
    invoiceTin = '';
    status.textContent = '';
    if (key) findBranches();
  }

  supplier.addEventListener('input', () => {
    if (supplierKey(supplier.value) === committedSupplier) {
      controls.hidden = !multipleTins(branches);
      return;
    }
    cancelLookup();
    controls.hidden = true;
    needsChoice = false;
    status.textContent = '';
  });
  supplier.addEventListener('change', commitSupplier);
  supplier.addEventListener('blur', commitSupplier);
  for (const field of [tin, address, vatMode]) {
    field.addEventListener('input', () => {
      if (lookup) {
        cancelLookup();
        status.textContent = '';
      }
      if (field === tin) needsChoice = false;
      if (field === vatMode) manualVat = true;
    });
  }

  document.getElementById('choose-purchase-tin').addEventListener('click', () => {
    findBranches({ open: true, scannedTin: invoiceTin });
  });
  document.getElementById('add-purchase-tin').addEventListener('click', addNewTin);
  dialog.querySelector('[data-add-purchase-tin]').addEventListener('click', addNewTin);
  dialog.querySelector('[data-close-purchase-tin]').addEventListener('click', () => dialog.close());

  form.addEventListener('purchase:photo-reviewed', event => {
    committedSupplier = supplierKey(supplier.value);
    if (!committedSupplier) return;
    const scanSupplier = supplierKey(event.detail.supplier || '');
    if (scanSupplier && scanSupplier !== committedSupplier) return;
    findBranches({ scannedTin: event.detail.tin || '' });
  });

  form.addEventListener('submit', event => {
    if (lookup || needsChoice) {
      event.preventDefault();
      if (needsChoice) showChoices();
    }
  });

  form.addEventListener('reset', () => {
    cancelLookup();
    branches = [];
    controls.hidden = true;
    invoiceTin = '';
    needsChoice = false;
    manualVat = false;
    status.textContent = '';
    queueMicrotask(() => {
      committedSupplier = supplierKey(supplier.value);
      if (committedSupplier) findBranches({ initial: true });
    });
  });

  if (committedSupplier) findBranches({ initial: true });
})();
