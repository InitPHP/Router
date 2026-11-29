<?php

/**
 * RouteMatcher.php
 *
 * This file is part of Router.
 *
 * @author     Muhammet ŞAFAK <info@muhammetsafak.com>
 * @copyright  Copyright © 2022 Muhammet ŞAFAK
 * @license    ./LICENSE  MIT
 * @link       https://muhammetsafak.com
 */

declare(strict_types=1);

namespace InitPHP\Router\Matching;

use InitPHP\Router\Http\RequestContext;
use InitPHP\Router\Link\FileLinkHandler;
use InitPHP\Router\Route;
use InitPHP\Router\RouteCollection;

/**
 * Selects the route that matches a request: filters by client IP, compiles each
 * candidate path into a regular expression, and — among the matches — prefers
 * the most specific one (by path length and number of captured arguments).
 *
 * A matching LINK route additionally has its target verified to exist and stay
 * inside the link root before it is accepted.
 */
final class RouteMatcher
{
    public function __construct(
        private RouteCollection $routes,
        private PatternRegistry $patterns,
        private FileLinkHandler $links,
    ) {}

    public function match(string $method, string $url, ?string $clientIp): ?Route
    {
        $compiled = $this->patterns->compiled();
        // Matches by tier: routes registered for the exact request method come
        // before ANY routes, whatever their specificity; within a tier the most
        // specific route wins.
        $exact = [];
        $any = [];
        $link = null;
        $exactPaths = [];

        foreach ($this->routes->candidates($method) as $route) {
            $ip = $route->getOption('ip');
            if (!empty($ip)) {
                // Compare in canonical form: the client address is canonical, the
                // allow-list may hold "::ffff:192.0.2.10" or "2001:DB8::5".
                $allowed = \array_map(
                    static fn(mixed $address): mixed => \is_string($address) ? (RequestContext::normalizeIp($address) ?? $address) : $address,
                    \is_array($ip) ? $ip : [$ip],
                );
                if (!\in_array($clientIp, $allowed, true)) {
                    continue;
                }
            }

            $pattern = (string) \preg_replace($compiled['keys'], $compiled['values'], $route->getPath());
            if (\preg_match('#^' . $pattern . '$#', $url, $arguments) !== 1) {
                continue;
            }
            \array_shift($arguments);
            $matched = $route->withArguments($arguments);

            if ($matched->isLink()) {
                if ($link !== null || $this->links->resolve((string) $matched->getHandler(), $arguments) === null) {
                    // A link already won, or a missing file / one escaping the link root: let it 404.
                    continue;
                }
                $link = $matched;
                continue;
            }

            $score = \strlen($route->getPath()) + (\count($arguments) * 25);
            if (\in_array($method, $route->getMethods(), true)) {
                $exactPaths[$route->getPath()] = true;
                $exact[$score][] = $matched;
            } else {
                $any[$score][] = $matched;
            }
        }

        // A link wins unless a route registered for the exact request method
        // has the same path; then the exact-method tier answers instead.
        if ($link !== null && !isset($exactPaths[$link->getPath()])) {
            return $link;
        }

        foreach ([$exact, $any] as $tier) {
            if ($tier !== []) {
                \krsort($tier);

                return \current($tier)[0];
            }
        }

        return null;
    }
}
