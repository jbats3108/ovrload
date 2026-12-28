import ExercisePicker from '@/routines/components/ExercisePicker.vue';
import { createRoutineEditor, routineEditorKey } from '@/routines/composables/useRoutineEditor';
import type { ExerciseOption } from '@/routines/types';
import { exerciseOption, routinePayload } from '@/test/factories';
import { inertiaMocks } from '@/test/inertiaMocks';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vitest';
import { defineComponent, h, nextTick, provide, ref } from 'vue';

function mountPicker(options: { exercises?: ExerciseOption[] } = {}) {
    const exerciseId = ref<number | null>(1);
    let editor!: ReturnType<typeof createRoutineEditor>;
    const Host = defineComponent({
        setup() {
            editor = createRoutineEditor({
                routine: routinePayload({
                    blocks: [
                        {
                            is_superset: false,
                            has_setup_after: false,
                            has_setup_after_warm_up: false,
                            exercises: [
                                {
                                    exercise_id: 1,
                                    working_weight_kg: 60,
                                    prescribed_reps: 6,
                                    achievement_floor: null,
                                    progression_target: null,
                                    deload_exercise_id: null,
                                    deload_working_weight_kg: null,
                                },
                            ],
                            working: { set_count: 3, rest_seconds: 120, dropsets: [] },
                            warm_up: { set_count: 0, rest_seconds: 60, steps: [] },
                        },
                    ],
                }),
                exercises: options.exercises ?? [exerciseOption(), exerciseOption({ id: 2, name: 'Row', primary_muscle_group: 'Back' })],
                weight_unit: 'kg',
                warm_up_defaults: [],
                muscle_groups: [
                    { name: 'Chest', slug: 'chest' },
                    { name: 'Back', slug: 'back' },
                ],
                equipment_options: [{ value: 'cable', label: 'Cable' }],
            });
            provide(routineEditorKey, editor);
            return () =>
                h(ExercisePicker, {
                    modelValue: exerciseId.value,
                    'onUpdate:modelValue': (id: number | null) => {
                        exerciseId.value = id;
                    },
                });
        },
    });
    const wrapper = mount(Host, { attachTo: document.body });
    return { wrapper, editor, exerciseId };
}

describe('ExercisePicker', () => {
    beforeEach(() => {
        inertiaMocks().inertiaFormPut.mockClear();
    });

    it('shows the current exercise and picks from search results', async () => {
        const { wrapper, exerciseId } = mountPicker();
        expect(wrapper.text()).toContain('Bench Press');

        await wrapper.get('button[aria-haspopup="dialog"]').trigger('click');
        await nextTick();

        const search = document.body.querySelector('input[inputmode="search"]') as HTMLInputElement | null;
        expect(search).not.toBeNull();
        search!.value = 'row';
        search!.dispatchEvent(new Event('input', { bubbles: true }));
        await nextTick();

        const match = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('Row'));
        expect(match).toBeTruthy();
        match!.click();
        await nextTick();

        expect(exerciseId.value).toBe(2);
    });

    it('filters during composition (mobile mid-word typing)', async () => {
        const { wrapper } = mountPicker();
        await wrapper.get('button[aria-haspopup="dialog"]').trigger('click');
        await nextTick();

        const search = document.body.querySelector('input[inputmode="search"]') as HTMLInputElement;
        search.value = 'ro';
        search.dispatchEvent(new CompositionEvent('compositionupdate', { data: 'ro', bubbles: true }));
        await nextTick();

        const count = document.body.textContent?.match(/(\d+) of 2/)?.[1];
        expect(count).toBe('1');
        const listButtons = Array.from(document.body.querySelectorAll('ul button')).map((b) => b.textContent);
        expect(listButtons.some((t) => t?.includes('Row'))).toBe(true);
        expect(listButtons.some((t) => t?.includes('Bench Press'))).toBe(false);
    });

    it('opens create custom form from the header action', async () => {
        const { wrapper } = mountPicker();
        await wrapper.get('button[aria-haspopup="dialog"]').trigger('click');
        await nextTick();

        const createBtn = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('Create custom'));
        expect(createBtn).toBeTruthy();
        createBtn!.click();
        await nextTick();

        expect(document.body.textContent).toContain('New custom exercise');
        expect(document.body.querySelector('input[maxlength="255"]')).not.toBeNull();
    });

    it('works from the player with explicit catalog props and action styling', async () => {
        const exerciseId = ref<number | null>(null);
        const wrapper = mount(ExercisePicker, {
            attachTo: document.body,
            props: {
                modelValue: exerciseId.value,
                catalog: [exerciseOption({ id: 2, name: 'Row', primary_muscle_group: 'Back' })],
                muscleGroups: [],
                equipmentOptions: [],
                variant: 'action',
                triggerLabel: 'Add exercise to session',
                'onUpdate:modelValue': (id: number | null) => {
                    exerciseId.value = id;
                },
            },
        });

        const trigger = wrapper.get('button[aria-haspopup="dialog"]');
        expect(trigger.text()).toContain('Add exercise to session');
        expect(trigger.classes()).toContain('text-primary');
        expect(trigger.classes()).toContain('border-primary/40');
        expect(trigger.classes()).toContain('w-full');
        expect(trigger.classes()).toContain('justify-center');
        expect(trigger.classes()).not.toContain('rounded-full');
        expect(trigger.find('svg').exists()).toBe(false);

        await trigger.trigger('click');
        await nextTick();
        const matches = Array.from(document.body.querySelectorAll('button')).filter((button) => button.textContent?.includes('Row'));
        const match = matches[matches.length - 1];
        match?.click();
        await nextTick();

        expect(exerciseId.value).toBe(2);
    });

    it('shows the last achieved set when the exercise has history', async () => {
        const { wrapper } = mountPicker({
            exercises: [
                exerciseOption({
                    last_weight_kg: 140,
                    last_reps: 5,
                    last_achieved_at: '2026-01-12T18:00:00+00:00',
                    last_routine_name: 'Barbell Strength',
                }),
            ],
        });

        await wrapper.get('button[aria-haspopup="dialog"]').trigger('click');
        await nextTick();

        expect(lastOpenList()?.textContent).toContain('Last 140kg × 5');
        expect(lastOpenList()?.textContent).toContain('Barbell Strength');
    });

    it('shows no hint without history', async () => {
        const { wrapper } = mountPicker({
            exercises: [exerciseOption({ id: 2, name: 'Row', primary_muscle_group: 'Back' })],
        });

        await wrapper.get('button[aria-haspopup="dialog"]').trigger('click');
        await nextTick();

        expect(lastOpenList()?.textContent).toContain('Row');
        expect(lastOpenList()?.textContent).not.toContain('Last ');
    });
});

/** Sheets teleport to the body and accumulate across mounts, so read the newest one. */
function lastOpenList(): Element | null {
    const lists = Array.from(document.body.querySelectorAll('ul'));

    return lists[lists.length - 1] ?? null;
}
