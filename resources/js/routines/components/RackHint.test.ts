import RackHint from '@/routines/components/RackHint.vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

const RACK = [10_000, 12_500, 20_000];

function mountHint(props: Partial<InstanceType<typeof RackHint>['$props']> = {}) {
    return mount(RackHint, {
        props: { weightsG: RACK, weightKg: 13, equipment: 'dumbbell', ...props },
    });
}

describe('RackHint', () => {
    it('warns when a dumbbell weight is not on the rack', () => {
        const wrapper = mountHint();

        expect(wrapper.get('[data-testid="rack-hint"]').text()).toContain('Not on your rack — nearest 12.5 kg.');
    });

    it('stays quiet for weights on the rack', () => {
        expect(mountHint({ weightKg: 12.5 }).find('[data-testid="rack-hint"]').exists()).toBe(false);
    });

    it('stays quiet for non-dumbbell lifts', () => {
        expect(mountHint({ equipment: 'barbell' }).find('[data-testid="rack-hint"]').exists()).toBe(false);
    });

    it('emits the nearest weight for an explicit use-nearest tap', async () => {
        const wrapper = mountHint();

        await wrapper.get('button').trigger('click');

        expect(wrapper.emitted('apply')).toEqual([[12.5]]);
    });
});
