<?php

use Symfony\Component\Process\Process;

it('affiche le modal de connexion sans exposer le type de base de données et sans recréer le champ mot de passe', function () {
    $process = new Process(['node', '--input-type=module', '-e', <<<'JS'
import fs from 'node:fs';
import assert from 'node:assert/strict';
import { parse, compileScript, compileTemplate } from '@vue/compiler-sfc';

const filename = 'resources/js/pages/auth/Login.vue';
const source = fs.readFileSync(filename, 'utf8');
const { descriptor, errors } = parse(source, { filename });

assert.deepEqual(errors, [], filename);
assert.ok(descriptor.template?.content, filename);

function collectText(node, chunks = []) {
    if (node.type === 2 && node.content) chunks.push(node.content);
    for (const child of node.children || []) collectText(child, chunks);
    return chunks;
}

const visibleText = collectText(descriptor.template.ast).join(' ');

for (const term of ['SQLite', 'MySQL', 'base de données', 'SQLSTATE', 'charset', 'utf8mb4', '127.0.0.1', '3306']) {
    assert.ok(!visibleText.includes(term), `${filename}: le terme technique "${term}" ne doit pas être visible`);
}

assert.ok(visibleText.includes('Mode local'), `${filename}: le mode local doit être proposé`);
assert.ok(visibleText.includes('Mode en ligne'), `${filename}: le mode en ligne doit être proposé`);
assert.ok(!source.includes('passwordInputKey'), `${filename}: la clé dynamique du champ mot de passe doit être supprimée`);
assert.ok(source.includes(':type="showPassword ? \'text\' : \'password\'"'), `${filename}: le champ mot de passe doit rester stable`);

const script = compileScript(descriptor, { id: filename });
const template = compileTemplate({
    source: descriptor.template.content,
    filename,
    id: filename,
    compilerOptions: { bindingMetadata: script.bindings, expressionPlugins: ['typescript'] },
});

assert.deepEqual(template.errors, [], filename);
JS], base_path());

    $process->setTimeout(120)->mustRun();

    expect($process->isSuccessful())->toBeTrue();
});
