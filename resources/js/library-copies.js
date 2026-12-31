import LibraryCopyStorage from './helpers/library/LibraryCopyStorage'

document.addEventListener('livewire:navigated', () => LibraryCopyStorage.forgetOtherAccounts())
