module.exports = {
    apps: [
        {
    name: 'laravel-serve',
    script: 'C:/laragon/www/apipanel/run-scheduler.cjs',
    args: 'C:/laragon/www/apipanel/artisan serve --host=0.0.0.0 --port=8000',
    interpreter: 'node',
    cwd: 'C:/laragon/www/apipanel',
    autorestart: true,
    watch: false,
    windowsHide: true,  // ← bunu ekle
},
        {
            name: 'laravel-scheduler',
            script: 'C:/laragon/www/apipanel/run-scheduler.cjs',
            args: 'C:/laragon/www/apipanel/artisan schedule:work',
            interpreter: 'node',
            cwd: 'C:/laragon/www/apipanel',
            autorestart: true,
            watch: false,
        },
        {
            name: 'laravel-queue',
            script: 'C:/laragon/www/apipanel/run-scheduler.cjs',
            args: 'C:/laragon/www/apipanel/artisan queue:work --sleep=3 --tries=3',
            interpreter: 'node',
            cwd: 'C:/laragon/www/apipanel',
            autorestart: true,
            watch: false,
        },
        {
            name: 'whatsapp-service',
            script: 'C:/laragon/www/whatsapp-service/src/server.js',
            instances: 1,
            autorestart: true,
            watch: false,
            max_memory_restart: '500M',
            windowsHide: true,
            env: {
                NODE_ENV: 'development',
                PORT: 3000,
                LARAVEL_URL: 'http://localhost/apipanel/public',
                INTERNAL_TOKEN: 'supersecrettoken123',
                WEBHOOK_SECRET: 'webhooksecret123',
            },
        }
    ],
};