<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http;

use Fisharebest\Webtrees\Http\Exceptions\HttpNotFoundException;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Gedcom;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Independently checked request boundary; chart/scene route registration follows in CFT-10/11. */
final readonly class PeopleMapRequest implements RequestHandlerInterface
{
    public function __construct(private TreeReader $reader)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $query = $request->getQueryParams();
        $xref = $query['xref'] ?? '';
        $family = $query['family'] ?? null;
        $generations = $query['generations'] ?? '2';
        $pattern = '/^' . Gedcom::REGEX_XREF . '$/D';
        if (!is_string($xref) || !preg_match($pattern, $xref)
            || ($family !== null && (!is_string($family) || !preg_match($pattern, $family)))
            || (!is_string($generations) && !is_int($generations))
            || !preg_match('/^[1-6]$/D', (string) $generations)) {
            return $this->response(['error' => I18N::translate('Invalid contextual family tree parameters.')], 400);
        }
        try {
            return $this->response($this->reader->read($xref, $family, (int) $generations)->jsonSerialize(), 200);
        } catch (HttpNotFoundException) {
            return $this->response(['error' => I18N::translate('The requested family tree data is not available.')], 404);
        }
    }

    /** @param array<string,mixed> $data */
    private function response(array $data, int $status): ResponseInterface
    {
        return new Response($status, ['Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'],
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }
}
