import { exerciseProgressHint } from '@/routines/lib/exerciseProgress';
import { exerciseOption } from '@/test/factories';
import { describe, expect, it } from 'vitest';

describe('exerciseProgressHint', () => {
    it('returns null without history', () => {
        expect(exerciseProgressHint(exerciseOption(), 'kg')).toBeNull();
    });

    it('formats weight, reps, date and routine', () => {
        const hint = exerciseProgressHint(
            exerciseOption({
                last_weight_kg: 140,
                last_reps: 5,
                last_achieved_at: '2026-01-12T18:00:00+00:00',
                last_routine_name: 'Barbell Strength',
            }),
            'kg',
        );

        expect(hint).toMatch(/^Last 140kg × 5 · .*2026.* · Barbell Strength$/);
    });

    it('keeps 2dp loads and names the linked exercise', () => {
        const hint = exerciseProgressHint(
            exerciseOption({
                last_weight_kg: 28.75,
                last_reps: 8,
                last_achieved_at: '2026-01-12T18:00:00+00:00',
                last_routine_name: 'Dumbbell Accessories',
                via_exercise_name: 'Barbell Squat',
            }),
            'lb',
        );

        expect(hint).toMatch(/^Last 28\.75lb × 8 · .*2026.* · Dumbbell Accessories · via Barbell Squat$/);
    });

    it('omits missing extras', () => {
        expect(exerciseProgressHint(exerciseOption({ last_weight_kg: 100, last_reps: 5 }), 'kg')).toBe('Last 100kg × 5');
    });

    it('ignores a zero or negative weight', () => {
        expect(exerciseProgressHint(exerciseOption({ last_weight_kg: 0, last_reps: 5 }), 'kg')).toBeNull();
    });
});
