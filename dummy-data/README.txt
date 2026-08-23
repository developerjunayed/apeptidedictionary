Peptide Dictionary — Dummy Data
================================

Use ONCE after activating the theme on a fresh local or staging/live site
(logged in as Administrator). Sample research/educational content only.

════════════════════════════════════════════════════════════════
ONE URL — seed everything (recommended first run)
════════════════════════════════════════════════════════════════

  http://YOUR-DOMAIN/wp-content/themes/peptide-dictionary/dummy-data/seed-all.php

Or from wp-admin (preferred on live):

  Peptides → Settings → “Add dummy data”

  After a successful import, the button hides for the current theme version
  via option: __dummy_imported_current_version-{version}
  (e.g. __dummy_imported_current_version-1.0.0).
  Bumping the theme Version in style.css shows the button again.

What seed-all / Add dummy data runs (in order):
  1. Theme managed pages (Calculator, Blog, policies, auth, …)
  2. Protocols / blends / stacks + Calculator page body
  3. Writer exemplars (full section demos)
  4. Guides + Research blog posts
  5. Reading settings (static Home front page + Blog posts page)

Optional query flags (seed-all.php only):
  ?update=1   Force-update existing protocols / exemplars
  ?pages=1    Force-refresh managed theme page content

WP-CLI (from WordPress root):

  wp eval-file wp-content/themes/peptide-dictionary/dummy-data/seed-all.php

════════════════════════════════════════════════════════════════
Individual scripts (if you only need one piece)
════════════════════════════════════════════════════════════════

seed-runner.php
  Shared runner used by seed-all.php and the Settings button. Not run alone.

seed-protocols.php
  Sample protocols (singles, blends, stacks) + Calculator page body.

seed-exemplars.php
  [Exemplar] Semaglutide Protocol + [Exemplar] BPC-157 Peptide
  (every section type + visual guides). ?update=1 to refresh.

seed-guides.php
  3 Guides posts + 6 Research posts for homepage / blog.

update-calculator-page.php
  Calculator page content only (no protocol changes).

Safe to re-run: existing titles are skipped (unless ?update=1).
seed-protocols / seed-all always rewrite Calculator page content when run.

Remove sample content later
---------------------------
Admin → Protocols / Blends / Stacks / Peptides → delete samples.
Admin → Posts → delete Guides / Research samples (and Hello World).
Optional: delete the dummy-data/ folder on production after first seed.
