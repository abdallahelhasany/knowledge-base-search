// Bring the cited passage into view once the page (and fonts) have laid out.
window.addEventListener('load', () => {
    const cited = document.querySelector('[data-cited="true"]');
    if (cited) {
        cited.scrollIntoView({ block: 'center' });
    }
});
