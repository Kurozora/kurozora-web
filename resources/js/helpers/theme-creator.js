const STATUS_BAR_LIGHT_CONTENT = 1

/**
 * Builds the same CSS `themes/css.blade.php` generates, from colors edited client-side.
 *
 * @param {object} colors
 * @param {number} statusBarStyle
 * @returns {string}
 */
export function buildThemeCSS(colors, statusBarStyle) {
    const navTint = Number(statusBarStyle) === STATUS_BAR_LIGHT_CONTENT ? '#00000033' : '#ffffff66'

    return `:root {
    --tint-color: ${colors.global_tint_color};
}

.app-theme {
    --bg-primary-color: ${colors.global_background_color};
    --bg-secondary-color: ${colors.table_view_cell_background_color};
    --bg-tertiary-color: ${colors.table_view_cell_selected_background_color};
    --border-color: ${colors.global_border_color};
    --bg-blur-color: ${colors.global_blur_background_color};
    --bg-tint-color: ${colors.global_tinted_background_color};
    --btn-tinted-text-color: ${colors.global_tinted_button_text_color};
    --primary-text-color: ${colors.global_text_color};
    --secondary-text-color: ${colors.global_sub_text_color};
    --primary-separator-color: ${colors.global_separator_color};
    --secondary-separator-color: ${colors.global_separator_color_light};
    --nav-tint: ${navTint};
}`
}
