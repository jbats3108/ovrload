import DumbbellGuideCard from '@/workouts/components/DumbbellGuideCard.vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

function mountCard(props: Record<string, unknown> = {}) {
    return mount(DumbbellGuideCard, {
        props: {
            guide: { weightKg: 13, nearestKg: 12.5, onRack: false },
            weightUnit: 'kg',
            ...props,
        },
    });
}

describe('DumbbellGuideCard', () => {
    it('shows the planned weight and the nearest rack weight', () => {
        const wrapper = mountCard();

        expect(wrapper.get('[data-testid="dumbbell-guide"]').text()).toContain('13kg');
        expect(wrapper.text()).toContain('Nearest on your rack: 12.5kg');
    });

    it('hides the nearest action when the weight is on the rack', () => {
        const wrapper = mountCard({ guide: { weightKg: 12.5, nearestKg: 12.5, onRack: true } });

        expect(wrapper.findAll('button')).toHaveLength(0);
        expect(wrapper.text()).not.toContain('Nearest on your rack');
    });

    it('lists off-rack dropset segments', () => {
        const wrapper = mountCard({ guide: { weightKg: 20, nearestKg: 20, onRack: true }, offRackSegments: [17.5] });

        expect(wrapper.text()).toContain('1 segment off your rack (17.5kg)');
    });

    it('emits apply-nearest from the action', async () => {
        const wrapper = mountCard();

        await wrapper.get('button').trigger('click');

        expect(wrapper.emitted('applyNearest')).toHaveLength(1);
    });
});
