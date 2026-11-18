document.querySelectorAll('input[data-upload-rules]').forEach(input => {
  const allowed = new Set(['pdf', 'doc', 'docx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']);
  const error = document.getElementById(input.id + '-error');

  function validate() {
    const file = input.files[0];
    let message = '';
    if (file) {
      const extension = file.name.split('.').pop().toLowerCase();
      if (!allowed.has(extension)) {
        message = 'Only PDF, Word, PowerPoint, and image files are allowed.';
      } else if (file.size > 50 * 1024 * 1024) {
        message = 'Choose a file no larger than 50 MB.';
      }
    }
    error.textContent = message;
    error.style.display = message ? '' : 'none';
    return !message;
  }

  input.addEventListener('change', validate);
  input.form.addEventListener('submit', event => {
    if (!validate()) event.preventDefault();
  });
});
