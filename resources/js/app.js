const navToggle = document.querySelector('[data-nav-toggle]');
const navMenu = document.querySelector('[data-nav-menu]');

document.querySelectorAll('[data-local-time]').forEach((element) => {
    const instant = new Date(element.dateTime);
    if (Number.isNaN(instant.getTime())) return;

    const options = { dateStyle: 'medium' };
    if (!element.hasAttribute('data-local-date')) options.timeStyle = 'short';
    element.textContent = new Intl.DateTimeFormat(undefined, options).format(instant);
});

const closeNavigation = ({ closeMenu = false } = {}) => {
    document.querySelectorAll('.nav-dropdown.is-open').forEach((dropdown) => {
        dropdown.classList.remove('is-open');
        dropdown.querySelector('[data-dropdown-toggle]')?.setAttribute('aria-expanded', 'false');
    });

    if (closeMenu) {
        navMenu?.classList.remove('is-open');
        navToggle?.setAttribute('aria-expanded', 'false');
    }
};

navToggle?.addEventListener('click', () => {
    const isOpen = navMenu?.classList.toggle('is-open') ?? false;
    navToggle.setAttribute('aria-expanded', String(isOpen));
    if (!isOpen) {
        closeNavigation();
    }
});

document.querySelectorAll('[data-dropdown-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const dropdown = toggle.closest('.nav-dropdown');
        const wasOpen = dropdown?.classList.contains('is-open') ?? false;
        closeNavigation();
        if (!wasOpen) {
            dropdown?.classList.add('is-open');
            toggle.setAttribute('aria-expanded', 'true');
        }
    });
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Node)) {
        return;
    }

    if (!navMenu?.contains(event.target) && !navToggle?.contains(event.target)) {
        closeNavigation({ closeMenu: navMenu?.classList.contains('is-open') ?? false });
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        const hadOpenDropdown = document.querySelector('.nav-dropdown.is-open');
        const menuIsOpen = navMenu?.classList.contains('is-open') ?? false;
        closeNavigation({ closeMenu: menuIsOpen });
        if (menuIsOpen) {
            navToggle?.focus();
        } else if (hadOpenDropdown instanceof HTMLElement) {
            hadOpenDropdown.querySelector('[data-dropdown-toggle]')?.focus();
        }
    }
});

document.querySelectorAll('[data-pill-direction]').forEach((button) => {
    button.addEventListener('click', () => {
        const row = button.closest('.pill-carousel')?.querySelector('[data-pill-row]');
        if (!(row instanceof HTMLElement)) return;
        const direction = button.getAttribute('data-pill-direction') === 'left' ? -1 : 1;
        row.scrollBy({ left: direction * 280, behavior: 'smooth' });
    });
});

navMenu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => closeNavigation({ closeMenu: true }));
});

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(reveal));
        toggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        toggle.textContent = reveal ? 'Hide' : 'Show';
    });
});

const buyerOnlyFields = document.querySelectorAll('[data-buyer-only]');
const sellerOnlyFields = document.querySelectorAll('[data-seller-only]');
const monthlyBudget = document.getElementById('monthly_budget');
const registrationRoles = document.querySelectorAll('input[name="role"]');
const registrationEmailLabel = document.querySelector('[data-contact-email-label]');
const registrationEmail = document.getElementById('email');
const registrationSubmit = document.querySelector('[data-register-submit]');

const updateRegistrationRole = () => {
    const isBuying = document.querySelector('input[name="role"]:checked')?.value !== 'publisher';

    buyerOnlyFields.forEach((field) => {
        field.hidden = !isBuying;
        field.querySelectorAll('input, select, textarea').forEach((control) => {
            control.disabled = !isBuying;
        });
    });

    sellerOnlyFields.forEach((field) => {
        field.hidden = isBuying;
        field.querySelectorAll('input, select, textarea').forEach((control) => {
            control.disabled = isBuying;
        });
    });

    if (monthlyBudget instanceof HTMLSelectElement) {
        monthlyBudget.required = isBuying;
    }

    if (registrationEmailLabel instanceof HTMLElement && registrationEmail instanceof HTMLInputElement) {
        registrationEmailLabel.textContent = isBuying ? 'Email' : 'Contact email';
        registrationEmail.placeholder = isBuying ? 'Your email' : 'Contact email';
    }

    if (registrationSubmit instanceof HTMLButtonElement) {
        registrationSubmit.textContent = isBuying ? 'Create account' : 'Request access';
        registrationSubmit.classList.toggle('register-submit-request-access', !isBuying);
    }
};

registrationRoles.forEach((role) => {
    role.addEventListener('change', updateRegistrationRole);
});

updateRegistrationRole();

const pageEditor = document.querySelector('[data-page-editor-canvas]');
const pageEditorSource = document.querySelector('[data-page-editor-source]');
const pageEditorForm = pageEditor?.closest('form');
const pagePreview = document.querySelector('[data-page-preview]');
const pagePreviewToggle = document.querySelector('[data-page-preview-toggle]');

