import RoutineCard from '@/routines/components/RoutineCard.vue';
import type { Routine } from '@/routines/types';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

const routine: Routine = {
    id: 1,
    slug: 'barbell-strength',
    name: 'Barbell Strength',
    deload_every_n: 3,
};

const mountCard = (overrides: Partial<Routine> = {}) =>
    mount(RoutineCard, {
        props: {
            routine: { ...routine, ...overrides },
            canStart: true,
            startBlockedReason: null,
        },
        // Templates resolve `route()` from the instance; mirror the global stub used elsewhere.
        global: { mocks: { route: (name: string): string => `/${String(name)}` } },
    });

describe('RoutineCard', () => {
    it('links the title and a view button to the routine summary', () => {
        const hrefs = mountCard()
            .findAll('a')
            .map((link) => link.attributes('href'));

        expect(hrefs).toContain('/routines.show');
    });

    it('still links the pencil to the routine editor', () => {
        const hrefs = mountCard()
            .findAll('a')
            .map((link) => link.attributes('href'));

        expect(hrefs).toContain('/routines.edit');
    });
});
