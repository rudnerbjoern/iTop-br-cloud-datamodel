const fs = require('node:fs');
const path = require('node:path');
const { convertFile, LoggerManager, Severity } = require('@asciidoctor/core');

const root = path.resolve(__dirname, '..');
const source = path.join(root, 'docs', 'architecture');
const entry = path.join(source, 'arc42-template.adoc');
const output = path.resolve(process.argv[2] ?? path.join(root, '.tmp', 'architecture-html'));

if (!fs.existsSync(entry)) {
    throw new Error(`Missing architecture document at ${entry}.`);
}

const editions = [
    ['cloud-inventory.html', { 'arc42help!': '' }],
    ['cloud-inventory-with-help.html', { arc42help: '' }],
];

async function renderEditions() {
    const files = [];
    for (const [name, attributes] of editions) {
        const html = await convertFile(entry, {
            safe: 'safe',
            base_dir: source,
            standalone: true,
            to_file: false,
            attributes: { 'data-uri': '', ...attributes },
        });
        if (LoggerManager.getLogger().getMaxSeverity() >= Severity.WARN) {
            throw new Error(`Cannot publish ${name}. See the Asciidoctor diagnostics above.`);
        }
        files.push([name, html]);
    }

    fs.mkdirSync(output, { recursive: true });
    for (const [name, html] of files) {
        const target = path.join(output, name);
        fs.writeFileSync(target, html);
        console.log(target);
    }
}

renderEditions().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
