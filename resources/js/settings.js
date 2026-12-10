import KSettings from './helpers/settings'
import SettingsOverlay from './helpers/settings-overlay'
import DisplaySettings from './helpers/settings/DisplaySettings'
import LibrarySettings from './helpers/settings/LibrarySettings'
import SettingsForms from './helpers/settings/SettingsForms'

window.settings = new KSettings()
new SettingsOverlay()
new DisplaySettings(window.settings)
new LibrarySettings(window.settings)
new SettingsForms()
