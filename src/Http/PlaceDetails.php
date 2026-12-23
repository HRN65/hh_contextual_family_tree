<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http;

use Fisharebest\Webtrees\Gedcom;
use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\Http\Exceptions\HttpNotFoundException;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Tree;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\ContextualFamilyTreeModule;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\GovPlaces;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\GovProvider;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\VestaGovProvider;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Settings\ChartSettings;
use LengthException;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** All permissions and facts are reread on popup opening; no client-supplied place/date is trusted. */
final readonly class PlaceDetails implements RequestHandlerInterface
{
    public function __construct(private ContextualFamilyTreeModule $module, private ?GovProvider $provider = null)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() !== 'GET') {
            return $this->response([], 405)->withHeader('Allow', 'GET');
        }
        try {
            $tree = $request->getAttribute('tree');
            $xref = $request->getAttribute('xref');
            if (!$tree instanceof Tree || !is_string($xref) || !preg_match('/^' . Gedcom::REGEX_XREF . '$/D', $xref)) {
                throw new HttpNotFoundException();
            }
            $visibility = new VisibilityPolicy($tree, $this->module);
            $visibility->assertScope();
            $person = Registry::individualFactory()->make($xref, $tree);
            if ($person === null || !$visibility->person($person)) {
                $visibility->deny();
            }
            $settings = new ChartSettings($this->module);
            $options = $settings->effective();
            if (!$options['place_gov_historical'] && !$options['place_gov_current']) {
                return $this->response(['places' => (object) []], 200);
            }
            $places = new GovPlaces($visibility, $this->provider
                ?? new VestaGovProvider($tree, $settings->hiddenConfederations()), $options);
            $records = [[$person, ['BIRT', 'CHR', 'BAPM', 'DEAT', 'BURI', 'CREM']]];
            $reader = new FamilyReader($visibility);
            foreach ($reader->spouseFamilies($person) as $family) {
                [$husband, $wife] = $reader->partners($family);
                if ($husband !== null && $wife !== null && $husband->xref() !== $wife->xref()) {
                    $records[] = [$family, ['MARR', 'DIV', 'ANUL', 'ENGA']];
                }
            }
            $result = [];
            foreach ($records as [$record, $tags]) {
                foreach ($visibility->facts($record, $tags) as $fact) {
                    if (count($result) >= 80) {
                        throw new LengthException();
                    }
                    $result[self::eventKey($record, $fact->id())] = $places->read($fact);
                }
            }
            return $this->response(['places' => (object) $result], 200);
        } catch (HttpNotFoundException) {
            return $this->response([], 404);
        } catch (LengthException) {
            return $this->response([], 413);
        }
    }

    public static function eventKey(GedcomRecord $record, string $id): string
    {
        return $record->xref() . ':' . $id;
    }

    /** @param array<string,mixed> $data */
    private function response(array $data, int $status): ResponseInterface
    {
        return new Response($status, ['Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'],
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }
}
