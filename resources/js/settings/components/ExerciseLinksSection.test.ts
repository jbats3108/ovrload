import ExerciseLinksSection from '@/settings/components/ExerciseLinksSection.vue';
import type { ExerciseLink } from '@/settings/types';
import { inertiaMocks } from '@/test/inertiaMocks';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const exercises = [
    { id: 1, name: 'Barbell Squat', primary_muscle_group: 'Quads' },
    { id: 2, name: 'Back Squat', primary_muscle_group: 'Quads' },
];

const squatLink: ExerciseLink = {
    id: 5,
    source_exercise_id: 1,
    source_exercise_name: 'Barbell Squat',
    target_exercise_id: 2,
    target_exercise_name: 'Back Squat',
};

function mountSection(links: ExerciseLink[] = []) {
    return mount(ExerciseLinksSection, {
        props: { links, exercises, muscleGroups: [], equipmentOptions: [] },
    });
}

function button(wrapper: ReturnType<typeof mountSection>, label: string) {
    return wrapper.findAll('button').find((candidate) => candidate.text() === label);
}

describe('ExerciseLinksSection', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('lists a link as source → target', () => {
        const list = mountSection([squatLink]).get('[data-testid="exercise-links"]').text();

        expect(list).toContain('Barbell Squat');
        expect(list).toContain('Back Squat');
    });

    it('shows an empty state without links', () => {
        expect(mountSection().text()).toContain('No links yet');
    });

    it('keeps Add link disabled until both exercises are chosen', () => {
        expect(button(mountSection(), 'Add link')?.attributes('disabled')).toBeDefined();
    });

    it('removes a link through the router', async () => {
        const wrapper = mountSection([squatLink]);

        await button(wrapper, 'Remove')?.trigger('click');

        expect(inertiaMocks().routerMocks.delete).toHaveBeenCalledTimes(1);
    });
});
