/* BurnSlip: Copy buttons on the setup page. */
document.querySelectorAll('[data-copy]').forEach(function (b) {
  b.addEventListener('click', async function () {
    let ok = true;
    try { await navigator.clipboard.writeText(b.dataset.copy); }
    catch (e) { // clipboard blocked: select the text so a manual copy works
      ok = false;
      getSelection().selectAllChildren(b.previousElementSibling);
    }
    b.textContent = ok ? 'Copied' : 'Selected';
    setTimeout(function () { b.textContent = 'Copy'; }, 1500);
  });
});
