import { isDeepStrictEqual } from 'node:util';
import { getQuickJS, Scope } from 'quickjs-emscripten';

const MAX_INPUT = 384 * 1024;
const MAX_CASES = 20;
const MAX_OUTPUT = 4096;
const CASE_TIME_MS = 150;

async function readRequest() {
    const chunks = [];
    let size = 0;
    for await (const chunk of process.stdin) {
        size += chunk.length;
        if (size > MAX_INPUT) throw new Error('Request too large');
        chunks.push(chunk);
    }
    const request = JSON.parse(Buffer.concat(chunks).toString('utf8'));
    if (typeof request.source !== 'string' || !Array.isArray(request.cases) ||
        request.cases.length < 1 || request.cases.length > MAX_CASES ||
        !request.cases.every((entry) => Array.isArray(entry.arguments))) {
        throw new Error('Invalid request');
    }
    return request;
}

function gradeCase(engine, source, testCase) {
    return Scope.withScope((scope) => {
        const runtime = scope.manage(engine.newRuntime());
        runtime.setMemoryLimit(16 * 1024 * 1024);
        runtime.setMaxStackSize(512 * 1024);
        const deadline = performance.now() + CASE_TIME_MS;
        let interrupted = false;
        runtime.setInterruptHandler(() => {
            interrupted ||= performance.now() >= deadline;
            return interrupted;
        });
        const errorStatus = () => interrupted ? 'time_limit' : 'runtime_error';

        const context = scope.manage(runtime.newContext());
        // Capture the guest's JSON methods before loading the student's code.
        const wrapper = scope.manage(context.unwrapResult(context.evalCode(`(() => {
            const parse = JSON.parse;
            const stringify = JSON.stringify;
            const apply = Reflect.apply;
            return (solve, input) => {
                const encoded = stringify(apply(solve, undefined, parse(input)));
                return typeof encoded === 'string' && encoded.length <= ${MAX_OUTPUT} ? encoded : undefined;
            };
        })()`)));

        const submission = context.evalCode(`${source}\n;typeof solve === 'function' ? solve : undefined`, 'submission.js', { type: 'global' });
        if (submission.error) {
            submission.error.dispose();
            return errorStatus();
        }
        const solve = scope.manage(submission.value);
        if (context.typeof(solve) !== 'function') return 'runtime_error';

        const input = scope.manage(context.newString(JSON.stringify(testCase.arguments)));
        const result = context.callFunction(wrapper, context.undefined, [solve, input]);
        if (result.error) {
            result.error.dispose();
            return errorStatus();
        }
        const value = scope.manage(result.value);
        if (context.typeof(value) !== 'string') return 'runtime_error';

        const actual = JSON.parse(context.getString(value));
        return isDeepStrictEqual(actual, testCase.expected) ? 'passed' : 'failed';
    });
}

try {
    const request = await readRequest();
    const engine = await getQuickJS();
    process.stdout.write(JSON.stringify({ results: request.cases.map((entry) => gradeCase(engine, request.source, entry)) }));
} catch {
    process.exitCode = 1;
}
