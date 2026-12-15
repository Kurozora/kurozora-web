import controls from '../utilities/controls'

export default class Amplify {
    /**
     * The Plyr instance.
     *
     * @param {Plyr} player - player
     */
    #player

    /**
     * The Storage instance.
     *
     * @param {Storage} storage - storage
     */
    #storage

    /**
     * The audio graph that amplifies the media.
     *
     * @type {?{context: AudioContext, gain: GainNode}}
     */
    #audioGraph = null

    /**
     * The selected amplification level.
     *
     * @type {number}
     */
    #level = 1.0

    /**
     * The minimum amplification value.
     *
     * @type {number}
     */
    #minimumAmplification = -2

    /**
     * The maximum amplification value.
     *
     * @type {number}
     */
    #maximumAmplification = 3.0

    /**
     * Create a new instance of Kurozora Player.
     *
     * @constructor
     *
     * @param {Plyr} player - player
     * @param {Storage} storage - storage
     */
    constructor(player, storage) {
        this.#player = player
        this.#storage = storage

        const { config } = this.#player

        if (config.amplify === undefined) {
            // Amplify default and options to display
            this.#player.config.amplify = {
                selected: 1.0,
                options: [0, 0.5, 0.75, 1.0, 1.25, 1.5, 1.75, 2.0, 2.5, 3.0, 4.0],
            }
        } else {
            this.#player.config.amplify.options = config.amplify.options.filter((option) => option >= this.#minimumAmplification && option <= this.#maximumAmplification)
        }

        this.#setupAmplify()
        this.#player.on('play', () => this.#applyLevel())

        if (this.#player.playing) {
            this.#applyLevel()
        }
    }

    /**
     * Configure the amplify list in the player.
     */
    #setupAmplify() {
        const { config } = this.#player
        const container = this.#player.elements.container
        let settingID = container.querySelector('.plyr__menu__container').getAttribute('id').replace('plyr-settings-', '')
        let amplifyMenu = 'plyr-settings-' + settingID + '-amplify'
        let amplifyButtons = ''
        let amplifyDefault = ''
        let storedAmplification = this.#storage.get('amplification')
        let amplifySelected = config.amplify.options.includes(storedAmplification) ? storedAmplification : config.amplify.selected
        let amplifyChecked = 'false'
        let homeMenu = 'plyr-settings-' + settingID + '-home'
        let homeSetting = container.querySelector('#' + homeMenu)

        // Create button for each amplify track.
        config.amplify.options.forEach(function (value, index) {
            let buttonTitle = value === 1 ? config.i18n.normal : value + '×'

            if (value === amplifySelected) {
                amplifyDefault = buttonTitle
                amplifyChecked = 'true'
                this.#level = value
            } else {
                amplifyChecked = 'false'
            }

            amplifyButtons += '<button data-plyr="amplify" type="button" role="menuitemradio" class="plyr__control" aria-checked="' + amplifyChecked + '" value="' + index + '"><span>' + buttonTitle + '</span></button>'
        }.bind(this))

        // Add amplify menu button
        const menuButton = document.createElement('button')
        menuButton.setAttribute('data-plyr', 'amplify-settings')
        menuButton.setAttribute('type', 'button')
        menuButton.setAttribute('class', 'plyr__control plyr__control--forward')
        menuButton.setAttribute('aria-haspopup', 'true')
        menuButton.innerHTML = '<span>' + config.i18n.amplify + '<span class="plyr__menu__value">' + amplifyDefault + '</span></span>'
        homeSetting.querySelector('div[role=menu]').prepend(menuButton)

        // Add amplify menu options
        homeSetting.insertAdjacentHTML('afterend', '<div id="' + amplifyMenu + '" hidden><button type="button" class="plyr__control plyr__control--back"><span aria-hidden="true">' + config.i18n.amplify + '</span><span class="plyr__sr-only">' + config.i18n.menuBack + '</span></button><div role="menu">' + amplifyButtons + '</div></div>')

        // Make amplify menu button clickable
        menuButton.addEventListener('click', function () {
            controls.showMenuPanel('#' + amplifyMenu, true)
        })

        // Make amplify menu back button clickable
        container.querySelector('#' + amplifyMenu + ' .plyr__control--back').addEventListener('click', function () {
            controls.showMenuPanel('#' + homeMenu, true)
        })

        // Make amplify menu options clickable
        container.querySelectorAll('button[data-plyr="amplify"]')
            .forEach(function (amplifyButton) {
                amplifyButton.addEventListener('click', function () {
                    let amplifyValue = config.amplify.options[amplifyButton.value]
                    // Apply settings
                    this.#level = amplifyValue
                    this.#applyLevel()

                    // Save amplify settings
                    config.amplify.selected = amplifyValue
                    this.#storage.set({
                        'amplification': amplifyValue
                    })

                    // Update amplify option selection
                    container.querySelectorAll('button[data-plyr="amplify"]').forEach(function (button) {
                        button.setAttribute('aria-checked', 'false')
                    })
                    amplifyButton.setAttribute('aria-checked', 'true')

                    // Update main menu amplify label
                    let amplifySettings = menuButton.querySelector('.plyr__menu__value')
                    amplifySettings.textContent = config.amplify.selected === 1 ? config.i18n.normal : amplifyButton.textContent.trim()

                    // Send back to main menu
                    controls.showMenuPanel('#' + homeMenu, true)
                }.bind(this))
            }.bind(this))
    }

    /**
     * Applies the selected amplification level to the media.
     */
    #applyLevel() {
        if (this.#audioGraph === null) {
            if (this.#level === 1) {
                return
            }

            const context = new (window.AudioContext || window.webkitAudioContext)()
            const gain = context.createGain()
            context.createMediaElementSource(this.#player.media).connect(gain)
            gain.connect(context.destination)
            this.#audioGraph = { context, gain }
        }

        this.#audioGraph.gain.gain.value = this.#level

        if (this.#audioGraph.context.state === 'suspended') {
            this.#audioGraph.context.resume()
        }
    }
}
