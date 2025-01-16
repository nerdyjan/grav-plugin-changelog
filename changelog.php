<?php

namespace Grav\Plugin;
use \Grav\Common\Plugin;

class ChangelogPlugin extends Plugin
{
    public static function getSubscribedEvents()
    {
        return [
            'onTwigExtensions' => ['onTwigExtensions', 0]
        ];
    }

    public function onTwigExtensions()
    {
        if ($this->isAdmin()) {
            $this->active = false;
            return;
        }
        $this->grav['assets']
                ->addCss('plugin://changelog/css/changelog.css');
        require_once(__DIR__ . '/twig/changelogTwigExtension.php');
        $this->grav['twig']->twig->addExtension(new changelogTwigExtension());
    }
}