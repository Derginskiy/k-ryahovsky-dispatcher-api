// Необязательный запуск на Node.js. Использует только локальные файлы пакета и адрес стенда.
const fs = require('node:fs');
const http = require('node:http');
const https = require('node:https');
const os = require('node:os');
const newman = require('newman');
process.chdir(__dirname);
const read = file => JSON.parse(fs.readFileSync(file, 'utf8'));
const host = 'k-ryahovsky.xn--80ahdri7a.site';
const local = 'UK.postman_environment.json';
const env = fs.existsSync(local) ? read(local) : undefined;
const names = ['admin','dispatcher','resident','executor'].flatMap(role=>[role+'Phone',role+'Password']);
const ready = names.every(k=>env?.values?.some(v=>v.key===k && v.enabled!==false && v.value));
const addr = process.argv[2];
if (addr) {
    if (!Object.values(os.networkInterfaces()).flat().some(n => n.family === 'IPv4' && n.address === addr && !n.internal)) {
        throw Error('Укажите собственный IPv4-адрес действующего сетевого адаптера.');
    }
    for (const protocol of [http, https]) {
        const original = protocol.Agent.prototype.createConnection;
        protocol.Agent.prototype.createConnection = function(options, callback) {
            if ((options.host || options.hostname) === host) {
                options.localAddress = addr;
                options.family = 4;
            }
            return original.call(this, options, callback);
        };
    }
}
async function run(name) {
    const collection = read(name + '.postman_collection.json');
    return await new Promise((ok, fail) => {
        newman.run({
            collection, environment: env, workingDir: __dirname, insecureFileRead: false,
            ignoreRedirects: true, timeoutRequest: 12000, reporters: [], bail: true
        }, (err, result) => {
            if (err) return fail(err);
            const stats = result.run.stats;
            console.log(name + ' — запросов ' + stats.requests.total +
                ', проверок ' + stats.assertions.total + ', ошибок ' + result.run.failures.length);
            if (result.run.failures.length) {
                for (const f of result.run.failures) console.log(f.source?.name ?? 'Запрос', f.error?.name);
                return fail(Error('Сверьте подключение, окружение и учётные записи.'));
            }
            ok();
        });
    });
}
(async () => {
    await run('Start');
    if (!ready) {
        console.log('Выполнена только Start. Для остальных сценариев нужен заполненный UK.postman_environment.json.');
        return;
    }
    for (const name of ['Quick', 'Full', 'Roles']) await run(name);
})().catch(err => {console.error(err.message); process.exitCode = 1;});
