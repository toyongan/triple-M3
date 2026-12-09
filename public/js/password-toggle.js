document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[type="password"]').forEach((input, index) => {
        if (input.dataset.passwordToggleInitialized === 'true') return;

        input.dataset.passwordToggleInitialized = 'true';
        if (!input.id) input.id = `password-field-${index + 1}`;
        input.classList.add('password-toggle-input');

        const wrapper = document.createElement('span');
        wrapper.style.position = 'relative';
        wrapper.style.display = 'block';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.setAttribute('aria-controls', input.id);
        toggle.setAttribute('aria-label', 'Show password');
        toggle.title = 'Show password';
        toggle.style.cssText = 'position:absolute;right:10px;top:50%;transform:translateY(-50%);display:grid;place-items:center;width:32px;height:32px;padding:0;border:0;background:transparent;color:#64748b;cursor:pointer';
        toggle.innerHTML = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
        input.style.paddingRight = '44px';
        wrapper.appendChild(toggle);

        toggle.addEventListener('click', () => {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            toggle.title = visible ? 'Hide password' : 'Show password';
        });
    });
});
