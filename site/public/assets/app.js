// Small conveniences only. The site also works without JavaScript.

// A form with data-confirm="..." asks "are you sure?" before it is sent.
document.addEventListener('submit', function (event) {
  var question = event.target.getAttribute('data-confirm');
  if (question && !window.confirm(question)) {
    event.preventDefault();               // the user pressed Cancel: do not send
  }
});

// The account menu (<details class="cp-menu">) closes when you click anywhere outside it.
document.addEventListener('click', function (event) {
  document.querySelectorAll('details.cp-menu[open]').forEach(function (menu) {
    if (!menu.contains(event.target)) {
      menu.removeAttribute('open');
    }
  });
});

// A button with data-copy="some-id" copies the text of the box with that id (the invitation link).
document.addEventListener('click', function (event) {
  var button = event.target.closest('[data-copy]');
  if (!button) return;
  var box = document.getElementById(button.getAttribute('data-copy'));
  box.select();                           // selected, so it can also be copied by hand
  if (navigator.clipboard) {
    navigator.clipboard.writeText(box.value);
    button.textContent = 'Copied';
  }
});

// A link with data-open="some-id" opens the closed <details> box with that id (the "New task" button
// opens the "Add a task" form). Without JavaScript the link still scrolls to the form.
document.addEventListener('click', function (event) {
  var link = event.target.closest('[data-open]');
  if (link) {
    document.getElementById(link.getAttribute('data-open')).setAttribute('open', '');
  }
});

// Arriving at /project?id=1#add-task (the "+ New" link under a person) opens that form too.
if (location.hash) {
  var target = document.getElementById(location.hash.slice(1));
  if (target && target.tagName === 'DETAILS') {
    target.setAttribute('open', '');
  }
}

// The Project page's sub-nav ([data-subnav]) marks the section you are looking at with a red dash:
// the last section whose top has scrolled up under the bars. At the very bottom, the last one.
var subnav = document.querySelector('[data-subnav]');
if (subnav) {
  var markSection = function () {
    var links = subnav.querySelectorAll('a[href^="#"]');
    var floating = getComputedStyle(subnav).position === 'fixed';          // the side rail takes no height
    document.documentElement.style.setProperty('--subnav-h', (floating ? 0 : subnav.offsetHeight) + 'px');
    var line = document.querySelector('[data-bar]').offsetHeight + (floating ? 0 : subnav.offsetHeight) + 24;
    var active = links[0];
    links.forEach(function (link) {
      var section = document.getElementById(link.hash.slice(1));
      if (section && section.getBoundingClientRect().top <= line) active = link;
    });
    if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) active = links[links.length - 1];
    links.forEach(function (link) { link.removeAttribute('aria-current'); });
    active.setAttribute('aria-current', 'location');
  };
  markSection();
  window.addEventListener('scroll', markSection, { passive: true });
  window.addEventListener('resize', markSection);
}

// The top bar sticks to the top of the window. Two things the CSS cannot know by itself:
//  --bar-h: how tall the bar is (taller on a phone, where the tabs move to a second line);
//  .is-scrolled: on Home the bar is see-through over the picture, and turns solid once you scroll.
var bar = document.querySelector('[data-bar]');
if (bar) {
  var updateBar = function () {
    document.documentElement.style.setProperty('--bar-h', bar.offsetHeight + 'px');
    bar.classList.toggle('is-scrolled', window.scrollY > 0);
  };
  updateBar();
  window.addEventListener('scroll', updateBar);
  window.addEventListener('resize', updateBar);
}
