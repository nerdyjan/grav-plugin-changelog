
# v1.0.1
## 25-12-2026

1. [](#bugfix)
    * **Security:** HTML-escape commit subjects and dates before output to prevent XSS via malicious commit messages (e.g. a `<script>` tag in a commit subject would execute for site administrators viewing the changelog page). Clear the Grav cache after updating, as rendered pages may be cached
    * Commit subjects containing `#` (e.g. "Fix #12") are no longer truncated
    * The `branch` argument is now honoured on the very first call as well (previously the first call silently used the repository's default branch)
    * Include the branch in the cache key, so rendering the same repository with different branches no longer collides in a single cache entry
    * A GIT failure (e.g. remote not reachable, unknown branch) no longer breaks the page: the last known history is shown and the reason is logged, without credentials
    * A rewritten remote history (force-push) no longer makes every update fail
    * Commit subjects with invalid UTF-8 are no longer shown empty
2. [](#improved)
    * `|raw` is no longer needed. **Remove it from page content on Grav 2**, where the sandbox refuses this filter and shows the Twig code (including credentials in the repository URL) instead
    * Without the `branch` argument, the default branch of the repository is shown instead of always `master`
    * Local copies of the repositories are stored in Grav's `cache` folder, readable only by the web server user, instead of the system's temporary folder. Copies made by version 1.0.0 remain there (folders with a 32-character hexadecimal name) and can be deleted; they contain the repository URL including its credentials
3. [](#new)
    * Declare Grav 2.0 compatibility (`compatibility: grav: ['1.7', '2.0']` in `blueprints.yaml`)
    * Register the `changelog` Twig function with Grav 2's content-Twig sandbox policy via `onBuildTwigSandboxPolicy`, so the function works in sandboxed page content out of the box
    * Use the modern `Twig\TwigFunction` class where available, falling back to `Twig_SimpleFunction`

# v1.0.0
## 16-01-2025

1. [](#new)
    * changelog plugin first release
