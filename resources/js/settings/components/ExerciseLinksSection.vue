<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import ExercisePicker from '@/routines/components/ExercisePicker.vue';
import type { EquipmentOption, ExerciseOption, MuscleGroupOption } from '@/routines/types';
import { deleteMethod as exerciseLinkDelete, store as exerciseLinkStore } from '@/routes/exercise-links';
import type { ExerciseLink } from '@/settings/types';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const {
    links,
    exercises = [],
    muscleGroups = [],
    equipmentOptions = [],
} = defineProps<{
    links: ExerciseLink[];
    exercises?: ExerciseOption[];
    muscleGroups?: MuscleGroupOption[];
    equipmentOptions?: EquipmentOption[];
}>();

const form = useForm({
    source_exercise_id: null as number | null,
    target_exercise_id: null as number | null,
});

const removingId = ref<number | null>(null);

const nameFor = (id: number | null): string => exercises.find((exercise) => exercise.id === id)?.name ?? 'Exercise';

const triggerLabel = (id: number | null, placeholder: string): string | undefined => (id === null ? placeholder : undefined);

const save = () => {
    if (form.processing || form.source_exercise_id === null || form.target_exercise_id === null) {
        return;
    }

    form.post(exerciseLinkStore.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
    });
};

const remove = (link: ExerciseLink) => {
    if (removingId.value !== null) {
        return;
    }

    removingId.value = link.id;
    router.delete(exerciseLinkDelete.url(link.id), {
        preserveScroll: true,
        onFinish: () => {
            removingId.value = null;
        },
    });
};
</script>

<template>
    <section class="space-y-6">
        <HeadingSmall
            title="Exercise links"
            description="Point one exercise's history at another so the routine editor can hint your last working set for a lift you have not logged under that name yet — Barbell Squat feeding Back Squat, say. Hints only: a link never changes a routine's working weight or a past workout."
        />

        <ul v-if="links.length" class="space-y-2" data-testid="exercise-links">
            <li
                v-for="link in links"
                :key="link.id"
                class="flex items-center justify-between gap-3 rounded border border-border bg-card px-3 py-2 text-sm"
            >
                <span class="min-w-0 truncate">
                    <span class="font-medium">{{ link.source_exercise_name }}</span>
                    <span class="text-muted-foreground"> → {{ link.target_exercise_name }}</span>
                </span>
                <button
                    type="button"
                    class="shrink-0 text-xs text-muted-foreground hover:text-destructive disabled:opacity-50"
                    :disabled="removingId !== null"
                    @click="remove(link)"
                >
                    Remove
                </button>
            </li>
        </ul>
        <p v-else class="text-xs text-muted-foreground">No links yet. Most lifters never need one.</p>

        <form class="space-y-3" @submit.prevent="save">
            <div class="flex flex-wrap items-end gap-3">
                <label class="flex min-w-48 flex-col gap-1 text-xs text-muted-foreground">
                    Exercise you log
                    <ExercisePicker
                        v-model="form.source_exercise_id"
                        variant="compact"
                        :catalog="exercises"
                        :muscle-groups="muscleGroups"
                        :equipment-options="equipmentOptions"
                        :trigger-label="triggerLabel(form.source_exercise_id, 'Choose exercise')"
                        :disabled="form.processing"
                    />
                </label>
                <label class="flex min-w-48 flex-col gap-1 text-xs text-muted-foreground">
                    Counts toward
                    <ExercisePicker
                        v-model="form.target_exercise_id"
                        variant="compact"
                        :catalog="exercises"
                        :muscle-groups="muscleGroups"
                        :equipment-options="equipmentOptions"
                        :trigger-label="triggerLabel(form.target_exercise_id, 'Choose exercise')"
                        :disabled="form.processing"
                    />
                </label>
                <button
                    type="submit"
                    class="rounded-full bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                    :disabled="form.processing || form.source_exercise_id === null || form.target_exercise_id === null"
                >
                    {{ form.processing ? 'Saving…' : 'Add link' }}
                </button>
            </div>

            <p v-if="form.source_exercise_id !== null && form.target_exercise_id !== null" class="text-xs text-muted-foreground">
                {{ nameFor(form.source_exercise_id) }} history will show on {{ nameFor(form.target_exercise_id) }}.
            </p>

            <InputError :message="form.errors.source_exercise_id" />
            <InputError :message="form.errors.target_exercise_id" />
        </form>
    </section>
</template>
