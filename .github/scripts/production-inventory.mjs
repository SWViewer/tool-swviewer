import { execFileSync, spawnSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const git = (...args) => execFileSync('git', args, { encoding: 'utf8' }).trimEnd();
const fields = readFileSync(0, 'utf8').split('\0');
const head = fields.shift();
if (!/^[0-9a-f]{40}$/.test(head) || fields.pop() !== '' || fields.pop() !== 'complete' || fields.length % 2) {
    throw new Error('Incomplete production inventory.');
}

const master = git('rev-parse', '--verify', 'refs/remotes/origin/master');
const main = git('rev-parse', '--verify', 'HEAD');
const known = new Set([
    'index2.php', 'php/oauth2.php', 'php/authentication.php', 'php/header.php',
    'php/network.php', 'php/oauth2-config.php'
]);
for (const ref of [master, main]) {
    for (const path of git('ls-tree', '-r', '-z', '--name-only', ref).split('\0')) {
        if (/^[a-zA-Z0-9_./-]+$/.test(path)) known.add(path);
    }
}

const translations = new Map();
for (const entry of git('ls-tree', '-r', '-z', master, '--', 'i18n').split('\0')) {
    const [metadata, path] = entry.split('\t');
    translations.set(path, metadata.split(' ')[2]);
}

let tracked = 0, untracked = 0, ignored = 0;
const rows = [];
for (let i = 0; i < fields.length; i += 2) {
    const status = fields[i].slice(0, 2);
    const path = fields[i].slice(3);
    const blob = fields[i + 1];
    if (!/^[ MADRCUT?!]{2}$/.test(status) || fields[i][2] !== ' ' || !path || !/^(-|[0-9a-f]{40})$/.test(blob)) {
        throw new Error('Invalid production inventory entry.');
    }
    if (!known.has(path)) {
        if (status === '??') untracked++;
        else if (status === '!!') ignored++;
        else tracked++;
        continue;
    }
    const note = translations.get(path) === blob ? 'Working file matches master' : 'Review';
    rows.push(`| \`${status}\` | \`${path}\` | ${note} |`);
}

console.log('## SWViewer production inventory\n');
console.log(`Production HEAD \`${head}\`  `);
console.log(`GitHub master \`${master}\`  `);
console.log(`GitHub main \`${main}\`\n`);
if (head !== master) {
    if (spawnSync('git', ['cat-file', '-e', head + '^{commit}']).status === 0) {
        const [ahead, behind] = git('rev-list', '--left-right', '--count', head + '...' + master).split(/\s+/);
        console.log(`Production HEAD is ${ahead} commits ahead of master and ${behind} behind.\n`);
    } else {
        console.log('Production HEAD is unavailable in the GitHub checkout. Review its history on Toolforge.\n');
    }
}
if (!fields.length) console.log('No local changes reported by Git.\n');
if (rows.length) {
    console.log('| Git status | Path | Working file |\n|---|---|---|');
    console.log(rows.join('\n') + '\n');
}
console.log(`Withheld paths include ${tracked} tracked, ${untracked} untracked, ${ignored} ignored.\n`);
console.log('Review withheld paths privately on Toolforge. This inventory does not approve a deployment.');
