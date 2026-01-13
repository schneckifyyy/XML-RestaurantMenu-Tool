import { Controller } from '@hotwired/stimulus';

// Toggles expand/collapse of a menu section
export default class extends Controller {
    static targets = ['body', 'icon'];
    static values = { open: { type: Boolean, default: true } };

    connect() {
        this.refresh();
    }

    toggle() {
        this.openValue = !this.openValue;
        this.refresh();
    }

    refresh() {
        if (this.hasBodyTarget) {
            this.bodyTarget.hidden = !this.openValue;
        }

        if (this.hasIconTarget) {
            this.iconTarget.textContent = this.openValue ? '−' : '+';
        }

        this.element.classList.toggle('menu-section--collapsed', !this.openValue);
    }
}


