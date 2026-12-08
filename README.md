# OpenPlanner public website

This is the marketing site for `https://openplanner.asia/`. The public page
uses `index.html` and `styles.css`; no dependency installation or build step is
needed.

The planner application remains a separate, members-only product. Access is
invitation-based. The contact form is an inquiry only; it does not create an
account or start a subscription.

The form submits to `contact.php`, which requires PHP 8.1+ with `mail()`
configured. Set `OPENPLANNER_CONTACT_FROM` to a valid sender address authorized
by the hosting provider. Inquiries are emailed to `info@chestnut-it.com`, with
the visitor's address set as `Reply-To`.

The repository is public and the site source is available under the MIT
License; see [LICENSE](./LICENSE).
