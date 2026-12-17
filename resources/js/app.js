import Swal from 'sweetalert2';
import hljs from 'highlight.js/lib/core';
import bash from 'highlight.js/lib/languages/bash';
import css from 'highlight.js/lib/languages/css';
import javascript from 'highlight.js/lib/languages/javascript';
import json from 'highlight.js/lib/languages/json';
import php from 'highlight.js/lib/languages/php';
import plaintext from 'highlight.js/lib/languages/plaintext';
import sql from 'highlight.js/lib/languages/sql';
import typescript from 'highlight.js/lib/languages/typescript';
import xml from 'highlight.js/lib/languages/xml';
import yaml from 'highlight.js/lib/languages/yaml';

hljs.registerLanguage('bash', bash);
hljs.registerLanguage('css', css);
hljs.registerLanguage('javascript', javascript);
hljs.registerLanguage('json', json);
hljs.registerLanguage('php', php);
hljs.registerLanguage('plaintext', plaintext);
hljs.registerLanguage('sql', sql);
hljs.registerLanguage('typescript', typescript);
hljs.registerLanguage('xml', xml);
hljs.registerLanguage('yaml', yaml);

window.Swal = Swal;

const escapeHtml = (value) =>
    String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');

const baseCustomClasses = {
    popup: 'lks-swal-popup',
    title: 'lks-swal-title',
    htmlContainer: 'lks-swal-html',
    actions: 'lks-swal-actions',
    confirmButton: 'lks-swal-confirm',
    cancelButton: 'lks-swal-cancel',
};

const showToast = (title, icon = 'success') => {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon,
        title: String(title),
        showConfirmButton: false,
        timer: 3200,
        timerProgressBar: true,
        customClass: {
            popup: 'lks-swal-toast',
            title: 'lks-swal-title',
        },
    });
};

const showFlashPopups = () => {
    const flashEl = document.getElementById('swal-flash-data');
    if (!flashEl) {
        return;
    }

    let payload;
    try {
        payload = JSON.parse(flashEl.textContent || '{}');
    } catch {
        return;
    }

    if (payload.generated_code && payload.generated_code.code) {
        const name = escapeHtml(payload.generated_code.student_name || 'Student');
        const code = escapeHtml(payload.generated_code.code);

        Swal.fire({
            icon: 'success',
            title: `Access code for ${name}`,
            html: `
                <p style="margin-bottom:0.75rem;">Copy this one-time access code now. Only its hash is stored and it will not be shown again.</p>
                <div style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:1.5rem;font-weight:700;letter-spacing:0.2em;padding:0.75rem 1rem;border-radius:0.5rem;border:1px solid #e5e5e0;background:#fafaf8;color:#141413;user-select:all;">${code}</div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Copy code',
            cancelButtonText: 'Done',
            buttonsStyling: false,
            customClass: baseCustomClasses,
        }).then((result) => {
            if (result.isConfirmed && navigator.clipboard) {
                navigator.clipboard.writeText(payload.generated_code.code).then(() => {
                    showToast('Access code copied to clipboard');
                });
            }
        });

        return;
    }

    if (Array.isArray(payload.errors) && payload.errors.length > 0) {
        const listHtml = payload.errors
            .map((err) => `<li style="text-align:left;margin-bottom:0.25rem;">${escapeHtml(err)}</li>`)
            .join('');

        Swal.fire({
            icon: 'error',
            title: 'Please check the form',
            html: `<ul style="list-style:disc;padding-left:1.25rem;margin:0;">${listHtml}</ul>`,
            confirmButtonText: 'Understood',
            buttonsStyling: false,
            customClass: baseCustomClasses,
        });

        return;
    }

    if (payload.status) {
        showToast(payload.status);
    }
};

const bindConfirmForms = () => {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const confirmMessage = form.dataset.confirm;
        if (!confirmMessage || form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();

        const title = form.dataset.confirmTitle || 'Confirm action';
        const confirmButtonText = form.dataset.confirmButton || 'Confirm';
        const tone = form.dataset.confirmTone || 'danger';

        Swal.fire({
            icon: tone === 'danger' ? 'warning' : 'question',
            title,
            text: confirmMessage,
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            buttonsStyling: false,
            customClass: {
                ...baseCustomClasses,
                confirmButton: tone === 'dark' ? 'lks-swal-confirm-dark' : 'lks-swal-confirm',
            },
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
        });
    });
};

const highlightCodeLines = () => {
    document.querySelectorAll('code.hljs-line:not([data-highlighted="yes"])').forEach((el) => {
        const lang = el.dataset.lang || 'plaintext';
        const raw = el.textContent || '';
        if (lang !== 'plaintext' && hljs.getLanguage(lang) && raw.trim() !== '') {
            try {
                el.innerHTML = hljs.highlight(raw, { language: lang, ignoreIllegals: true }).value;
            } catch {
                // keep escaped text fallback
            }
        }
        el.dataset.highlighted = 'yes';
    });
};

const bindCopyButtons = () => {
    document.addEventListener('click', (event) => {
        const btn = event.target instanceof Element ? event.target.closest('[data-copy-target]') : null;
        if (!btn) {
            return;
        }

        const targetId = btn.getAttribute('data-copy-target');
        const source = targetId ? document.getElementById(targetId) : null;
        if (!source || !navigator.clipboard) {
            return;
        }

        const text = source instanceof HTMLTextAreaElement || source instanceof HTMLInputElement
            ? source.value
            : source.textContent || '';

        navigator.clipboard.writeText(text).then(() => {
            showToast('Code copied to clipboard');
        });
    });
};

const observeCodeHighlightRoots = () => {
    highlightCodeLines();

    const observer = new MutationObserver(() => {
        highlightCodeLines();
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true,
    });
};

document.addEventListener('DOMContentLoaded', () => {
    showFlashPopups();
    bindConfirmForms();
    bindCopyButtons();
    observeCodeHighlightRoots();
});
