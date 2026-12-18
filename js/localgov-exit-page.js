/**
 * @file
 * "Exit this page" (localgov_exit_page/exit_page).
 *
 * The button replaces the page with a neutral site using location.replace,
 * so the Back button does not bring the page back. Pressing Shift three
 * times within five seconds does the same (the GOV.UK "Exit this page"
 * shortcut). Three dots under the button fill up as Shift is pressed, and a
 * live region tells screen reader users how many presses remain. The page
 * is hidden at once, before the new site has loaded. Without JavaScript the
 * button is an ordinary link.
 */
((Drupal, once) => {
  const PRESSES = 3;
  const TIMEOUT = 5000;
  const LEAVING = 'localgov-exit-page--leaving';

  const leave = (url) => {
    document.documentElement.classList.add(LEAVING);
    document.title = '';
    window.location.replace(url);
  };

  // If the browser restores this page from its cache (Back or Forward), make
  // sure it is visible again.
  window.addEventListener('pageshow', () => {
    document.documentElement.classList.remove(LEAVING);
  });

  Drupal.behaviors.localgovExitPage = {
    attach(context) {
      once('localgov-exit-page', '[data-localgov-exit-page]', context).forEach((button) => {
        const status = document.querySelector('[data-localgov-exit-page-status]');
        const indicator = document.querySelector('[data-localgov-exit-page-indicator]');
        const dots = Array.from(document.querySelectorAll('[data-localgov-exit-page-dot]'));
        let presses = 0;
        let timer = null;
        let shiftAlone = false;

        const showProgress = () => {
          if (indicator) {
            indicator.hidden = presses === 0;
          }
          dots.forEach((dot, i) => {
            dot.classList.toggle('localgov-exit-page__dot--active', i < presses);
          });
          if (status) {
            status.textContent = presses === 0
              ? ''
              : Drupal.formatPlural(
                  PRESSES - presses,
                  'Press Shift once more to exit this page.',
                  'Press Shift @count more times to exit this page.',
                );
          }
        };

        const reset = () => {
          presses = 0;
          window.clearTimeout(timer);
          timer = null;
          showProgress();
        };

        button.addEventListener('click', (event) => {
          event.preventDefault();
          if (status) {
            status.textContent = Drupal.t('Exiting this page.');
          }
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
            if (status) {
              status.textContent = Drupal.t('Exiting this page.');
            }
            leave(button.href);
          } else {
            showProgress();
          }
        });

        window.addEventListener('pageshow', reset);
      });
    },
  };
})(Drupal, once);
