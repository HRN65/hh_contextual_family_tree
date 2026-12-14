<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/autoload.php';
$core = getenv('CFT_CORE') ?: throw new RuntimeException('Set CFT_CORE to a disposable core checkout.');
$argv = [__FILE__, $core];
require dirname(__DIR__) . '/integration.php';
require_once dirname(__DIR__) . '/support/ReaderRequest.php';
$GLOBALS['cft_tree'] = $tree;
$GLOBALS['cft_module'] = $module;
$GLOBALS['cft_importer'] = $importer;
$users = Fisharebest\Webtrees\Registry::container()->get(Fisharebest\Webtrees\Services\UserService::class);
$GLOBALS['cft_member'] = $users->create('member', 'Synthetic member', 'member@example.invalid', 'test-only');
$tree->setUserPreference($GLOBALS['cft_member'], 'canedit', 'access');
$GLOBALS['cft_admin'] = $users->create('admin', 'Synthetic admin', 'admin@example.invalid', 'test-only');
$GLOBALS['cft_admin']->setPreference('canadmin', '1');
foreach (['editor' => 'edit', 'manager' => 'admin'] as $name => $role) {
    $GLOBALS['cft_' . $name] = $users->create($name, 'Synthetic ' . $name, $name . '@example.invalid', 'test-only');
    $tree->setUserPreference($GLOBALS['cft_' . $name], 'canedit', $role);
}
// Test extra cases use the same schema; none are real genealogical data.
foreach ([
    "0 @I_NAME@ INDI\n1 NAME Hidden /Name/\n2 RESN confidential\n1 SEX M\n1 BIRT\n2 DATE 1800\n1 FAMS @F_LINK@",
    "0 @I_SAFE@ INDI\n1 NAME Safe /Name/\n1 SEX F\n1 BIRT\n2 DATE 1800\n1 FAMS @F_LINK@",
    "0 @I_LINK@ INDI\n1 NAME Linked /Visible/\n1 BIRT\n2 DATE 1800\n1 FAMC @F_LINK@\n2 RESN confidential",
    "0 @F_LINK@ FAM\n1 HUSB @I_NAME@\n1 WIFE @I_SAFE@\n1 CHIL @I_LINK@",
    "0 @I_VITAL@ INDI\n1 NAME Hidden /Vital/\n1 BIRT\n2 DATE 1800\n1 DEAT Y\n2 RESN confidential"
        . "\n1 CHR\n2 DATE 1801\n1 PROB\n2 DATE 1990\n1 RESI\n2 DATE BEF 1980\n1 CENS\n2 DATE 1950\n2 RESN confidential",
    "0 @I_FAM_M@ INDI\n1 NAME Public /Husband/\n1 BIRT\n2 DATE 1800\n1 FAMS @F_FAM_PRIVATE@",
    "0 @I_FAM_F@ INDI\n1 NAME Public /Wife/\n1 BIRT\n2 DATE 1800\n1 FAMS @F_FAM_PRIVATE@",
    "0 @F_FAM_PRIVATE@ FAM\n1 HUSB @I_FAM_M@\n1 WIFE @I_FAM_F@\n1 RESN confidential",
    "0 @I_REL_M@ INDI\n1 NAME Public /Parent/\n1 BIRT\n2 DATE 1800\n1 FAMS @F_REL@",
    "0 @I_REL_F@ INDI\n1 NAME Public /Parent/\n1 BIRT\n2 DATE 1800\n1 FAMS @F_REL@",
    "0 @I_REL_CHILD@ INDI\n1 NAME Public /Child/\n1 BIRT\n2 DATE 1830\n1 FAMC @F_REL@",
    "0 @F_REL@ FAM\n1 HUSB @I_REL_M@\n2 RESN confidential\n1 WIFE @I_REL_F@\n1 CHIL @I_REL_CHILD@\n2 RESN confidential",
    "0 @I_CYCLE@ INDI\n1 NAME Synthetic /Cycle/\n1 BIRT\n2 DATE 1800\n1 FAMC @F_CYCLE@\n1 FAMS @F_CYCLE@",
    "0 @I_CYCLE_M@ INDI\n1 NAME Synthetic /CyclePartner/\n1 BIRT\n2 DATE 1800\n1 FAMS @F_CYCLE@",
    "0 @F_CYCLE@ FAM\n1 HUSB @I_CYCLE@\n1 WIFE @I_CYCLE_M@\n1 CHIL @I_CYCLE@",
] as $record) {
    $importer->importRecord($record, $tree, false);
}
