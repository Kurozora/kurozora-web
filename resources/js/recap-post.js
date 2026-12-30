window.showRecapPost = async (element) => {
    const { default: RecapPost } = await import('./helpers/recap-post')

    return new RecapPost(element).show()
}
