// Confirm before delete
document.querySelectorAll('form[data-confirm]').forEach((f) => {
  f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
});

// Image preview before upload
document.querySelectorAll('input[type=file][data-preview]').forEach((input) => {
  input.addEventListener('change', () => {
    let img = input.parentElement.querySelector('img.preview');
    const file = input.files[0];
    if (!file || !file.type.startsWith('image/')) { img?.remove(); return; }
    if (!img) { img = document.createElement('img'); img.className = 'preview'; input.after(img); }
    img.src = URL.createObjectURL(file);
  });
});

// Warn about unsaved changes
(() => {
  const form = document.querySelector('form.edit-form');
  if (!form) return;
  let dirty = false;
  form.addEventListener('input', () => { dirty = true; });
  form.addEventListener('change', () => { dirty = true; });
  form.addEventListener('submit', () => { dirty = false; });
  window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
