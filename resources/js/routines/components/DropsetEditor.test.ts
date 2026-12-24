import DropsetEditor from '@/routines/components/DropsetEditor.vue';
import { createRoutineEditor, routineEditorKey } from '@/routines/composables/useRoutineEditor';
import { emptyExercise } from '@/routines/lib/blocks';
import { block, exerciseOption, routinePayload } from '@/test/factories';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { defineComponent, h, nextTick, provide } from 'vue';

function mountDropsetEditor(options: { equipment?: string | null; weightsG?: number[] } = {}) {
    const { equipment = 'dumbbell', weightsG = [10_000, 15_000, 20_000] } = options;
    let editor!: ReturnType<typeof createRoutineEditor>;

    const Host = defineComponent({
        setup() {
            editor = createRoutineEditor({
                routine: routinePayload({
                    blocks: [block({ exercises: [emptyExercise(1)], working: { set_count: 1, rest_seconds: 120, dropsets: [] } })],
                }),
                exercises: [exerciseOption({ id: 1, name: 'Dumbbell Curl', equipment })],
                weight_unit: 'kg',
                warm_up_defaults: [],
                dumbbell_inventory: { weights_g: weightsG },
            });
            provide(routineEditorKey, editor);
            return () => h(DropsetEditor, { block: editor.form.blocks[0], variant: 'desktop' });
        },
    });

    return { wrapper: mount(Host), editor };
}

async function promoteToDropset(editor: ReturnType<typeof createRoutineEditor>) {
    editor.setSlotKind(editor.form.blocks[0], 0, 'dropset');
    await nextTick();
}

describe('DropsetEditor rack fill', () => {
    it('offers the saved rack for a dumbbell lift', async () => {
        const { wrapper, editor } = mountDropsetEditor();
        await promoteToDropset(editor);

        const fill = wrapper.findAll('button').find((button) => button.text().startsWith('Fill from rack'));

        expect(fill?.text()).toBe('Fill from rack (3)');
        expect(wrapper.text()).toContain('Uses your saved dumbbells between Start and End.');
        expect(wrapper.text()).not.toContain('Step');
    });

    it('applies the rack weights to the slot', async () => {
        const { wrapper, editor } = mountDropsetEditor();
        await promoteToDropset(editor);

        const fill = wrapper.findAll('button').find((button) => button.text().startsWith('Fill from rack'));

        await fill?.trigger('click');

        expect(editor.form.blocks[0].working.dropsets[0]?.segments.map((segment) => segment.weight_kg)).toEqual([20, 15, 10]);
    });

    it('falls back to the stepped fill for other equipment', async () => {
        const { wrapper, editor } = mountDropsetEditor({ equipment: 'barbell' });
        await promoteToDropset(editor);

        expect(wrapper.findAll('button').some((button) => button.text().startsWith('Fill from rack'))).toBe(false);
        expect(wrapper.text()).toContain('Step');
    });
});
