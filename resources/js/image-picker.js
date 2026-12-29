import emojiCategories from './data/emoji'
import kaomoji from './data/kaomoji.json'
import CardCanvas from './helpers/card-canvas'
import CatalogImages from './helpers/image-picker/catalog-images'
import CropArea from './helpers/image-picker/crop-area'
import GeneratedImage from './helpers/image-picker/generated-image'
import PickedPhoto from './helpers/image-picker/picked-photo'
import Motion from './helpers/motion'

const kinds = {
    profile: { ratios: { narrowest: 1, widest: 1 }, maximumWidth: 400, fallbackType: 'image/png' },
    banner: { ratios: { narrowest: 4 / 3, widest: 3 }, maximumWidth: 1500, fallbackType: 'image/jpeg' },
}

const suggestedEmoji = [
    '😊', '🥰', '😎', '🤩', '🥳', '😈', '🤖', '👾', '🦊', '🐱', '🐶', '🐰', '🐼', '🦁', '🐸', '🦋',
    '🌟', '⭐️', '🌙', '☀️', '🌈', '🌸', '💎', '🔥', '💜', '🧡', '💚', '💙', '🩵', '🩷', '🤍', '🖤',
    '🎭', '🎨', '🎬', '🎮', '🎵', '🎲', '🏆', '⚔️', '🍥', '🍣', '🍜', '🍦', '🧁', '🍩', '🍪', '☕️',
    '⚡️', '💫', '🎯', '🪄', '🧙', '🦄', '🐉', '🎃',
]

// Image types the server converts that some browsers can't open
const serverOnlyTypes = ['image/heic', 'image/heif', 'image/jxl', 'image/tiff']

const monogramWeights =[400, 500, 600, 700, 800, 900]
const shuffled = (items) => items.map((item) => [Math.random(), item]).sort(([first], [second]) => first - second).map(([, item]) => item)

/**
 * Returns presets that repeat the colors in a random order.
 */
const colored = (texts) => {
    const colors = shuffled(GeneratedImage.colors)

    return texts.map((text, index) => ({ text, color: colors[index % colors.length] }))
}

/**
 * The image of a profile form with the menu that changes it and its decoration.
 */
const imageField = ({ kind, property, removal, decorationProperty, decorations }) => ({
    field: null,
    preview: null,
    savedImage: null,

    init() {
        this.field = this.$root
        this.savedImage = this.field.dataset.image || null
    },

    /**
     * Shows the saved image once the form has rendered it.
     */
    refresh() {
        this.$nextTick(() => {
            this.preview = null
            this.savedImage = this.field.dataset.image || null
        })
    },

    get isRemoved() {
        return this.$wire[removal]
    },

    get currentImage() {
        return this.preview ?? (this.isRemoved ? null : this.savedImage)
    },

    get shownImage() {
        return this.currentImage ?? this.field.dataset.placeholder
    },

    get decoration() {
        return decorations[this.$wire.state[decorationProperty]] ?? null
    },

    toggleMenu() {
        const menu = window.Alpine.$data(this.field.querySelector('[data-image-menu]'))

        if (menu.open) {
            menu.open = false
        } else {
            menu.openAt(this.$el)
        }
    },

    choose() {
        const { profileImage, name } = this.field.dataset

        this.$dispatch('open-image-picker', { kind, image: this.currentImage, profileImage, name })
    },

    chooseDecoration() {
        const fields = [...this.field.closest('form').querySelectorAll('[data-image-kind]')]
        const [banner, profile] = ['banner', 'profile'].map((name) => window.Alpine.$data(fields.find((field) => field.dataset.imageKind === name)))

        this.$dispatch('open-profile-decoration-picker', {
            kind,
            bannerImage: banner.currentImage,
            profileImage: profile.shownImage,
            profileDecoration: profile.decoration,
            decoration: this.decoration,
        })
    },

    decorate(slug) {
        this.$wire.set(`state.${decorationProperty}`, slug, false)
    },

    receive(pick) {
        if (pick.kind !== kind) {
            return
        }

        if (pick.isRemoved) {
            this.remove()
            return
        }

        if (pick.file) {
            this.preview = pick.url
            this.$wire.set(removal, false, false)
            this.$wire.upload(property, pick.file, () => {}, () => {
                this.preview = null
            })
        }
    },

    remove() {
        this.preview = null
        this.$wire.set(property, null, false)
        this.$wire.set(removal, this.savedImage !== null, false)
    },
})

