{{-- Password box with a show/hide eye button. Needs: $id, $name, $autocomplete. --}}
<div class="pw-field">
  <input id="{{ $id }}" type="password" name="{{ $name }}" autocomplete="{{ $autocomplete }}" required>
  <button type="button" class="pw-toggle" data-pw-toggle="{{ $id }}" aria-controls="{{ $id }}" aria-pressed="false" aria-label="Show password" title="Show password">
    <svg class="pw-eye" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 5c-5 0-9 4.5-10 7 1 2.5 5 7 10 7s9-4.5 10-7c-1-2.5-5-7-10-7Zm0 11.5a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9Zm0-2.3a2.2 2.2 0 1 0 0-4.4 2.2 2.2 0 0 0 0 4.4Z"/></svg>
    <svg class="pw-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M3.3 2 2 3.3l3.2 3.2C3.6 7.8 2.5 9.6 2 12c1 2.5 5 7 10 7 1.7 0 3.3-.5 4.6-1.3l3.1 3.1 1.3-1.3L3.3 2Zm8.7 14.5a4.5 4.5 0 0 1-4.3-5.8l1.8 1.8a2.2 2.2 0 0 0 2.5 2.5l1.8 1.8c-.6.4-1.2.6-1.8.7Zm0-11.5c-1.2 0-2.3.2-3.3.6l2 2a4.5 4.5 0 0 1 5.8 5.8l2.9 2.9c1.5-1.3 2.6-2.8 3.1-4.3-1-2.5-5-7-10.5-7Z"/></svg>
  </button>
</div>
@once
  @push('scripts')
  <script>
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pw-toggle]');
    if (!b) return;
    var input = document.getElementById(b.dataset.pwToggle), show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    b.setAttribute('aria-pressed', show ? 'true' : 'false');
    b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    b.title = show ? 'Hide password' : 'Show password';
    b.classList.toggle('on', show);
    input.focus({ preventScroll: true });
  });
  // Never submit with the password visible, so the browser does not save it as plain text in form history.
  document.addEventListener('submit', function (e) {
    e.target.querySelectorAll('[data-pw-toggle].on').forEach(function (b) { b.click(); });
  });
  </script>
  @endpush
@endonce
