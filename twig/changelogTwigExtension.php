<?php
namespace Grav\Plugin;
require_once __DIR__ . '/../vendor/autoload.php';

use Grav\Common\Filesystem\Folder;
use Grav\Common\Grav;
use Grav\Common\Twig\Extension\GravExtension;
use CzProject\GitPhp\Git;

class changelogTwigExtension extends GravExtension
{
    /** Seconds until a failed clone or update is tried again */
    const RETRY_AFTER = 300;

    public function getName()
    {
        return 'changelogTwigExtension';
    }

    public function getFunctions(): array
    {
        // Older Twig 1 releases only know `Twig_SimpleFunction`; later Twig 1
        // releases and Twig 3 (Grav 2) provide `Twig\TwigFunction`.
        $functionClass = class_exists('\\Twig\\TwigFunction') ? '\\Twig\\TwigFunction' : '\\Twig_SimpleFunction';

        return [
            // The output is escaped in renderLog(), so it is marked as safe HTML. Pages
            // need no `|raw`, a filter Grav 2 refuses in page content by default.
            new $functionClass('changelog', [$this, 'getCachedChangelog'], ['is_safe' => ['html']])
        ];
    }

    /**
     * @param string $repository URL of the repository
     * @param string|null $branch Branch to show, the repository's default branch if omitted
     * @return string HTML list, empty if the history cannot be read
     */
    public function getCachedChangelog($repository, $branch = null)
    {
        $repository = (string) $repository;
        $branch = (string) $branch;

        $cache = Grav::instance()['cache'];
        // Include the branch in the cache key: the same repository can be rendered
        // with different branches on different pages.
        $cache_id = md5('changelog|' . $repository . '|' . $branch);

        $output = $cache->fetch($cache_id);
        if ($output !== false) {
            return $output;
        }

        // A GIT failure must never break the page that shows the changelog.
        $upToDate = false;
        try {
            $output = $this->getChangelog($repository, $branch, $upToDate);
        } catch (\Exception $e) {
            $this->logFailure('history not available', $e);
            $output = '';
        }

        if ($upToDate) {
            $cache->save($cache_id, $output);
        } else {
            // Try again soon, but not on every single page view.
            $cache->save($cache_id, $output, self::RETRY_AFTER);
        }

        return $output;
    }

    private function getChangelog($repository, $branch, &$upToDate)
    {
        $git = new Git;
        $path = $this->getStoragePath() . '/' . md5($repository);

        if (is_dir($path . '/.git')) {
            $repo = $git->open($path);
            try {
                // Only the remote branches are updated and read, there is no local branch
                // to merge into. So a rewritten remote history (force-push) is no problem.
                $repo->execute('fetch', '-q', '--prune', 'origin');
                if ($branch === '') {
                    // Follow the remote if its default branch was changed.
                    $repo->execute('remote', 'set-head', 'origin', '--auto');
                }
                $upToDate = true;
            } catch (\Exception $e) {
                $this->logFailure('update failed, showing the last known history', $e);
            }
        } else {
            $this->cloneRepository($git, $repository, $path);
            $repo = $git->open($path);
            $upToDate = true;
        }

        try {
            $ref = 'refs/remotes/origin/' . ($branch === '' ? 'HEAD' : $branch);
            $output = $repo->execute('log', '--pretty=format:%as#%s', $ref, '--');
        } catch (\Exception $e) {
            $upToDate = false;
            throw $e;
        }

        return $this->renderLog($output);
    }

    /**
     * Clones next to the final path and moves the result there, so that an aborted
     * clone or a second request at the same time never leaves a broken repository.
     */
    private function cloneRepository(Git $git, $repository, $path)
    {
        $temporary = $path . '.' . uniqid('', true);
        // The GIT configuration inside contains the URL including its credentials.
        if (!mkdir($temporary, 0700)) {
            throw new \RuntimeException('Unable to create ' . $temporary);
        }

        try {
            $git->cloneRepository($repository, $temporary, ['-q', '--no-checkout']);
            if (!@rename($temporary, $path) && !is_dir($path . '/.git')) {
                throw new \RuntimeException('Unable to create ' . $path);
            }
        } finally {
            if (is_dir($temporary)) {
                Folder::delete($temporary);
            }
        }
    }

    private function getStoragePath()
    {
        $path = Grav::instance()['locator']->findResource('cache://changelog', true, true);
        if (!is_dir($path) && !@mkdir($path, 0700, true) && !is_dir($path)) {
            throw new \RuntimeException('Unable to create ' . $path);
        }

        return $path;
    }

    private function renderLog(array $lines)
    {
        $html = '<ul class="changelog">';
        foreach ($lines as $line) {
            // Limit of 2 keeps commit subjects containing '#' (e.g. "Fix #12") intact,
            // and the subjects are HTML-escaped to prevent XSS from malicious commit messages.
            $value = explode('#', $line, 2);
            $html .= '<li><span class="changelog_date">' . $this->escape($value[0]) . '</span> <span class="changelog_commitmsg">' . $this->escape($value[1] ?? '') . '</span></li>';
        }

        return $html . '</ul>';
    }

    private function escape($text)
    {
        // ENT_SUBSTITUTE: invalid UTF-8 would otherwise result in an empty string.
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function logFailure($text, \Exception $e)
    {
        // GIT may repeat the URL in its messages: keep credentials out of the log.
        $message = preg_replace('#://[^\s/]*@#', '://***@', $e->getMessage());
        Grav::instance()['log']->warning('Plugin changelog: ' . $text . ': ' . $message);
    }
}
