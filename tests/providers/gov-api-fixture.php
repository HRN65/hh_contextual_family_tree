<?php
namespace Cissee\Webtrees\Module\Gov4Webtrees;

class Gov4WebtreesModule extends \Fisharebest\Webtrees\Module\AbstractModule
{
    public function resourcesFolder(): string {return __DIR__.'/';}
}
class GovProperty
{
    public function __construct(private string $prop, private int $from, private int $to) {}
    public function getProp(): string {return $this->prop;}
    public function getFrom(): int {return $this->from;}
    public function getTo(): int {return $this->to;}
    public function getSticky(): bool {return false;}
    public function getLanguage(): string {return 'eng';}
    public function getInterval() {return new Model\JulianDayInterval($this->from,$this->to);}
}
class ResolvedProperty
{
    public function __construct(private string $prop, private bool $sticky) {}
    public function getProp(): string {return $this->prop;}
    public function getSticky(): bool {return $this->sticky;}
}
class GovObject
{
    public function __construct(private string $id,private string $name,private int $type,private array $parents=[]) {}
    public function getId(): string {return $this->id;}
    public function getVersion(): int {return 1;}
    public function getTypes(): array {return [new GovProperty((string)$this->type,1,3000000)];}
    public function getLabels(): array {return [new GovProperty($this->name,1,3000000)];}
    public function getParents(): array {return $this->parents;}
}
class FunctionsGov
{
    public static array $objects=[];
    public static array $calls=[];
    public static function retrieveGovObject($module,$id,$version) {self::$calls[]=$id;return self::$objects[$id]??null;}
    public static function admTypes(): array {return array_fill_keys([1,7,18,31,36,130,137,215],'administrative');}
    public static function settlementTypes(): array {return array_fill_keys([2,39,40,55],'settlement');}
    public static function orgTypes(): array {return [3=>'religious',46=>'Regierungsbezirk',71=>'Staatenbund'];}
    public static function getGovObjectLanguageOverrides($file,$id): array {return [];}
    public static function toLang($language): string {return 'eng';}
    public static function getResolvedLabel($labels,$languages) {return $labels['eng'];}
    public static function resolveTypeDescription($module,$type,$languages): string {return 'Type';}
}
