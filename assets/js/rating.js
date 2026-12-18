/*
 Page:           rating.js
 Created:        Aug 2006
 Last Mod:       Mar 11 2007
 Handles actions and requests for rating bars.
 ---------------------------------------------------------
 ryan masuga, masugadesign.com
 ryan@masugadesign.com
 Licensed under a Creative Commons Attribution 3.0 License.
 http://creativecommons.org/licenses/by/3.0/
 See readme.txt for full credit details.
 --------------------------------------------------------- */

document.addEventListener('submit', async function (event) {
    const form = event.target;
    if (!form.matches('.publisher_unit-rating form[data-rating-url]') || !event.submitter || !window.fetch) {
        return;
    }

    event.preventDefault();
    const data = new FormData(form);
    data.set('rating', event.submitter.value);
    const target = form.closest('.publisher_ratingblock').querySelector('[id^="unit_long"]');
    const buttons = form.querySelectorAll('button');
    buttons.forEach(button => { button.disabled = true; });
    try {
        const response = await fetch(form.dataset.ratingUrl, {method: 'POST', body: data});
        const result = await response.text();
        const prefix = target.id + '|';
        if (!response.ok || !result.startsWith(prefix)) {
            throw new Error('Unexpected rating response');
        }
        target.innerHTML = result.slice(prefix.length);
    } catch (error) {
        buttons.forEach(button => { button.disabled = false; });
        console.error(error);
    }
});
