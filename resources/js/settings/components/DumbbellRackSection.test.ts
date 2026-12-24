import DumbbellRackSection from '@/settings/components/DumbbellRackSection.vue';
import { inertiaMocks } from '@/test/inertiaMocks';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

function mountSection(weightsG: number[] = []) {
    return mount(DumbbellRackSection, {
        props: { inventory: { weights_g: weightsG } },
    });
}

async function fillFromRanges(wrapper: ReturnType<typeof mountSection>) {
    const fill = wrapper.findAll('button').find((button) => button.text() === 'Fill list from ranges');

    await fill?.trigger('click');
}

async function save(wrapper: ReturnType<typeof mountSection>) {
    await wrapper.find('form').trigger('submit');
}

describe('DumbbellRackSection', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        inertiaMocks().clearLastTransformed();
    });

    it('renders the saved rack as editable chips', () => {
        const wrapper = mountSection([500, 1000, 2500]);

        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('3 weights saved');
        expect(wrapper.get('[data-testid="rack-weights"]').text()).toContain('0.5');
        expect(wrapper.get('[data-testid="rack-weights"]').text()).toContain('2.5');
    });

    it('shows an empty state before any weights exist', () => {
        expect(mountSection().text()).toContain('No dumbbells yet');
    });

    it('fills the list from the default range', async () => {
        const wrapper = mountSection();

        await fillFromRanges(wrapper);

        // 2.5 → 50 in 2.5 kg steps.
        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('20 weights saved');
        expect(wrapper.get('[data-testid="rack-weights"]').text()).toContain('50');
    });

    it('applies a preset before filling', async () => {
        const wrapper = mountSection();
        const preset = wrapper.findAll('button').find((button) => button.text() === '1–10 kg in 1');

        await preset?.trigger('click');
        await fillFromRanges(wrapper);

        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('10 weights saved');
    });

    it('refuses to fill while a range is invalid', async () => {
        const wrapper = mountSection();
        const end = wrapper.findAll('input[type="number"]')[2];

        await end?.setValue('0');
        await fillFromRanges(wrapper);

        expect(wrapper.text()).toContain('Fix the ranges before filling the list.');
        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('0 weights saved');
    });

    it('adds a single weight in ascending order', async () => {
        const wrapper = mountSection([2500]);

        await wrapper.get('[data-testid="add-weight-input"]').setValue('0.5');
        const add = wrapper.findAll('button').find((button) => button.text() === 'Add weight');

        await add?.trigger('click');

        expect(wrapper.get('[data-testid="rack-weights"]').text().trim().startsWith('0.5')).toBe(true);
        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('2 weights saved');
    });

    it('removes a single dumbbell the gym does not have', async () => {
        const wrapper = mountSection([500, 1000]);

        await wrapper.get('button[aria-label="Remove 0.5 kg"]').trigger('click');

        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('1 weight saved');
        expect(wrapper.get('[data-testid="rack-weights"]').text()).not.toContain('0.5');
    });

    it('saves the flat list of grams', async () => {
        const wrapper = mountSection([2500, 500]);

        await save(wrapper);

        expect(inertiaMocks().inertiaFormPut).toHaveBeenCalled();
        expect(inertiaMocks().lastTransformed).toEqual({
            weights: [{ weight_g: 500 }, { weight_g: 2500 }],
        });
    });

    it('omits the weights key when the rack is empty', async () => {
        await save(mountSection());

        expect(inertiaMocks().lastTransformed).toEqual({});
    });
});
