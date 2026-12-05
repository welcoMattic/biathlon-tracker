import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['iconSun', 'iconMoon'];

    connect() {
        this.render();
    }

    toggle() {
        const current = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
        this.apply(current === 'dark' ? 'light' : 'dark');
    }

    apply(theme) {
        document.documentElement.dataset.theme = theme;
        try { localStorage.setItem('theme', theme); } catch (e) {}
        this.render();
    }

    render() {
        const dark = document.documentElement.dataset.theme === 'dark';
        if (this.hasIconSunTarget) this.iconSunTarget.hidden = dark;
        if (this.hasIconMoonTarget) this.iconMoonTarget.hidden = !dark;
    }
}
