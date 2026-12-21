<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Offline demonstration built from synthetic fixtures and the plugin interface.
if (PHP_SAPI !== 'cli') {
    exit;
}
define('MOODLE_INTERNAL', true);
$root = __DIR__ . '/../moodle/local/progresslens';
require "$root/classes/domain/progress.php";
require "$root/classes/panel.php";
$src = ($argv[1] ?? '') . '/lib/mustache/src';
if (!is_file("$src/Engine.php")) {
    exit("Informe a pasta public do Moodle 5.2.\n");
}
spl_autoload_register(function($name) use ($src) {
    if (str_starts_with($name, 'Mustache\\')) {
        require $src . '/' . str_replace('\\', '/', substr($name, 9)) . '.php';
    }
});
require "$root/lang/pt_br/local_progresslens.php";
$t = fn($key) => $string[$key];
$demo = $canexport = true;
$courseheading = 'Introdução à ciência de dados';
$message = '';
$labels = ['Questionário inicial', 'Análise de dados', 'Projeto final', 'Autoavaliação'];
$names = ['Alice Borges', 'Bruno Reis', 'Camila Nunes', 'Daniel Moura', 'Elisa Cardoso', 'Felipe Dias',
    'Gabriela Luz', 'Heitor Maia', 'Isadora Leal', 'João Prado', 'Lara Pires', 'Miguel Sá'];
foreach ([2, 0, 4, 4, 3, 4, 1, 0, 4, 2, 4, 4] as $i => $n) {
    $criteria = array_map(fn($index) => $index < $n, array_keys($labels));
    if ($i === 4) {
        $criteria = [true, true, false, true];
    }
    if ($i === 9) {
        $criteria = [true, false, true, false];
    }
    $result = local_progresslens\domain\progress::assess($n === 4 && $i !== 3, $criteria);
    $result['marks'] = array_values($criteria);
    $result['labels'] = array_values($labels);
    $result['open'] = array_map(fn($key) => $labels[$key], $result['open']);
    $rows[] = ['name' => $names[$i]] + $result;
}
?>
<!doctype html>
<html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Progress Lens · Demonstração</title>
<style>
body{margin:0;font:15px/1.5 Geist,system-ui,sans-serif;color:oklch(.2 .01 140);background:oklch(.968 .003 120)}
main,header div{width:min(1180px,calc(100% - 32px));margin:auto}
header div,header h1{display:flex;align-items:center;gap:10px}
header div{justify-content:space-between;padding:20px 0 4px}
header h1{font-size:16px;font-weight:600;letter-spacing:-.02em;margin:0;white-space:nowrap}
header span{font:500 12px/1.4 "Geist Mono",ui-monospace,monospace;color:oklch(.5 .01 140);background:#fff;border:1px solid oklch(.2 .01 140/.09);border-radius:999px;padding:6px 12px;text-align:right}
header svg{color:oklch(.48 .14 138)}
main .plens{margin:12px auto 32px;padding:0;background:none}
main .plens+a{color:oklch(.48 .14 138)}
@media(max-width:550px){header span{font-size:11px;max-width:150px;border-radius:12px}main .plens{margin-top:8px}}
<?php readfile("$root/panel.css"); ?>
</style>
<header><div><h1><svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round">
<path d="M3 5q8-1 13 3 5-4 13-3v21q-8-1-13 2-5-3-13-2zM16 8v20M7 11l5 1m-5 4 5 1m8-2 2 2 4-6"/></svg>Progress Lens</h1>
<span>Demonstração offline · Dados fictícios</span></div></header>
<main><?php $model = local_progresslens\panel::data($rows, '', $t, $courseheading, true);
$model['demo'] = true;
echo (new Mustache\Engine())->render(file_get_contents("$root/templates/panel.mustache"), $model); ?></main>
<script>function define(deps, factory) {factory().init();}
<?php readfile("$root/amd/src/panel.js"); ?></script></html>
