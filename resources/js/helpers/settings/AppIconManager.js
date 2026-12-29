export default class AppIconManager {
    localStorageKey = 'appIcon'

    apply(appIcon) {
        document.querySelectorAll('[data-app-icon-name]').forEach(function (appIconNameElement) {
            appIconNameElement.textContent = appIcon.name === 'Automatic' ? appIconNameElement.dataset.automaticTitle : appIcon.name
        })

        if (appIcon.url === null) {
            return
        }

        let appIconElements = document.querySelectorAll('#app-icon')
        appIconElements.forEach(function (appIconElement) {
            appIconElement.style.backgroundImage = `url('${appIcon.url}')`
        })

        let faviconElement = document.querySelector('[rel="shortcut icon"]')
        faviconElement.href = appIcon.url
    }
}
