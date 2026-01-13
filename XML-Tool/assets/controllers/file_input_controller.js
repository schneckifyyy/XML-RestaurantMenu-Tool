import { Controller } from '@hotwired/stimulus';

// Enhances a file input: hides the native control and mirrors the selected
// filename into a styled label.
export default class extends Controller {
    static targets = ['input', 'labelText'];

    connect() {
        this.defaultText = this.labelTextTarget.textContent || 'Datei auswählen';
    }

    update() {
        const file = this.inputTarget.files[0];

        if (file) {
            this.labelTextTarget.textContent = `Datei: ${file.name}`;
            this.labelTextTarget.parentElement.classList.add('custom-file-upload--success');
        } else {
            this.labelTextTarget.textContent = this.defaultText;
            this.labelTextTarget.parentElement.classList.remove('custom-file-upload--success');
        }
    }
}


