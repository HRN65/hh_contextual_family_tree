<?php
// Optional offline API contract check. Set CFT_CORE and pass a GOV4Webtrees source checkout.
chdir(dirname(__DIR__));
$source = rtrim($argv[1] ?? '', '/\\');
$contract = json_decode(file_get_contents('tests/providers/gov-api-contract.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($contract['files'] as $name => $hash) {
    if (!is_file($source . '/' . $name) || hash_file('sha256', $source . '/' . $name) !== $hash) {
        throw new RuntimeException('Unexpected GOV API source: ' . $name);
    }
}
require 'tests/tools/vendor/autoload.php';
require 'tests/core/bootstrap.php';
require 'tests/providers/gov-api-fixture.php';
foreach(['JulianDayInterval','GovHierarchyRequest','GovHierarchyRequestArgs','GovHierarchy','GovHierarchyUtils'] as $class) {
    require $source.'/Model/'.$class.'.php';
}
use Cissee\Webtrees\Module\Gov4Webtrees\FunctionsGov as F;
use Cissee\Webtrees\Module\Gov4Webtrees\GovObject as O;
use Cissee\Webtrees\Module\Gov4Webtrees\GovProperty as P;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\VestaGovBridge;
F::$objects=[
    'town'=>new O('town','Public Town',2,[new P('old',1,2400000),new P('new',2400000,3000000),
        new P('parallel',1,3000000),new P('church',1,3000000)]),
    'old'=>new O('old','Old Country',1), 'new'=>new O('new','New Country',1),
    'parallel'=>new O('parallel','Parallel Country',1), 'church'=>new O('church','Church',3),
];
$module=new Cissee\Webtrees\Module\Gov4Webtrees\Gov4WebtreesModule();
$module->setName('fake_gov');
$bridge=new VestaGovBridge($module,$GLOBALS['cft_tree']);
$bridge->setDeadline(microtime(true)+6);
$rows=$bridge->lookup('town',[2399999,2400000]);
$labels=array_column($rows,'label');
if($labels!==['Public Town, Old Country','Public Town, Parallel Country','Public Town, New Country','Public Town, Parallel Country']) {
    throw new RuntimeException(json_encode($rows));
}
if($bridge->initArgs()->withInternalLinks()!==0) throw new RuntimeException('Unsafe internal links');

// Non-settlement starting objects must still reach federal state and country.
F::$objects += [
    'cemetery'=>new O('cemetery','Cemetery',4,[new P('village',1,3000000)]),
    'village'=>new O('village','Village',2,[new P('municipality',1,3000000)]),
    'municipality'=>new O('municipality','Municipality',1,[new P('district',1,3000000)]),
    'district'=>new O('district','District',1,[new P('state',1,3000000)]),
    'state'=>new O('state','Federal State',1,[new P('country',1,3000000)]),
    'country'=>new O('country','Country',1),
];
$long = $bridge->lookup('cemetery', [2450000,2450000]);
if(array_column($long,'label') !== ['Cemetery, Village, Municipality, District, Federal State, Country']) {
    throw new RuntimeException('Full administrative hierarchy lost: '.json_encode($long));
}
$count = count(F::$calls);
$bridge->lookup('cemetery', [2450001,2450001]);
if(count(F::$calls)!==$count) throw new RuntimeException('Public object cache not reused across dates');

// Reduced public GOV path reported by the maintainer, checked through GOV's API.
foreach(json_decode(file_get_contents('tests/providers/wangen-current.json'),true,512,JSON_THROW_ON_ERROR)['objects'] as $object) {
    F::$objects[$object['id']]=new O($object['id'],$object['name'],$object['type'],
        array_map(static fn(string $id): P=>new P($id,1,3000000),$object['parents']));
}
$wangen=$bridge->lookup('WANGENJN48TR',[2461393,2461393]);
if(array_column($wangen,'label')!==['Wangen, Wangen, Göppingen, Stuttgart, Stuttgart, Baden-Württemberg, Deutschland']) {
    throw new RuntimeException('Regierungsbezirk must not truncate current hierarchy: '.json_encode($wangen));
}
echo "Actual pinned GovHierarchyUtils: date split, parallel parents, religious exclusion and internal-link suppression passed; no network.\n";
