// livewire.js

// The published copy is imported because the Docker asset build has no vendor directory.
import { Livewire } from '../../public/vendor/livewire/livewire.esm.js'

document.addEventListener('DOMContentLoaded', () => Livewire.start())