const imagePicker = ({ imagesUrl, messages }) => {
    // The canvas and the crop area stay out of the reactive state.
    let photo = null
    let canvas = null
    let file = null
    let selection = null
    let previousSelection = null
    let cropArea = null
    let pointers = new Map()
    let resizing = null
    let latestPick = 0
    let latestLayer = 0

    return {
        kind: 'profile',
        source: 'photos',
        panel: null,
        currentImage: null,
        profileImage: null,
        preview: null,
        layers: [],
        initials: '',
        drawnSource: null,
        fileName: '',
        hasImage: false,
        hasPick: false,
        hasPhoto: false,
        isRemoved: false,
        isCropping: false,
        isDropping: false,
        isFinishing: false,
        error: '',
        zoom: 1,
        canDraw: true,
        monogram: { text: '', style: 'standard', weight: 700, color: '#ff9500' },
        emoji: { text: suggestedEmoji[0], color: '#ff9500' },
        kaomoji: { text: kaomoji.suggested[0], color: '#ff9500' },
        presets: { monogram: [], emoji: [], kaomoji: [] },
        allEmoji: emojiCategories,
        allKaomoji: kaomoji.all,
        catalogType: 'shows',
        catalogs: {},

        init() {
            new ResizeObserver(() => this.layOutCrop()).observe(this.parts.stage)
            this.$watch('catalogType', () => this.source === 'catalog' && this.catalog.open())
        },

        /**
         * Opens the picker for a profile or banner image.
         *
         * @param {{kind: string, image: ?string, profileImage: ?string, name: string}} detail
         */
        open({ kind, image, profileImage, name }) {
            photo = canvas = file = selection = cropArea = null
            latestPick++
            Object.assign(this, {
                kind,
                source: 'photos',
                panel: null,
                currentImage: image,
                profileImage,
                initials: GeneratedImage.initials(name),
                drawnSource: null,
                fileName: '',
                hasImage: image !== null,
                hasPick: false,
                hasPhoto: false,
                isRemoved: false,
                isCropping: false,
                isFinishing: false,
                error: '',
                canDraw: CardCanvas.canRead(),
                catalogType: 'shows',
            })

            this.monogram.text = this.initials
            this.showLayer(image ?? this.placeholder, false)
            this.presets = {
                monogram: shuffled(Object.keys(GeneratedImage.fonts).flatMap((style) => GeneratedImage.colors.map((color) => ({
                    style,
                    color,
                    weight: shuffled(monogramWeights)[0],
                })))).slice(0, 18),
                emoji: colored(suggestedEmoji),
                kaomoji: colored(kaomoji.suggested),
            }

            const catalog = (type, collection) => new CatalogImages(imagesUrl, type, collection)
            this.catalogs = kind === 'profile'
                ? { characters: catalog('characters', 'profile') }
                : Object.fromEntries(['shows', 'literatures', 'games', 'studios'].map((type) => [type, catalog(type, 'banner')]))

            this.$dispatch('open-modal', { id: 'image-picker' })
        },

        /**
         * The monogram shown when there is no image.
         *
         * @returns {?string}
         */
        get placeholder() {
            return this.canDraw ? GeneratedImage.placeholder(this.kind, this.initials).toDataURL() : null
        },

        /**
         * The elements the picker draws into, by name.
         *
         * @returns {Object<string, HTMLElement>}
         */
        get parts() {
            return Object.fromEntries([...this.$root.querySelectorAll('[data-part]')].map((element) => [element.dataset.part, element]))
        },

        /**
         * Returns the size of a tile in the grid.
         *
         * @param {boolean} isSheet
         * @param {number} ratio
         * @returns {string}
         */
        tileStyle(isSheet, ratio) {
            const columns = this.kind === 'profile' ? (isSheet ? 3 : 5) : (isSheet ? 2 : 3)

            return `width: calc((100% - ${(columns - 1) * 0.75}rem) / ${columns} - 0.1px); aspect-ratio: ${ratio};`
        },

        /**
         * Returns the font of a preset's text.
         *
         * @param {{text: string, style: ?string, weight: ?number}} preset
         * @returns {string}
         */
        tileTextStyle(preset) {
            if (this.source === 'monogram') {
                return `font-size: 2.5rem; line-height: 1; ${this.monogramStyle(preset)}`
            }

            return this.source === 'emoji' ? 'font-size: 3rem; line-height: 1;' : `font-size: ${Math.min(20, 170 / [...preset.text].length)}px;`
        },

        /**
         * The catalog images shown by the selected source.
         *
         * @returns {?CatalogImages}
         */
        get catalog() {
            return this.catalogs[this.kind === 'profile' ? 'characters' : this.catalogType] ?? null
        },

        get isCatalog() {
            return ['characters', 'catalog'].includes(this.source)
        },

        get isGenerated() {
            return ['monogram', 'emoji', 'kaomoji'].includes(this.source)
        },

        selectSource(source) {
            this.source = source
            this.panel = null
            this.error = ''

            if (this.isCatalog) {
                this.catalog.open()
            }
        },

        togglePanel(panel) {
            this.panel = this.panel === panel ? null : panel
        },

        editInitials() {
            if (this.drawnSource !== 'monogram' && this.monogram.text.trim() !== '') {
                this.draw()
            }

            this.togglePanel('initials')
        },

        /**
         * Opens what changes the text of the selected source.
         */
        editText() {
            if (this.source === 'monogram') {
                this.editInitials()
            } else {
                this.togglePanel(this.source)
            }
        },

        textColor(color) {
            return GeneratedImage.textColor(color)
        },

        /**
         * Returns the style of a text tile.
         *
         * @param {{style: string, weight: number, color: string}} preset
         * @returns {string}
         */
        monogramStyle({ style, weight }) {
            const { family, width } = GeneratedImage.fonts[style]

            return `font-family: ${family}; font-weight: ${weight}; transform: scaleX(${width});`
        },

        /**
         * Applies changes to the selected generated source and draws it.
         *
         * @param {Object} changes
         * @param {boolean} isAnimated
         */
        draw(changes = {}, isAnimated = true) {
            latestPick++
            Object.assign(this[this.source], changes)
            canvas = GeneratedImage[this.source](this.kind, this[this.source])
            photo = file = null
            this.hasPhoto = false
            this.showPreview(canvas.toDataURL(), isAnimated)
            this.drawnSource = this.source
        },

        setInitials(text) {
            const initials = [...text.toUpperCase()].slice(0, 3).join('')

            this.monogram.text = initials

            if (initials.trim() !== '') {
                this.draw({}, false)
            }
        },

        /**
         * Shows a picked image in the preview.
         *
         * @param {?string} url
         * @param {boolean} isAnimated
         */
        showPreview(url, isAnimated = true) {
            this.hasImage = true
            this.hasPick = true
            this.isRemoved = false
            this.drawnSource = null
            this.error = ''
            this.showLayer(url, isAnimated)
        },

        /**
         * Puts an image on top of the preview.
         *
         * @param {?string} url
         * @param {boolean} isAnimated
         */
        showLayer(url, isAnimated) {
            this.preview = url

            if (url === null) {
                this.layers = []
            } else if (isAnimated && !Motion.isReduced && this.layers.length > 0) {
                this.layers.push({ id: ++latestLayer, url, isNew: true })
            } else {
                this.layers = [{ id: this.layers.at(-1)?.id ?? ++latestLayer, url, isNew: false }]
            }
        },

        /**
         * Blurs the layers below into a new layer.
         *
         * @param {HTMLElement} element
         * @param {{id: number}} layer
         */
        async revealLayer(element, layer) {
            const { preview, previewBlur } = this.parts
            const options = { duration: 500, easing: 'ease-in-out' }
            const { backdropFilter } = getComputedStyle(previewBlur)
            const { scale } = getComputedStyle(preview)

            previewBlur.animate([{ backdropFilter: backdropFilter === 'none' ? 'blur(0px)' : backdropFilter }, { backdropFilter: 'blur(12px)', offset: 0.4 }, { backdropFilter: 'blur(12px)', offset: 0.6 }, { backdropFilter: 'blur(0px)' }], options)
            preview.animate([{ scale }, { scale: 0.94 }, { scale: 1 }], options)

            await element.animate([{ opacity: 0 }, { opacity: 0, offset: 0.34 }, { opacity: 1, offset: 0.66 }, { opacity: 1 }], options).finished
            this.layers = this.layers.slice(Math.max(0, this.layers.findIndex(({ id }) => id === layer.id)))
        },

        remove() {
            latestPick++
            photo = canvas = file = null
            this.showLayer(this.placeholder, true)
            this.panel = null
            this.drawnSource = null
            this.fileName = ''
            this.hasImage = false
            this.hasPhoto = false
            this.hasPick = this.currentImage !== null
            this.isRemoved = this.currentImage !== null
        },

        /**
         * Picks a file from the device.
         *
         * @param {?File} pickedFile
         */
        async pickFile(pickedFile) {
            if (!pickedFile) {
                return
            }

            const url = URL.createObjectURL(pickedFile)
            const keepsFile = !this.canDraw || await PickedPhoto.isAnimated(pickedFile)

            if (await this.pickPhoto(url, keepsFile ? pickedFile : null)) {
                this.fileName = pickedFile.name
            } else if (this.error && serverOnlyTypes.includes(pickedFile.type)) {
                photo = canvas = null
                file = pickedFile
                this.hasPhoto = false
                this.showPreview(null)
                this.fileName = pickedFile.name
            }
        },

        /**
         * Picks the image at an address.
         *
         * @param {string} url
         * @param {?File} originalFile
         * @returns {Promise<boolean>}
         */
        async pickPhoto(url, originalFile = null) {
            const pick = ++latestPick
            const image = await CardCanvas.loadImage(url)

            if (pick !== latestPick) {
                return false
            }

            if (image === null) {
                this.error = messages.unreadable
                return false
            }

            this.fileName = ''

            if (originalFile) {
                photo = canvas = null
                file = originalFile
                this.hasPhoto = false
                this.showPreview(url)

                return true
            }

            photo = image
            file = null
            selection = CropArea.centered({ width: photo.naturalWidth, height: photo.naturalHeight }, kinds[this.kind].ratios)
            this.hasPhoto = true
            this.drawSelection()

            return true
        },

        drawSelection() {
            canvas = PickedPhoto.crop(photo, selection, kinds[this.kind].maximumWidth)
            this.showPreview(canvas.toDataURL('image/jpeg'))
        },

        startCropping() {
            this.panel = null
            this.isCropping = true
            cropArea = new CropArea({ width: photo.naturalWidth, height: photo.naturalHeight }, kinds[this.kind].ratios)
            pointers = new Map()
            previousSelection = selection
            this.parts.cropImage.crossOrigin = photo.crossOrigin
            this.parts.cropImage.src = photo.src
            this.$nextTick(() => this.layOutCrop())
        },

        layOutCrop() {
            const { stage, zoomBar } = this.parts

            if (!this.isCropping || stage.clientWidth === 0) {
                return
            }

            const header = stage.closest('[data-dialog-panel]').querySelector('header')

            cropArea.layOut({
                left: 0,
                top: header.offsetHeight,
                right: stage.clientWidth,
                bottom: stage.clientHeight - zoomBar.offsetHeight,
            }, selection)
            this.placeCrop()
        },

        /**
         * Moves the image, the crop area and its guides to their places.
         */
        placeCrop() {
            const { frame, placement } = cropArea

            Object.assign(this.parts.cropImage.style, {
                width: `${photo.naturalWidth}px`,
                height: `${photo.naturalHeight}px`,
                transform: `translate(${placement.x}px, ${placement.y}px) scale(${placement.scale})`,
            })
            Object.assign(this.parts.cropFrame.style, {
                left: `${frame.x}px`,
                top: `${frame.y}px`,
                width: `${frame.width}px`,
                height: `${frame.height}px`,
            })
            selection = cropArea.selection
            this.zoom = cropArea.zoom

            if (this.kind === 'banner') {
                this.placeGuides(frame)
            }
        },

        /**
         * Shows which part of the banner is visible in the app.
         *
         * @param {{width: number, height: number}} frame
         */
        placeGuides(frame) {
            const page = { width: 402, statusBar: 62, margin: 28, profileImage: 72 }
            const ratio = page.width / (page.width / 3 + page.statusBar)
            const width = Math.min(frame.width, frame.height * ratio)
            const height = width / ratio
            const scale = width / page.width
            const profileWidth = page.profileImage * scale

            Object.assign(this.parts.visibleGuide.style, {
                left: `${(frame.width - width) / 2}px`,
                top: `${(frame.height - height) / 2}px`,
                width: `${width}px`,
                height: `${height}px`,
            })
            Object.assign(this.parts.profileGuide.style, {
                left: `${page.margin * scale}px`,
                top: `${height - profileWidth / 2}px`,
                width: `${profileWidth}px`,
                height: `${profileWidth}px`,
            })
            this.parts.revealedGuide.style.visibility = (frame.height - height) / 2 < 22 ? 'hidden' : 'visible'
        },

        onCropPress(event) {
            if (event.button !== 0) {
                return
            }

            const corner = event.target.closest('[data-corner]')?.dataset.corner

            this.parts.stage.setPointerCapture(event.pointerId)
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY })
            resizing = corner ? { corner, original: { ...cropArea.frame }, x: event.clientX, y: event.clientY } : null
        },

        onCropDrag(event) {
            const last = pointers.get(event.pointerId)

            if (!last) {
                return
            }

            const point = { x: event.clientX, y: event.clientY }

            if (resizing) {
                cropArea.resize(resizing.original, resizing.corner, point.x - resizing.x, point.y - resizing.y)
            } else if (pointers.size > 1) {
                const other = [...pointers].find(([id]) => id !== event.pointerId)[1]
                const distance = (first) => Math.max(1, Math.hypot(first.x - other.x, first.y - other.y))

                cropArea.move((point.x - last.x) / 2, (point.y - last.y) / 2)
                cropArea.zoomTo(cropArea.zoom * distance(point) / distance(last), this.stagePoint((point.x + other.x) / 2, (point.y + other.y) / 2))
            } else {
                cropArea.move(point.x - last.x, point.y - last.y)
            }

            pointers.set(event.pointerId, point)
            this.placeCrop()
        },

        onCropRelease(event) {
            pointers.delete(event.pointerId)
            resizing = null
        },

        onCropWheel(event) {
            cropArea.zoomTo(cropArea.zoom * Math.exp(-event.deltaY / (event.ctrlKey ? 100 : 400)), this.stagePoint(event.clientX, event.clientY))
            this.placeCrop()
        },

        onCropDoubleClick(event) {
            cropArea.zoomTo(cropArea.zoom > 1.01 ? 1 : 2.5, this.stagePoint(event.clientX, event.clientY))
            this.placeCrop()
        },

        onCropKey(event) {
            const [deltaX, deltaY] = { ArrowLeft: [10, 0], ArrowRight: [-10, 0], ArrowUp: [0, 10], ArrowDown: [0, -10] }[event.key] ?? [0, 0]

            if (deltaX || deltaY) {
                event.preventDefault()
                cropArea.move(deltaX, deltaY)
                this.placeCrop()
            }
        },

        zoomCrop(zoom) {
            cropArea.zoomTo(Number(zoom))
            this.placeCrop()
        },

        stagePoint(clientX, clientY) {
            const { left, top } = this.parts.stage.getBoundingClientRect()

            return { x: clientX - left, y: clientY - top }
        },

        cancel() {
            if (this.isCropping) {
                this.isCropping = false
                selection = previousSelection
                return
            }

            this.$dispatch('close-modal', { id: 'image-picker' })
        },

        /**
         * Hands the picked image to the form that asked for it.
         */
        async finish() {
            if (this.isCropping) {
                this.isCropping = false
                this.drawSelection()
                return
            }

            if (this.isFinishing) {
                return
            }

            this.isFinishing = true

            try {
                const pickedFile = file ?? (canvas ? await PickedPhoto.file(canvas, `${this.kind}.webp`, kinds[this.kind].fallbackType) : null)

                this.$dispatch('image-picked', { kind: this.kind, file: pickedFile, url: this.preview, isRemoved: this.isRemoved })
                this.$dispatch('close-modal', { id: 'image-picker' })
            } catch {
                this.error = messages.unreadable
            } finally {
                this.isFinishing = false
            }
        },
    }
}

const register = () => {
    window.Alpine.data('imagePicker', imagePicker)
    window.Alpine.data('imageField', imageField)
}

if (window.Alpine) {
    register()
} else {
    document.addEventListener('alpine:init', register)
}
