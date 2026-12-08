document.addEventListener('submit', function(event) {
  var form = event.target;
  var button = form.querySelector('button[type="submit"]');
  if (!button) {
    return;
  }

  if (form.dataset.submitted === 'true') {
    event.preventDefault();
    return;
  }
  form.dataset.submitted = 'true';
  button.disabled = true;
});