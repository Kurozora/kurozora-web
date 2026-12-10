import KSettings from './helpers/settings'
import SettingsOverlay from './helpers/settings-overlay'
import DisplaySettings from './helpers/settings/DisplaySettings'
import FamilySettings from './helpers/settings/FamilySettings'
import LibrarySettings from './helpers/settings/LibrarySettings'

window.settings = new KSettings()
new SettingsOverlay()
new DisplaySettings(window.settings)
new FamilySettings()
new LibrarySettings(window.settings)
