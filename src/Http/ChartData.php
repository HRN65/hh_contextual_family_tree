<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http;

use Fisharebest\Webtrees\Gedcom;
use Fisharebest\Webtrees\Http\Exceptions\HttpNotFoundException;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Tree;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\ContextualFamilyTreeModule;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\ChartDetails;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Settings\ChartSettings;
use LengthException;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Public JSON boundary; no preprocessor, geometry or user-specific snapshot cache. */
final readonly class ChartData implements RequestHandlerInterface
{
    public const MAX_BYTES = 8388608;

    public function __construct(private ContextualFamilyTreeModule $module)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() !== 'GET') {
            return $this->response(['error' => I18N::translate('Method not allowed.')], 405)->withHeader('Allow', 'GET');
        }
        $began = hrtime(true);
        $query = $request->getQueryParams();
        $xref = $request->getAttribute('xref');
        $family = $query['family'] ?? null;
        $context = $query['context'] ?? 'chart';
        $settings = new ChartSettings($this->module);
        $generations = $query['generations'] ?? $settings->effective()['generations'];
        $pattern = '/^' . Gedcom::REGEX_XREF . '$/D';
        if (!in_array($context, ['chart', 'tab'], true)
            || ($context === 'tab' && !in_array($generations, [2, '2'], true))
            || !is_string($xref) || !preg_match($pattern, $xref) || isset($query['xref'])
            || ($family !== null && (!is_string($family) || !preg_match($pattern, $family)))
            || (!is_string($generations) && !is_int($generations))
            || !preg_match('/^[1-6]$/D', (string) $generations)) {
            return $this->response(['error' => I18N::translate('Invalid contextual family tree parameters.')], 400);
        }
        try {
            $tree = $request->getAttribute('tree');
            if (!$tree instanceof Tree) {
                throw new HttpNotFoundException();
            }
            $visibility = new VisibilityPolicy($tree, $this->module);
            $visibility->assertScope($context === 'tab');
            $map = (new TreeReader($visibility))->read($xref, $family, (int) $generations);
            $readDone = hrtime(true);
            $options = $settings->effective();
            if ($context === 'tab') {
                $options['show_title'] = false;
                $options['show_footer'] = false;
            }
            $details = (new ChartDetails($visibility, $options))->read($map, $context === 'tab');
            $detailsDone = hrtime(true);
            $data = ['schema' => 'cft-chart-data/1',
                'request' => ['xref' => $xref, 'family' => $map->selection->selected,
                    'generations' => (int) $generations],
                'renderer' => ['visible_generations' => (int) $generations + 1,
                    'options' => $options, 'palette' => $settings->colors()],
                'people_map' => $map->jsonSerialize()] + $details;
            $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            if (strlen($json) > self::MAX_BYTES) {
                throw new LengthException();
            }
            $finished = hrtime(true);
            // Fixed numeric timings only; no record identifiers, names, queries or traces.
            return $this->json($json, 200)->withHeader('Server-Timing', sprintf(
                'read;dur=%.1F, details;dur=%.1F, json;dur=%.1F, total;dur=%.1F',
                ($readDone - $began) / 1e6, ($detailsDone - $readDone) / 1e6,
                ($finished - $detailsDone) / 1e6, ($finished - $began) / 1e6));
        } catch (HttpNotFoundException) {
            return $this->response(['error' => I18N::translate('The requested family tree data is not available.')], 404);
        } catch (LengthException) {
            // Bounded reader/details failures do not return a misleading partial result.
            return $this->response(['error' => I18N::translate('The requested chart data exceeds the processing limit.')], 413);
        }
    }

    /** @param array<string,mixed> $data */
    private function response(array $data, int $status): ResponseInterface
    {
        return $this->json(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $status);
    }

    private function json(string $json, int $status): ResponseInterface
    {
        return new Response($status, ['Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'], $json);
    }
}
