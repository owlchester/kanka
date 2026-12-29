
window.formErrorHandler = function(err, form) {
    // Remove any existing errors from the form
    const existingErrors = form.querySelectorAll('.input-error');
    existingErrors.forEach(field => {
        field.classList.remove('input-error');
    });
    form.querySelectorAll('[data-form-error]').forEach(error => error.remove());

    form.querySelector('#entity-form-generic-error')?.classList.add('hidden');

    // Re-enable the submit button
    const submitBtn = form.querySelector('.btn-primary');
    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.classList.remove('loading');
    }

    // If we have a 503 error status, let's assume it's from cloudflare and help the user
    // properly save their data.
    if (err.status === 503) {
        window.showToast(err.data?.message, 'error');
        return;
    }

    // If it's 403, the session is gone
    if (err.status === 403) {
        form.querySelector('#entity-form-403-error')?.classList.remove('hidden');
        return;
    }

    // No errors? Probably a backend error
    if (!err.data?.errors) {
        window.showToast(err.data?.message, 'error');
        return;
    }
    const errors = err.data.errors;
    const unmatched = [];
    for (const [name, messages] of Object.entries(errors)) {
        const field = errorField(form, name);
        if (!field || field.type === 'hidden') {
            unmatched.push(messages[0]);
            continue;
        }
        field.classList.add('input-error');
        const error = document.createElement('div');
        error.classList.add('text-error-content', 'text-sm');
        error.setAttribute('data-form-error', '');
        error.setAttribute('role', 'alert');
        error.textContent = messages[0];
        field.parentNode.append(error);
    }

    if (unmatched.length) {
        const generic = form.querySelector('#entity-form-generic-error');
        if (generic) {
            generic.querySelector('.error-logs').textContent = unmatched.join(' ');
            generic.classList.remove('hidden');
            generic.scrollIntoView({ block: 'center' });
        } else {
            window.showToast(unmatched.join(' '), 'error');
        }
    }

    jumpToError(form, errors);
};

const errorField = (form, name) => form.querySelector('[name="' + name + '"]')
    ?? form.querySelector('[name="' + name.split('.')[0] + '[]"]');

const jumpToError = (form, errors) => {
    // Find the first error and if it has an associated field
    const firstErrorField = Object.keys(errors)
        .map(name => errorField(form, name))
        .find(field => field && field.type !== 'hidden');
    // It's a generic error unrelated to a field? End it here
    if (!firstErrorField) {
        return;
    }

    // If we can actually find the first element, switch to it and the correct tab.
    const firstPane = firstErrorField.closest('.tab-pane');
    const tabs = firstPane?.closest('.nav-tabs-custom');
    const tab = tabs?.querySelector('a[href="#' + firstPane.id + '"]')?.closest('li');
    if (tab) {
        tabs.querySelector('.tab-pane.active')?.classList.remove('active');
        tabs.querySelector('.nav-tabs li.active')?.classList.remove('active');
        firstPane.classList.add('active');
        tab.classList.add('active');
    }

    const inspector = firstErrorField.closest('.entry-workspace-inspector');
    if (inspector) {
        inspector.dispatchEvent(new Event('reveal-validation-error'));
    }

    let details = firstErrorField.closest('details');
    while (details) {
        details.open = true;
        details = details.parentElement?.closest('details');
    }

    focusOnField(firstErrorField);
};

const focusOnField = (field) => {
    const control = field.tomselect?.control_input ?? field;
    control.focus({ preventScroll: true });
    control.scrollIntoView({ block: 'center', behavior: 'smooth' });
};
