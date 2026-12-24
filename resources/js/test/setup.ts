import { vi } from 'vitest';
import { reactive } from 'vue';

const inertia = vi.hoisted(() => {
    const inertiaFormPut = vi.fn();
    const inertiaFormPost = vi.fn();
    const pageProps = {
        flash: { success: null as string | null, error: null as string | null },
        errors: {} as Record<string, string>,
    };
    const routerMocks = {
        delete: vi.fn(),
        post: vi.fn(),
        visit: vi.fn(),
        on: vi.fn(() => vi.fn()),
    };
    let lastTransformed: unknown = null;
    let lastForm: Record<string, unknown> | null = null;

    function createForm(initial: object) {
        const form = reactive({
            ...initial,
            processing: false,
            errors: {} as Record<string, string>,
            recentlySuccessful: false,
            clearErrors: vi.fn(function (this: { errors: Record<string, string> }) {
                this.errors = {};
            }),
            setError: vi.fn(function (this: { errors: Record<string, string> }, fieldOrBag: string | Record<string, string>, message?: string) {
                if (typeof fieldOrBag === 'string') {
                    this.errors = { ...this.errors, [fieldOrBag]: message ?? '' };
                    return;
                }
                this.errors = { ...this.errors, ...fieldOrBag };
            }),
            transform(fn: (data: object) => unknown) {
                // Keep put/post(url, options) like Inertia; stash payload for assertions.
                lastTransformed = fn({ ...(this as object) });
                return { put: inertiaFormPut, post: inertiaFormPost };
            },
            put: inertiaFormPut,
            post: inertiaFormPost,
            reset: vi.fn(),
        });

        lastForm = form;

        return form;
    }

    return {
        inertiaFormPut,
        inertiaFormPost,
        pageProps,
        routerMocks,
        createForm,
        get lastTransformed() {
            return lastTransformed;
        },
        get lastForm() {
            return lastForm;
        },
        clearLastTransformed() {
            lastTransformed = null;
        },
    };
});

vi.mock('@inertiajs/vue3', () => ({
    useForm: (keyOrInitial: string | object, maybeInitial?: object) =>
        inertia.createForm(typeof keyOrInitial === 'string' ? (maybeInitial ?? {}) : keyOrInitial),
    useHttp: (initial: object) => inertia.createForm(initial),
    usePage: () => ({ props: inertia.pageProps }),
    router: inertia.routerMocks,
    Head: {
        name: 'Head',
        props: ['title'],
        setup: () => () => null,
    },
    Link: {
        name: 'Link',
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
}));

(globalThis as typeof globalThis & { __inertiaMocks: typeof inertia }).__inertiaMocks = inertia;
