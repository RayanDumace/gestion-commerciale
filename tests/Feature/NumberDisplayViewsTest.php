<?php

use Illuminate\Support\Facades\Blade;
use Symfony\Component\Process\Process;

it('affiche les nombres sans remplissage et compile les écrans concernés', function () {
    $process = new Process(['node', '--input-type=module', '-e', <<<'JS'
import fs from 'node:fs';
import path from 'node:path';
import assert from 'node:assert/strict';
import ts from 'typescript';
import { parse, compileScript, compileTemplate } from '@vue/compiler-sfc';
const code = ts.transpileModule(fs.readFileSync('resources/js/lib/numberDisplay.ts', 'utf8'), { compilerOptions: { module: ts.ModuleKind.ESNext } }).outputText;
const { trimDecimalZeros, displayNumber } = await import(`data:text/javascript;base64,${Buffer.from(code).toString('base64')}`);
for (const [value, expected] of [['0.00','0'], ['45000.00','45000'], ['100.50','100.5'], ['19.25','19.25'], ['0.1250','0.125'], ['-100.00','-100'], [undefined,''], [null,'']]) {
    assert.equal(trimDecimalZeros(value), expected);
}
for (const [value, expected] of [['2.0000','2'], ['0.5000','0,5'], [19.25,'19,25'], ['0.1250','0,125'], ['45 000,00','45000'], [null,'0'], ['texte inchangé','texteinchangé']]) {
    assert.equal(displayNumber(value).replace(/\s/g,''), expected);
}
for (const value of [0, 45000, 1000.5, 19.25, -100.5, 0.001, 0.9999]) {
    for (const precision of [1,2,3,4]) assert.equal(Number(trimDecimalZeros(value.toFixed(precision))), Number(value.toFixed(precision)));
}
const files = dir => fs.readdirSync(dir, {withFileTypes: true}).flatMap(entry => entry.isDirectory() ? files(path.join(dir,entry.name)) : [path.join(dir,entry.name)]);
assert.equal(new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(20).replace(/\s/g, ''), '20€');
assert.equal(new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(20.5).replace(/\s/g, ''), '20,5€');
let checked = 0;
for (const filename of files('resources/js').filter(name => name.endsWith('.vue'))) {
    const source = fs.readFileSync(filename, 'utf8');
    if (!source.includes("@/lib/numberDisplay") && !source.includes('minimumFractionDigits')) continue;
    const { descriptor, errors } = parse(source, { filename });
    assert.deepEqual(errors, [], filename);
    assert.ok(descriptor.template?.content, filename);
    function checkBindings(node) {
        for (const prop of node.props || []) {
            if (prop.type === 7 && ['model', 'on'].includes(prop.name)) {
                assert.ok(!/displayNumber|trimDecimalZeros/.test(prop.exp?.content || ''), `${filename}: editable values must stay numeric`);
            }
            if (prop.type === 7 && prop.name === 'bind' && prop.arg?.content === 'value' && /displayNumber|trimDecimalZeros/.test(prop.exp?.content || '')) {
                assert.ok((node.props || []).some(p => p.type === 6 && ['disabled', 'readonly'].includes(p.name)), `${filename}: only readonly input values may be formatted`);
            }
        }
        for (const child of node.children || []) checkBindings(child);
    }
    checkBindings(descriptor.template.ast);
    const script = compileScript(descriptor, { id: filename });
    const template = compileTemplate({ source: descriptor.template.content, filename, id: filename, compilerOptions: { bindingMetadata: script.bindings, expressionPlugins: ['typescript'] } });
    assert.deepEqual(template.errors, [], filename);
    checked++;
}
assert.ok(checked >= 50);
JS], base_path());
    $process->setTimeout(120)->mustRun();
    expect($process->isSuccessful())->toBeTrue();
});

it('rend les valeurs des PDF avec des décimales facultatives', function () {
    $html = Blade::render(<<<'BLADE'
        <p>{{ \App\Support\NumberDisplay::format($amount, 2, ',', ' ') }} FCFA</p>
        <p>{{ \App\Support\NumberDisplay::format($quantity, 3, ',', ' ') }}</p>
        <p>{{ \App\Support\NumberDisplay::format($rate, 2, ',', ' ') }}%</p>
        BLADE, ['amount' => 45000, 'quantity' => 0.125, 'rate' => 19.25]);

    expect($html)->toContain('45 000 FCFA', '0,125', '19,25%')->not->toContain('45 000,00', '0,1250');
});

it('compile et vérifie la syntaxe de tous les PDF modifiés', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
    $checked = 0;
    foreach ($files as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }
        $source = file_get_contents($file->getPathname());
        if (! str_contains($source, 'NumberDisplay::format')) {
            continue;
        }
        $compiled = Blade::compileString($source);
        $process = new Process([PHP_BINARY, '-l']);
        $process->setInput($compiled)->mustRun();
        expect($process->isSuccessful())->toBeTrue($file->getPathname());
        $checked++;
    }
    expect($checked)->toBeGreaterThanOrEqual(20);
});
