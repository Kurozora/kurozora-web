export default class AudioAnalysis {
    /**
     * The length of an envelope frame in milliseconds.
     *
     * @type {number}
     */
    static frameMs = 10

    /**
     * The length between spectrogram columns in milliseconds.
     *
     * @type {number}
     */
    static spectrogramFrameMs = 20

    /**
     * The number of spectrogram rows.
     *
     * @type {number}
     */
    static spectrogramBands = 96

    /**
     * The size of a spectrogram window in samples.
     *
     * @type {number}
     */
    static #fftSize = 1024

    /**
     * The exact length of an envelope frame in milliseconds.
     *
     * @type {number}
     */
    #frameDuration = AudioAnalysis.frameMs

    /**
     * The loudest sample of each frame.
     *
     * @type {Float32Array}
     */
    #envelope

    /**
     * The times where loudness rises in milliseconds.
     *
     * @type {number[]}
     */
    #onsets = []

    /**
     * The samples mixed down to one channel.
     *
     * @type {Float32Array|null}
     */
    #samples

    /**
     * The sample rate of the audio.
     *
     * @type {number}
     */
    #sampleRate

    /**
     * The length of the audio in milliseconds.
     *
     * @type {number}
     */
    #durationMs

    /**
     * The spectrogram image once drawn.
     *
     * @type {HTMLCanvasElement|null}
     */
    #spectrogram = null

    /**
     * The spectrogram being drawn.
     *
     * @type {Promise|null}
     */
    #spectrogramTask = null

    /**
     * Reads the audio of a file on the device.
     *
     * @param {File} file - the audio file
     *
     * @returns {Promise<AudioAnalysis>}
     */
    static async fromFile(file) {
        const AudioContextType = window.AudioContext || window.webkitAudioContext
        const context = new AudioContextType()

        try {
            const buffer = await context.decodeAudioData(await file.arrayBuffer())
            return new AudioAnalysis(buffer)
        } finally {
            context.close?.()
        }
    }

    /**
     * Creates the analysis of decoded audio.
     *
     * @param {AudioBuffer} buffer - the decoded audio
     */
    constructor(buffer) {
        const samples = new Float32Array(buffer.length)

        for (let channel = 0; channel < buffer.numberOfChannels; channel++) {
            const channelSamples = buffer.getChannelData(channel)

            for (let index = 0; index < samples.length; index++) {
                samples[index] += channelSamples[index] / buffer.numberOfChannels
            }
        }

        this.#samples = samples
        this.#sampleRate = buffer.sampleRate
        this.#durationMs = Math.round(buffer.duration * 1000)
        this.#analyze()
    }

    /**
     * The length of the audio in milliseconds.
     *
     * @returns {number}
     */
    get durationMs() {
        return this.#durationMs
    }

    /**
     * The spectrogram image once drawn.
     *
     * @returns {HTMLCanvasElement|null}
     */
    get spectrogram() {
        return this.#spectrogram
    }

    /**
     * Returns the loudest sample between two times.
     *
     * @param {number} startMs - the start
     * @param {number} endMs - the end
     *
     * @returns {number}
     */
    peak(startMs, endMs) {
        const first = Math.max(0, Math.floor(startMs / this.#frameDuration))
        const last = Math.min(this.#envelope.length - 1, Math.max(first, Math.ceil(endMs / this.#frameDuration) - 1))
        let peak = 0

        for (let index = first; index <= last; index++) {
            peak = Math.max(peak, this.#envelope[index])
        }

        return peak
    }

    /**
     * Returns the onsets between two times.
     *
     * @param {number} startMs - the start
     * @param {number} endMs - the end
     *
     * @returns {number[]}
     */
    onsetsBetween(startMs, endMs) {
        return this.#onsets.filter((onsetMs) => onsetMs >= startMs && onsetMs <= endMs)
    }

    /**
     * Returns the onset closest to a time within a window.
     *
     * @param {number} timeMs - the time
     * @param {number} windowMs - how far to look
     *
     * @returns {number|null}
     */
    nearestOnset(timeMs, windowMs) {
        let nearest = null

        for (const onsetMs of this.#onsets) {
            if (Math.abs(onsetMs - timeMs) <= windowMs && (nearest === null || Math.abs(onsetMs - timeMs) < Math.abs(nearest - timeMs))) {
                nearest = onsetMs
            }
        }

        return nearest
    }

    /**
     * Draws the spectrogram in the background.
     *
     * @returns {Promise<HTMLCanvasElement|null>}
     */
    drawSpectrogram() {
        this.#spectrogramTask ??= this.#buildSpectrogram()

        return this.#spectrogramTask
    }

    /**
     * Finds the envelope and the onsets.
     */
    #analyze() {
        const frameSize = Math.max(1, Math.round(this.#sampleRate * AudioAnalysis.frameMs / 1000))
        const frameCount = Math.ceil(this.#samples.length / frameSize)
        this.#frameDuration = frameSize / this.#sampleRate * 1000
        const envelope = new Float32Array(frameCount)
        const energy = new Float32Array(frameCount)

        for (let frame = 0; frame < frameCount; frame++) {
            let peak = 0
            let sum = 0
            const end = Math.min(this.#samples.length, (frame + 1) * frameSize)

            for (let index = frame * frameSize; index < end; index++) {
                const sample = this.#samples[index]
                peak = Math.max(peak, Math.abs(sample))
                sum += sample * sample
            }

            envelope[frame] = peak
            energy[frame] = Math.log10(1e-6 + Math.sqrt(sum / Math.max(1, end - frame * frameSize)))
        }

        const rise = new Float32Array(frameCount)

        for (let frame = 2; frame < frameCount; frame++) {
            rise[frame] = Math.max(0, energy[frame] - energy[frame - 2])
        }

        const onsets = []
        const radius = 15

        for (let frame = 2; frame < frameCount; frame++) {
            const start = Math.max(0, frame - radius)
            const end = Math.min(frameCount, frame + radius + 1)
            let mean = 0

            for (let index = start; index < end; index++) {
                mean += rise[index]
            }

            mean /= end - start
            const isPeak = rise[frame] > 0.08 && rise[frame] > mean * 2 && rise[frame] >= rise[frame - 1] && rise[frame] >= (rise[frame + 1] ?? 0)
            const timeMs = Math.round((frame - 1) * this.#frameDuration)

            if (isPeak && (onsets.length === 0 || timeMs - onsets[onsets.length - 1] >= 60)) {
                onsets.push(timeMs)
            }
        }

        this.#envelope = envelope
        this.#onsets = onsets
    }

    /**
     * Draws the spectrogram a few columns at a time.
     *
     * @returns {Promise<HTMLCanvasElement|null>}
     */
    async #buildSpectrogram() {
        if (!this.#samples) {
            return null
        }

        const size = AudioAnalysis.#fftSize
        const hop = this.#sampleRate * AudioAnalysis.spectrogramFrameMs / 1000
        const columns = Math.max(1, Math.floor((this.#samples.length - size) / hop))
        const bands = AudioAnalysis.spectrogramBands
        const hann = Float32Array.from({ length: size }, (_, index) => 0.5 - 0.5 * Math.cos(2 * Math.PI * index / (size - 1)))
        const bandEdges = Array.from({ length: bands + 1 }, (_, band) => Math.min(size / 2, Math.max(1, Math.round(80 * Math.pow(8000 / 80, band / bands) * size / this.#sampleRate))))
        const canvas = document.createElement('canvas')
        canvas.width = columns
        canvas.height = bands
        const context = canvas.getContext('2d')
        const image = context.createImageData(columns, bands)
        const real = new Float32Array(size)
        const imaginary = new Float32Array(size)

        for (let column = 0; column < columns; column++) {
            const offset = Math.round(column * hop)

            for (let index = 0; index < size; index++) {
                real[index] = this.#samples[offset + index] * hann[index]
                imaginary[index] = 0
            }

            AudioAnalysis.#fft(real, imaginary)

            for (let band = 0; band < bands; band++) {
                let sum = 0
                const from = bandEdges[band]
                const to = Math.max(from + 1, bandEdges[band + 1])

                for (let bin = from; bin < to; bin++) {
                    sum += Math.hypot(real[bin], imaginary[bin])
                }

                const level = Math.max(0, Math.min(1, (20 * Math.log10(1e-9 + sum / (to - from)) + 30) / 60))
                const pixel = ((bands - 1 - band) * columns + column) * 4
                image.data[pixel] = 255
                image.data[pixel + 1] = 255
                image.data[pixel + 2] = 255
                image.data[pixel + 3] = Math.round(level * 255)
            }

            if (column % 256 === 255) {
                await new Promise((resolve) => setTimeout(resolve))
            }
        }

        context.putImageData(image, 0, 0)
        this.#spectrogram = canvas
        this.#samples = null

        return canvas
    }

    /**
     * Transforms a window of samples into frequencies in place.
     *
     * @param {Float32Array} real - the real parts
     * @param {Float32Array} imaginary - the imaginary parts
     */
    static #fft(real, imaginary) {
        const size = real.length

        for (let index = 1, reversed = 0; index < size; index++) {
            let bit = size >> 1

            for (; reversed & bit; bit >>= 1) {
                reversed ^= bit
            }

            reversed ^= bit

            if (index < reversed) {
                const realValue = real[index]
                const imaginaryValue = imaginary[index]
                real[index] = real[reversed]
                real[reversed] = realValue
                imaginary[index] = imaginary[reversed]
                imaginary[reversed] = imaginaryValue
            }
        }

        for (let length = 2; length <= size; length <<= 1) {
            const angle = -2 * Math.PI / length
            const stepReal = Math.cos(angle)
            const stepImaginary = Math.sin(angle)

            for (let start = 0; start < size; start += length) {
                let twiddleReal = 1
                let twiddleImaginary = 0

                for (let index = 0; index < length / 2; index++) {
                    const even = start + index
                    const odd = even + length / 2
                    const oddReal = real[odd] * twiddleReal - imaginary[odd] * twiddleImaginary
                    const oddImaginary = real[odd] * twiddleImaginary + imaginary[odd] * twiddleReal
                    real[odd] = real[even] - oddReal
                    imaginary[odd] = imaginary[even] - oddImaginary
                    real[even] += oddReal
                    imaginary[even] += oddImaginary
                    const nextReal = twiddleReal * stepReal - twiddleImaginary * stepImaginary
                    twiddleImaginary = twiddleReal * stepImaginary + twiddleImaginary * stepReal
                    twiddleReal = nextReal
                }
            }
        }
    }
}
