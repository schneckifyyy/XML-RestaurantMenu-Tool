import { Controller } from '@hotwired/stimulus';

// Controls expand/collapse of all menu sections on the page
export default class extends Controller {
    expandAll() {
        this.toggleAll(true);
    }

    collapseAll() {
        this.toggleAll(false);
    }

    toggleAll(open) {
        const sections = this.element.querySelectorAll('[data-controller~="menu-section"]');

        sections.forEach((section) => {
            const body = section.querySelector('[data-menu-section-target="body"]');
            const icon = section.querySelector('[data-menu-section-target="icon"]');

            if (!body || !icon) {
                return;
            }

            body.hidden = !open;
            icon.textContent = open ? '−' : '+';
            section.classList.toggle('menu-section--collapsed', !open);
        });
    }
}


