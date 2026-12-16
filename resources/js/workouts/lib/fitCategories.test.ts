import { FIT_EXERCISE_CATEGORY, fitCategoryForExercise } from '@/workouts/lib/fitCategories';
import { describe, expect, it } from 'vitest';

describe('fitCategoryForExercise', () => {
    it.each([
        ['Barbell Bench Press', { category: 0, subtype: 1 }],
        ['Incline Bench Press', { category: 0, subtype: 8 }],
        ['Incline Dumbbell Bench Press', { category: 0, subtype: 9 }],
        ['Close-Grip Bench Press', { category: 0, subtype: 4 }],
        ['Dumbbell Bench Press', { category: 0, subtype: 6 }],
        ['Cable Crossover', { category: 9, subtype: 0 }],
        ['Dumbbell Flye', { category: 9, subtype: 2 }],
        ['Barbell Back Squat', { category: 28, subtype: 6 }],
        ['Leg Press', { category: 28, subtype: 0 }],
        ['Goblet Squat', { category: 28, subtype: 37 }],
        ['Front Squat', { category: 28, subtype: 8 }],
        ['Romanian Deadlift', { category: 8, subtype: 23 }],
        ['Conventional Deadlift', { category: 8, subtype: 0 }],
        ['Trap Bar Deadlift', { category: 8, subtype: 17 }],
        ['Barbell Hip Thrust', { category: 10, subtype: 1 }],
        ['Bulgarian Split Squat', { category: 17, subtype: 7 }],
        ['Walking Lunge with Dumbbells', { category: 17, subtype: 21 }],
        ['Leg Extension', { category: 37, subtype: 29 }],
        ['Seated Leg Curl', { category: 15, subtype: 0 }],
        ['Lat Pulldown', { category: 21, subtype: 13 }],
        ['Straight-Arm Pulldown', { category: 21, subtype: 20 }],
        ['Pull-Up', { category: 21, subtype: 38 }],
        ['Barbell Row', { category: 23, subtype: 45 }],
        ['Seated Cable Row', { category: 23, subtype: 18 }],
        ['Face Pull', { category: 23, subtype: 5 }],
        ['Overhead Press', { category: 24, subtype: 25 }],
        ['Arnold Press', { category: 24, subtype: 1 }],
        ['Barbell Push Press', { category: 24, subtype: 3 }],
        ['Dumbbell Lateral Raise', { category: 14, subtype: 34 }],
        ['Barbell Shrug', { category: 26, subtype: 1 }],
        ['Upright Row', { category: 26, subtype: 2 }],
        ['Barbell Curl', { category: 7, subtype: 3 }],
        ['Dumbbell Hammer Curl', { category: 7, subtype: 16 }],
        ['Cable Biceps Curl', { category: 7, subtype: 8 }],
        ['Overhead Triceps Extension', { category: 30, subtype: 8 }],
        ['Skull Crusher', { category: 30, subtype: 13 }],
        ['Triceps Pushdown', { category: 30, subtype: 4 }],
        ['Bench Dip', { category: 30, subtype: 0 }],
        ['Hanging Leg Raise', { category: 16, subtype: 1 }],
        ['Standing Calf Raise', { category: 1, subtype: 18 }],
        ["Farmer's Carry", { category: 3, subtype: 7 }],
        ['Plank', { category: 19, subtype: 43 }],
        ['Russian Twist', { category: 5, subtype: 46 }],
        ['Ab Wheel Rollout', { category: 5, subtype: 18 }],
        ['Push-Up', { category: 22, subtype: 77 }],
        ['Clean and Jerk', { category: 18, subtype: undefined }],
    ])('maps %s', (name, expected) => {
        expect(fitCategoryForExercise({ name })).toEqual(expected);
    });

    it('falls back to the primary muscle group with the category only', () => {
        expect(fitCategoryForExercise({ name: 'Zercher Thing', primaryMuscleGroupSlug: 'quads' })).toEqual({ category: 28 });
        expect(fitCategoryForExercise({ name: 'Odd Machine', primaryMuscleGroupSlug: 'chest' })).toEqual({ category: 0 });
        expect(fitCategoryForExercise({ name: 'Odd Machine', primaryMuscleGroupSlug: 'calves' })).toEqual({ category: 1 });
    });

    it('uses the unknown category when neither name nor muscle group helps', () => {
        expect(fitCategoryForExercise({ name: 'Mystery Machine' })).toEqual({ category: FIT_EXERCISE_CATEGORY.unknown });
        expect(fitCategoryForExercise({ name: '', primaryMuscleGroupSlug: null })).toEqual({ category: FIT_EXERCISE_CATEGORY.unknown });
    });

    it('ignores punctuation and casing', () => {
        expect(fitCategoryForExercise({ name: 'wide-grip  PULL   UP' })).toEqual({ category: 21, subtype: 38 });
    });
});
