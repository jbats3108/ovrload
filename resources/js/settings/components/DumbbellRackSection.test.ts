import DumbbellRackSection from '@/settings/components/DumbbellRackSection.vue';
import { inertiaMocks } from '@/test/inertiaMocks';
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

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

/** Drive the mocked Inertia form state (busy flag, saved flag) and re-render. */
async function setFormState(state: Record<string, unknown>) {
    Object.assign(inertiaMocks().lastForm ?? {}, state);
    await nextTick();
}

/**
 * `v-show` inside a Transition hides via inline `display: none`; VTU's isVisible()
 * uses happy-dom's checkVisibility(), which disagrees, so read the style directly.
 */
async function rackSavedHidden(wrapper: ReturnType<typeof mountSection>): Promise<boolean> {
    await flushPromises();

    return (wrapper.get('[data-testid="rack-saved"]').attributes('style') ?? '').includes('display: none');
}

describe('DumbbellRackSection', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        inertiaMocks().clearLastTransformed();
    });

    it('renders the saved rack as editable chips', () => {
        const wrapper = mountSection([500, 1000, 2500]);

        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('3 weights in the list');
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
        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('20 weights in the list');
        expect(wrapper.get('[data-testid="rack-weights"]').text()).toContain('50');
    });

    it('applies a preset before filling', async () => {
        const wrapper = mountSection();
        const preset = wrapper.findAll('button').find((button) => button.text() === '1–10 kg in 1');

        await preset?.trigger('click');
        await fillFromRanges(wrapper);

        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('10 weights in the list');
    });

    it('refuses to fill while a range is invalid', async () => {
        const wrapper = mountSection();
        const end = wrapper.findAll('input[type="number"]')[2];

        await end?.setValue('0');
        await fillFromRanges(wrapper);

        expect(wrapper.text()).toContain('Fix the ranges before filling the list.');
        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('0 weights in the list');
    });

    it('adds a single weight in ascending order', async () => {
        const wrapper = mountSection([2500]);

        await wrapper.get('[data-testid="add-weight-input"]').setValue('0.5');
        const add = wrapper.findAll('button').find((button) => button.text() === 'Add weight');

        await add?.trigger('click');

        expect(wrapper.get('[data-testid="rack-weights"]').text().trim().startsWith('0.5')).toBe(true);
        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('2 weights in the list');
    });

    it('removes a single dumbbell the gym does not have', async () => {
        const wrapper = mountSection([500, 1000]);

        await wrapper.get('button[aria-label="Remove 0.5 kg"]').trigger('click');

        expect(wrapper.get('[data-testid="rack-count"]').text()).toContain('1 weight in the list');
        expect(wrapper.get('[data-testid="rack-weights"]').text()).not.toContain('0.5');
    });

    it('confirms the save in place, right where the button is', async () => {
        const wrapper = mountSection([2500]);
        const marker = wrapper.get('[data-testid="rack-saved"]');

        expect(marker.text()).toContain('Dumbbell rack saved.');
        expect(marker.attributes('role')).toBe('status');
        expect(await rackSavedHidden(wrapper)).toBe(true);

        await save(wrapper);
        await setFormState({ recentlySuccessful: true });

        expect(await rackSavedHidden(wrapper)).toBe(false);
    });

    it('shows a busy label while the save is in flight', async () => {
        const wrapper = mountSection([2500]);

        await setFormState({ processing: true });

        expect(wrapper.get('button[type="submit"]').text()).toBe('Saving…');
        expect(wrapper.get('button[type="submit"]').attributes('disabled')).toBeDefined();
    });

    it('drops the saved confirmation once the list changes again', async () => {
        const wrapper = mountSection([500, 1000]);

        await save(wrapper);
        await setFormState({ recentlySuccessful: true });
        expect(await rackSavedHidden(wrapper)).toBe(false);

        await wrapper.get('button[aria-label="Remove 0.5 kg"]').trigger('click');

        expect(await rackSavedHidden(wrapper)).toBe(true);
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
