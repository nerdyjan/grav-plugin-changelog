<?php

namespace Grav\Plugin;
use \Grav\Common\Plugin;
use RocketTheme\Toolbox\Event\Event;

class ChangelogPlugin extends Plugin
{
    public static function getSubscribedEvents()
    {
        return [
            'onTwigExtensions' => ['onTwigExtensions', 0],
            // Grav 2 sandbox: allow-list the `changelog` function for page-content
            // Twig. The event does not exist on Grav 1.7, where this subscription
            // is simply a no-op.
            'onBuildTwigSandboxPolicy' => ['onBuildTwigSandboxPolicy', 0]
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

    /**
     * Allow-list the plugin's own Twig function for sandboxed page content (Grav 2).
     *
     * Custom plugin functions are not on the sandbox allow-list by default, so a
     * `{{ changelog() }}` call in page content would otherwise be refused with a
     * placeholder and a logs/security.log entry. Mirrors what the core form and
     * login plugins do.
     */
    public function onBuildTwigSandboxPolicy(Event $event): void
    {
        $functions = $event['functions'];
        $functions[] = 'changelog';
        $event['functions'] = $functions;
    }
}