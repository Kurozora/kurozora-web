export default class Motion {
    /**
     * Whether animations and motion effects should be kept to a minimum.
     *
     * @returns {boolean}
     */
    static get isReduced() {
        return document.documentElement.hasAttribute('data-reduce-motion')
    }

    /**
     * How scrolling to a position should behave.
     *
     * @returns {ScrollBehavior}
     */
    static get scrollBehavior() {
        return Motion.isReduced ? 'instant' : 'smooth'
    }
}