if (pageEditor instanceof HTMLElement && pageEditorSource instanceof HTMLTextAreaElement && pageEditorForm instanceof HTMLFormElement) {
    if (!pageEditor.innerHTML.trim() && pageEditorSource.value) {
        pageEditor.textContent = pageEditorSource.value;
    }

    pageEditorSource.classList.add('visually-hidden');
    pageEditor.setAttribute('contenteditable', 'true');

    const syncPageEditor = () => {
        pageEditorSource.value = pageEditor.innerHTML;
        if (pagePreview instanceof HTMLIFrameElement && !pagePreview.hidden) {
            renderPagePreview();
        }
    };

    const renderPagePreview = () => {
        if (!(pagePreview instanceof HTMLIFrameElement)) {
            return;
        }

        pagePreview.srcdoc = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>
            body{max-width:760px;margin:40px auto;padding:0 24px;color:#2d4149;font:18px/1.8 system-ui,sans-serif}
            h2,h3{color:#202c38;line-height:1.25}h2{margin-top:2em;font-size:2em}h3{margin-top:1.7em;font-size:1.45em}
            blockquote{margin:1.5em 0;padding:.6em 1.2em;border-left:4px solid #0b9278;background:#f3f8f7;color:#52666d}
            figure{margin:2em 0;text-align:center}figure img{max-width:100%;height:auto;border-radius:12px}figcaption{margin-top:.5em;color:#75818b;font-size:.85em}
            hr{margin:2em 0;border:0;border-top:1px solid #dce5e2}a{color:#087e79}
            </style></head><body>${pageEditorSource.value}</body></html>`;
    };

    pageEditor.addEventListener('input', syncPageEditor);

    document.querySelectorAll('[data-editor-command]').forEach((button) => {
        button.addEventListener('mousedown', (event) => event.preventDefault());
        button.addEventListener('click', () => {
            if (!(button instanceof HTMLButtonElement)) {
                return;
            }

            const command = button.dataset.editorCommand;
            let value = button.dataset.editorValue ?? null;

            if (command === 'createLink' && value === 'prompt') {
                value = window.prompt('Enter a link URL');
                if (!value) {
                    return;
                }
            }

            pageEditor.focus();
            document.execCommand(command ?? '', false, value);
            syncPageEditor();
        });
    });

    document.querySelectorAll('[data-page-block]').forEach((button) => {
        button.addEventListener('mousedown', (event) => event.preventDefault());
        button.addEventListener('click', () => {
            if (!(button instanceof HTMLButtonElement)) {
                return;
            }

            const blocks = {
                paragraph: '<p>Write your paragraph here.</p>',
                heading: '<h2>Section heading</h2>',
                subheading: '<h3>Subheading</h3>',
                list: '<ul><li>List item</li><li>List item</li></ul>',
                'numbered-list': '<ol><li>First item</li><li>Second item</li></ol>',
                quote: '<blockquote><p>Add a quote or callout.</p></blockquote>',
                divider: '<hr>',
            };
            let html = blocks[button.dataset.pageBlock];

            if (button.dataset.pageBlock === 'image') {
                const source = window.prompt('Enter an image URL (https:// or a site-relative path)');
                if (!source) {
                    return;
                }

                const trimmedSource = source.trim();
                let parsedSource;
                try {
                    parsedSource = new URL(trimmedSource, window.location.origin);
                } catch {
                    window.alert('Enter a valid image URL.');
                    return;
                }

                if (!['http:', 'https:'].includes(parsedSource.protocol) || trimmedSource.startsWith('//') || trimmedSource.includes('\\')) {
                    window.alert('Use an HTTP, HTTPS, or site-relative image URL.');
                    return;
                }

                const alt = window.prompt('Describe the image for accessibility', '') ?? '';
                const image = document.createElement('img');
                image.src = trimmedSource.startsWith('/') ? trimmedSource : parsedSource.href;
                image.alt = alt;
                const figure = document.createElement('figure');
                figure.append(image);
                html = figure.outerHTML;
            }

            if (!html) {
                return;
            }

            pageEditor.focus();
            document.execCommand('insertHTML', false, html);
            syncPageEditor();
        });
    });

    pagePreviewToggle?.addEventListener('click', () => {
        if (!(pagePreview instanceof HTMLIFrameElement) || !(pagePreviewToggle instanceof HTMLButtonElement)) {
            return;
        }

        pagePreview.hidden = !pagePreview.hidden;
        pagePreviewToggle.setAttribute('aria-expanded', String(!pagePreview.hidden));
        pagePreviewToggle.textContent = pagePreview.hidden ? 'Preview' : 'Hide preview';
        if (!pagePreview.hidden) {
            renderPagePreview();
        }
    });

    pageEditorForm.addEventListener('submit', syncPageEditor);
    syncPageEditor();
}

const testimonialSection = document.querySelector('[data-testimonials]');

if (testimonialSection instanceof HTMLElement) {
    const testimonialCards = [...testimonialSection.querySelectorAll('[data-testimonial-card]')];
    const tiltCards = testimonialCards.filter((card) => card.hasAttribute('data-tilt'));
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        testimonialCards.forEach((card) => card.classList.add('is-visible'));
    } else {
        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });

        testimonialCards.forEach((card) => observer.observe(card));
    }

    if (!prefersReducedMotion && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        tiltCards.forEach((card) => {
            card.addEventListener('pointermove', (event) => {
                if (event.pointerType !== 'mouse') {
                    return;
                }

                const bounds = card.getBoundingClientRect();
                const horizontal = (event.clientX - bounds.left) / bounds.width - 0.5;
                const vertical = (event.clientY - bounds.top) / bounds.height - 0.5;

                card.style.setProperty('--tilt-x', `${(-vertical * 4).toFixed(2)}deg`);
                card.style.setProperty('--tilt-y', `${(horizontal * 4).toFixed(2)}deg`);
            });

            card.addEventListener('pointerleave', () => {
                card.style.setProperty('--tilt-x', '0deg');
                card.style.setProperty('--tilt-y', '0deg');
            });
        });
    }
}
