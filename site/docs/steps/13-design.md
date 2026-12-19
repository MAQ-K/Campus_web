# Step 13: Design pass

Goal: bring the look closer to the original Campus. HTML and CSS only, no new features.

- Hero picture (`public/assets/img/hero.jpg`, copied from Campus) behind Home, Course and Project headers and the sign-in pages.
- "Add ..." forms are `<details>` boxes: closed until clicked, open again after a mistake. No JavaScript.
- On a phone, the Members and team tables become stacked cards (`data-label` names each value).
- `theme.css` is linked with `?v=<file time>`, so browsers load a changed stylesheet.
