import RecapCardPicker from './helpers/recap-card-picker'
import RecapShare from './helpers/recap-share'

window.recapShare ??= new RecapShare()
new RecapCardPicker(window.recapShare)
