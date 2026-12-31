// Copy protection for the public website only. The site layout marks its
// <body> with data-copy-protection; the Filament admin never loads this.
//
// This stops casual copying: text selection (CSS), right-click / long-press
// menus, copy/cut, image dragging and the usual save/print/view-source
// shortcuts. It cannot stop screenshots or a determined technical user —
// nothing on the web can — and it is not meant to break the browser:
// keyboard navigation, focus, screen readers and form fields (verify
// search, contact form) all keep working normally, including paste.

const EDITABLE_SELECTOR = 'input, textarea, select, [contenteditable]';

export function isEditableTarget(target) {
    return target instanceof Element && target.closest(EDITABLE_SELECTOR) !== null;
}

export function isBlockedShortcut(event) {
    if (event.key === 'F12') {
        return true;
    }

    if (!event.ctrlKey && !event.metaKey) {
        return false;
    }

    const key = event.key.toLowerCase();

    // Copy, cut, select-all, save page, view source, print.
    if (['a', 'c', 'x', 's', 'u', 'p'].includes(key)) {
        return true;
    }

    // Developer-tools shortcuts.
    return Boolean(event.shiftKey) && ['i', 'j', 'c'].includes(key);
}

export function initCopyProtection(root = document) {
    if (!root.body?.hasAttribute('data-copy-protection')) {
        return false;
    }

    const guard = (event) => {
        if (!isEditableTarget(event.target)) {
            event.preventDefault();
        }
    };

    root.addEventListener('contextmenu', guard);
    root.addEventListener('copy', guard);
    root.addEventListener('cut', guard);
    root.addEventListener('dragstart', guard);
    root.addEventListener('selectstart', guard);

    root.addEventListener('keydown', (event) => {
        if (!isEditableTarget(event.target) && isBlockedShortcut(event)) {
            event.preventDefault();
        }
    });

    root.querySelectorAll('img, video').forEach((media) => {
        media.setAttribute('draggable', 'false');
    });

    return true;
}
