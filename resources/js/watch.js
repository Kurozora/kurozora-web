import PlyrManager from './helpers/plyr'

window.PlyrManager = PlyrManager
window.dispatchEvent(new Event('plyrmanagerloaded'))
