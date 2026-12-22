<?php

declare(strict_types=1);

// see "SimpleDbTest::testTheErrorBoxIsEscapedAndOnlyForLocalRequests()"

require \dirname(__DIR__, 2) . '/vendor/autoload.php';

// INFO: no database is needed to show an error
$db = (new \ReflectionClass(\voku\db\DB::class))->newInstanceWithoutConstructor();

$debug = new \voku\db\Debug($db);
$debug->setEchoOnError(true);
$debug->setExitOnError(false);
$debug->displayError("SELECT '<script>alert(\"1\")</script> '");
