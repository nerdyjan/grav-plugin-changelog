<?php
namespace Grav\Plugin;
require_once __DIR__ . '/../vendor/autoload.php';

use Grav\Common\Grav;
use Grav\Common\Twig\Extension\GravExtension;
use CzProject\GitPhp\Git;

class changelogTwigExtension extends GravExtension
{

    public function getName()
    {
        return 'changelogTwigExtension';
    }

    public function getFunctions(): array
    {
        return [
            new \Twig_SimpleFunction('changelog', [$this, 'getCachedChangelog'])
        ];
    }

    public function getCachedChangelog($repository, $branch = 'master')
    {
        $cache = Grav::instance()['cache'];
        $cache_id = md5($repository);

        if ($cache->fetch($cache_id)) {
            return $cache->fetch($cache_id);
        } else {
            $output = $this->getChangelog($repository, $branch);
            $cache->save($cache_id, $output);
            return $output;
        }
    }

    private function getChangelog($repository, $branch)
    {
        $basepath = sys_get_temp_dir().'/'.md5($repository);
        if (!file_exists($basepath)) {
            mkdir($basepath, 0777, true);
        }        
        $this->git = new Git;
        try {
            $this->git->cloneRepository($repository, $basepath);
            $repo = $this->git->open($basepath);
        } catch (\Exception $e) {
            $repo = $this->git->open($basepath);
            $repo->checkout($branch);
            $repo->pull();
        }
    
        $output = $repo->execute('log', "--pretty=format:%as#%s");

        $html = '<ul class="changelog">';
        foreach ($output as $value) {
            $value = explode('#', $value);
            $html .= '<li><span class="changelog_date">'. $value[0] . '</span> <span class="changelog_commitmsg">'. $value[1] . '</span></li>';
        }
        $html .= '</ul>';

        return $html;
    }
}