export default class MotionSettings {
    #settings

    constructor(settings) {
        this.#settings = settings

        document.addEventListener('change', (event) => this.#onChange(event))
        document.addEventListener('livewire:navigated', () => this.#render())
        document.addEventListener('kurozora:settings-pane-loaded', () => this.#render())
        window.addEventListener('reduce-motion-changed', () => this.#render())
    }

    #onChange(event) {
        if (event.target.matches('[data-reduce-motion-checkbox]')) {
            this.#settings.setReduceMotion(event.target.checked)
        } else if (event.target.matches('[data-reduce-motion-sync-checkbox]')) {
            this.#settings.setReduceMotionSync(event.target.checked)
        }
    }

    #render() {
        for (const container of document.querySelectorAll('[data-motion-settings]')) {
            container.querySelector('[data-reduce-motion-checkbox]').checked = this.#settings.reduceMotion
            container.querySelector('[data-reduce-motion-sync-checkbox]').checked = this.#settings.reduceMotionSync
        }
    }
}
