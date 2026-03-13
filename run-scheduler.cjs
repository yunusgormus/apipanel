const { spawn } = require('child_process');

const php = 'C:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe';
const args = process.argv.slice(2);

const proc = spawn(php, args, {
    windowsHide: true,
    stdio: 'inherit',
    shell: false,
});

proc.on('exit', (code) => process.exit(code));