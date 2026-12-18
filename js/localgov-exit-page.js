/**
 * @file
 * "Exit this page" (localgov_exit_page/exit_page).
 *
 * The button replaces the page with a neutral site using location.replace,
 * so the Back button does not bring the page back. Pressing Shift three
 * times within five seconds does the same (the GOV.UK "Exit this page"
 * shortcut). The page is hidden at once, before the new site has loaded.
 * Without JavaScript the button is an ordinary link.
 */
((Drupal, once) => {
  const PRESSES = 3;
  const TIMEOUT = 5000;

  const leave = (url) => {
    document.documentElement.classList.add('localgov-exit-page--leaving');
    document.title = '';
    window.location.replace(url);
  };

  Drupal.behaviors.localgovExitPage = {
    attach(context) {
      once('localgov-exit-page', '[data-localgov-exit-page]', context).forEach((button) => {
        const status = document.querySelector('[data-localgov-exit-page-status]');
        let presses = 0;
        let timer = null;
        let shiftAlone = false;

        const reset = () => {
          presses = 0;
          window.clearTimeout(timer);
          timer = null;
          if (status) {
            status.textContent = '';
          }
        };

        button.addEventListener('click', (event) => {
          event.preventDefault();
          leave(button.href);
        });

        // Only Shift on its own counts. Shift together with another key
        // (typing a capital letter) resets the count.
        document.addEventListener('keydown', (event) => {
          if (event.key === 'Shift') {
            shiftAlone = true;
          } else {
            shiftAlone = false;
            reset();
          }
        });

        document.addEventListener('keyup', (event) => {
          if (event.key !== 'Shift' || !shiftAlone) {
            return;
          }
          presses += 1;
          window.clearTimeout(timer);
          timer = window.setTimeout(reset, TIMEOUT);
          if (presses >= PRESSES) {
            reset();
            leave(button.href);
          } else if (status) {
            status.textContent = Drupal.formatPlural(
              PRESSES - presses,
              'Press Shift once more to exit this page.',
              'Press Shift @count more times to exit this page.',
            );
          }
        });
      });
    },
  };
})(Drupal, once);
