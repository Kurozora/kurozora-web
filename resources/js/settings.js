import KSettings from './helpers/settings'
import SettingsOverlay from './helpers/settings-overlay'
import DisplaySettings from './helpers/settings/DisplaySettings'
import LibraryPlace from './helpers/settings/LibraryPlace'
import LibrarySettings from './helpers/settings/LibrarySettings'
import MotionSettings from './helpers/settings/MotionSettings'
import NotificationSettings from './helpers/settings/NotificationSettings'
import ReleaseReminders from './helpers/settings/ReleaseReminders'
import SettingsForms from './helpers/settings/SettingsForms'

window.settings = new KSettings()
new SettingsOverlay()
new DisplaySettings(window.settings)
new LibraryPlace()
new LibrarySettings(window.settings)
new MotionSettings(window.settings)
new NotificationSettings(window.settings)
new ReleaseReminders(window.settings)
new SettingsForms()
