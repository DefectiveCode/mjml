<?php

declare(strict_types=1);

use Twig\Environment;
use Illuminate\Support\Arr;
use Twig\Loader\FilesystemLoader;
use DefectiveCode\MJML\Twig\MJMLRuntime;
use DefectiveCode\MJML\Twig\MJMLExtension;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use DefectiveCode\MJML\Tests\Symfony\Fixtures\FakeMJML;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$directory = Arr::string(Arr::array($_SERVER, 'argv'), 1);

$twig = new Environment(new FilesystemLoader($directory.'/templates'), ['cache' => $directory.'/twig-cache', 'auto_reload' => false]);
$twig->addExtension(new MJMLExtension);
$twig->addRuntimeLoader(new FactoryRuntimeLoader([MJMLRuntime::class => fn (): MJMLRuntime => new MJMLRuntime(new FakeMJML)]));

echo $twig->render('email.mjml.twig');
