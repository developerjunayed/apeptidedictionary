========================================================================
  PEPTIDE DICTIONARY — DUMMY DATA SEEDERS
========================================================================

These scripts insert sample content for local development and testing.
They are SAFE to run multiple times — existing posts are skipped.
DELETE all seeded posts before going live or use the WP admin to remove them.

------------------------------------------------------------------------
FILES
------------------------------------------------------------------------

  seed-protocols.php   — Inserts 34 sample protocols across peptide_protocol,
                         peptide_blend, and peptide_stack post types.
                         Each includes: full HTML post content, vial size,
                         protocol badges, dose/frequency/half-life (stored
                         in _protocol_sections JSON — shows on archive cards),
                         and peptide_category taxonomy assignment.

                         Categories seeded:
                           Tissue Repair, Growth Factors, Nootropic,
                           Metabolic, Anti-Aging, Bioregulators,
                           Anti-Inflammatory, Sexual Health

  seed-guides.php      — Inserts 3 blog posts in the "Guides" category.
                         These appear in the "Essential Reconstitution
                         Guides" homepage section.

------------------------------------------------------------------------
FIRST-TIME SETUP (run once after activating the theme)
------------------------------------------------------------------------

  fix-front-page.php  — Lists all pages and lets you click to set the
                        correct static front page (page_on_front). Run
                        this if the homepage shows blog posts instead
                        of the custom front page template. Must be
                        logged in as Administrator.

       http://peptidedictionary.local/wp-content/themes/peptide-dictionary/dummy-data/fix-front-page.php

------------------------------------------------------------------------
HOW TO RUN
------------------------------------------------------------------------

OPTION A: Browser (easiest for Local by Flywheel / LocalWP)
------------------------------------------------------------
  1. Make sure you are logged in to WordPress as an Administrator.
  2. Open your browser and visit:

       http://peptidedictionary.local/wp-content/themes/peptide-dictionary/dummy-data/setup-blog-page.php
       http://peptidedictionary.local/wp-content/themes/peptide-dictionary/dummy-data/seed-protocols.php
       http://peptidedictionary.local/wp-content/themes/peptide-dictionary/dummy-data/seed-guides.php

     (Replace "peptidedictionary.local" with your local site domain.)

  3. You will see a short success/skip report on screen.

OPTION B: WP-CLI (if you have it installed)
--------------------------------------------
  wp eval-file wp-content/themes/peptide-dictionary/dummy-data/seed-protocols.php
  wp eval-file wp-content/themes/peptide-dictionary/dummy-data/seed-guides.php

  (Run from your WordPress root directory.)

------------------------------------------------------------------------
HOMEPAGE SECTIONS THESE FEED
------------------------------------------------------------------------

  seed-protocols.php  →  "Peptide Protocol Directory" section
                          (shows latest 3 across all protocol types)

  seed-guides.php     →  "Essential Reconstitution Guides" section
                          (shows up to 3 posts from the "Guides" category)
                          NOTE: Guide posts do NOT appear in "Latest
                          Research Publications" — that section excludes
                          the Guides category automatically.

------------------------------------------------------------------------
REMOVING DUMMY DATA
------------------------------------------------------------------------

  WordPress Admin → Posts → filter by category "Guides" → delete all
  WordPress Admin → Protocols → select all → delete all
  WordPress Admin → Blends → select all → delete all

========================================================================
