/**
 * Maps an OVRLOAD exercise onto a Garmin FIT `exerciseCategory` / `categorySubtype`
 * pair so a `.fit` set message names the lift instead of landing as "unknown".
 *
 * Every numeric value below is copied from the @garmin/fitsdk profile
 * (`Profile.types.exerciseCategory` and the per-category `*ExerciseName` tables,
 * profile 21.223.0). Do not hand-edit these numbers without re-checking the profile.
 *
 * When no specific subtype is known we emit the category alone: FIT treats
 * `categorySubtype` as optional, and a generic category beats a wrong exercise name.
 */

export const FIT_EXERCISE_CATEGORY = {
    benchPress: 0,
    calfRaise: 1,
    cardio: 2,
    carry: 3,
    chop: 4,
    core: 5,
    crunch: 6,
    curl: 7,
    deadlift: 8,
    flye: 9,
    hipRaise: 10,
    hipStability: 11,
    hipSwing: 12,
    hyperextension: 13,
    lateralRaise: 14,
    legCurl: 15,
    legRaise: 16,
    lunge: 17,
    olympicLift: 18,
    plank: 19,
    plyo: 20,
    pullUp: 21,
    pushUp: 22,
    row: 23,
    shoulderPress: 24,
    shoulderStability: 25,
    shrug: 26,
    sitUp: 27,
    squat: 28,
    totalBody: 29,
    tricepsExtension: 30,
    warmUp: 31,
    bandedExercises: 37,
    /** FIT's catch-all when nothing better is known. */
    unknown: 65534,
} as const;

/** Subtype values, grouped by the category they belong to. */
const BENCH_PRESS = {
    barbellBenchPress: 1,
    closeGripBarbellBenchPress: 4,
    declineDumbbellBenchPress: 5,
    dumbbellBenchPress: 6,
    inclineBarbellBenchPress: 8,
    inclineDumbbellBenchPress: 9,
    smithMachineBenchPress: 22,
} as const;

const SQUAT = {
    legPress: 0,
    barbellBackSquat: 6,
    barbellBoxSquat: 7,
    barbellFrontSquat: 8,
    barbellHackSquat: 9,
    dumbbellSquat: 29,
    gobletSquat: 37,
    kettlebellSquat: 38,
    plieSquat: 51,
    squat: 61,
    stepUp: 66,
    sumoSquat: 69,
    thrusters: 79,
    wallBall: 83,
    airSquat: 100,
} as const;

const DEADLIFT = {
    barbellDeadlift: 0,
    barbellStraightLegDeadlift: 1,
    dumbbellDeadlift: 2,
    dumbbellStraightLegDeadlift: 4,
    rackPull: 7,
    singleLegDeadliftWithBarbell: 12,
    sumoDeadlift: 15,
    trapBarDeadlift: 17,
    kettlebellDeadlift: 20,
    romanianDeadlift: 23,
    straightLegDeadlift: 25,
} as const;

const SHOULDER_PRESS = {
    arnoldPress: 1,
    barbellPushPress: 3,
    barbellShoulderPress: 4,
    dumbbellPushPress: 8,
    overheadBarbellPress: 14,
    overheadDumbbellPress: 15,
    seatedBarbellShoulderPress: 16,
    seatedDumbbellShoulderPress: 17,
    smithMachineOverheadPress: 20,
    dumbbellShoulderPress: 24,
    militaryPress: 25,
    strictPress: 27,
} as const;

const CURL = {
    alternatingDumbbellBicepsCurl: 0,
    barbellBicepsCurl: 3,
    barbellReverseWristCurl: 4,
    barbellWristCurl: 5,
    cableBicepsCurl: 8,
    cableHammerCurl: 9,
    closeGripEzBarBicepsCurl: 11,
    crossBodyDumbbellHammerCurl: 12,
    dumbbellHammerCurl: 16,
    dumbbellWristCurl: 18,
    ezBarPreacherCurl: 19,
    inclineDumbbellBicepsCurl: 22,
    preacherCurlWithCable: 28,
    reverseEzBarCurl: 29,
} as const;

const TRICEPS_EXTENSION = {
    benchDip: 0,
    cableKickback: 3,
    cableLyingTricepsExtension: 4,
    cableOverheadTricepsExtension: 5,
    dumbbellKickback: 6,
    dumbbellLyingTricepsExtension: 7,
    ezBarOverheadTricepsExtension: 8,
    lyingEzBarTricepsExtension: 13,
    overheadDumbbellTricepsExtension: 15,
    seatedBarbellOverheadTricepsExtension: 20,
    seatedDumbbellOverheadTricepsExtension: 21,
    tricepsExtensionOnFloor: 38,
} as const;

const ROW = {
    dumbbellRow: 2,
    facePull: 5,
    oneArmBentOverRow: 13,
    reverseGripBarbellRow: 16,
    ropeHandleCableRow: 17,
    seatedCableRow: 18,
    seatedDumbbellRow: 19,
    tBarRow: 28,
    underhandGripCableRow: 31,
    wideGripSeatedCableRow: 33,
    invertedRow: 35,
    chestSupportedDumbbellRow: 40,
    barbellRow: 45,
    bentOverRowWithBarbell: 46,
    bentOverRowWithDumbell: 47,
} as const;

const PULL_UP = {
    bandedPullUps: 0,
    closeGripLatPulldown: 5,
    kneelingLatPulldown: 11,
    latPulldown: 13,
    reverseGripPulldown: 18,
    straightArmPulldown: 20,
    wideGripLatPulldown: 25,
    pullUp: 38,
    chinUp: 39,
    bandAssistedPullUp: 42,
} as const;

const LATERAL_RAISE = {
    bentOverLateralRaise: 3,
    cableFrontRaise: 5,
    frontRaise: 10,
    overhandGripRearLateralRaise: 15,
    plateRaises: 16,
    seatedRearLateralRaise: 25,
    underhandGripRearLateralRaise: 29,
    dumbbellLateralRaise: 34,
} as const;

const CALF_RAISE = {
    donkeyCalfRaise: 4,
    seatedCalfRaise: 6,
    standingBarbellCalfRaise: 17,
    standingCalfRaise: 18,
    standingDumbbellCalfRaise: 20,
} as const;

const HIP_RAISE = {
    barbellHipThrustOnFloor: 0,
    barbellHipThrustWithBench: 1,
    kettlebellSwing: 23,
    singleLegHipRaise: 30,
} as const;

const LUNGE = {
    barbellBulgarianSplitSquat: 7,
    barbellLunge: 10,
    barbellReverseLunge: 11,
    barbellSplitSquat: 13,
    dumbbellBulgarianSplitSquat: 18,
    dumbbellLunge: 21,
    lunge: 32,
    weightedLunge: 33,
} as const;

const LEG_CURL = {
    legCurl: 0,
    goodMorning: 2,
    seatedBarbellGoodMorning: 3,
    singleLegSlidingLegCurl: 5,
    slidingLegCurl: 6,
    swissBallHipRaiseAndLegCurl: 10,
} as const;

const LEG_RAISE = {
    hangingKneeRaise: 0,
    hangingLegRaise: 1,
    lyingStraightLegRaise: 8,
    quadrupedLegRaise: 11,
    reverseLegRaise: 13,
} as const;

const SHRUG = {
    barbellShrug: 1,
    barbellUprightRow: 2,
    behindTheBackSmithMachineShrug: 3,
    dumbbellShrug: 5,
    dumbbellUprightRow: 6,
} as const;

const CARRY = {
    farmersWalk: 1,
    overheadCarry: 4,
    dumbbellWaiterCarry: 5,
    farmersCarry: 7,
} as const;

const FLYE = {
    cableCrossover: 0,
    declineDumbbellFlye: 1,
    dumbbellFlye: 2,
    inclineDumbbellFlye: 3,
    kneelingRearFlye: 5,
} as const;

const CRUNCH = {
    hollowRock: 24,
    crunch: 83,
} as const;

const CORE = {
    barbellRollout: 3,
    cableSideBend: 7,
    kneelingAbWheel: 18,
    russianTwist: 46,
    abdominalLegRotations: 47,
    hangingLSit: 75,
} as const;

const SIT_UP = {
    vUp: 31,
    sitUp: 37,
} as const;

const PLANK = {
    plank: 43,
    sidePlank: 66,
    weightedPlank: 117,
} as const;

const PUSH_UP = {
    declinePushUp: 13,
    inclinePushUp: 27,
    weightedPushUp: 40,
    pushUp: 77,
    wideGripPushUp: 85,
} as const;

const HYPEREXTENSION = {
    staticBackExtension: 27,
    supermanFromFloor: 29,
    swissBallHyperextension: 33,
} as const;

const TOTAL_BODY = {
    barbellBurpee: 13,
    totalBodyBurpeeOverBar: 18,
} as const;

const BANDED = {
    legExtension: 29,
} as const;

export type FitCategoryMatch = {
    category: number;
    subtype?: number;
};

type FitCategoryRule = {
    pattern: RegExp;
    category: number;
    subtype?: number;
};

/**
 * Name rules, most specific first. Each pattern is tested against a normalised
 * (lower-case, space-separated) exercise name.
 */
const RULES: FitCategoryRule[] = [
    // Chest press
    {
        pattern: /incline.*dumbbell.*(press|bench)|dumbbell.*incline.*(press|bench)/,
        category: FIT_EXERCISE_CATEGORY.benchPress,
        subtype: BENCH_PRESS.inclineDumbbellBenchPress,
    },
    { pattern: /incline.*(bench|press)/, category: FIT_EXERCISE_CATEGORY.benchPress, subtype: BENCH_PRESS.inclineBarbellBenchPress },
    { pattern: /decline.*dumbbell.*(press|bench)/, category: FIT_EXERCISE_CATEGORY.benchPress, subtype: BENCH_PRESS.declineDumbbellBenchPress },
    { pattern: /close ?grip.*(bench|press)/, category: FIT_EXERCISE_CATEGORY.benchPress, subtype: BENCH_PRESS.closeGripBarbellBenchPress },
    { pattern: /smith.*(press|bench)/, category: FIT_EXERCISE_CATEGORY.benchPress, subtype: BENCH_PRESS.smithMachineBenchPress },
    { pattern: /dumbbell.*(bench|chest press)/, category: FIT_EXERCISE_CATEGORY.benchPress, subtype: BENCH_PRESS.dumbbellBenchPress },
    { pattern: /(bench press|chest press|floor press)/, category: FIT_EXERCISE_CATEGORY.benchPress, subtype: BENCH_PRESS.barbellBenchPress },

    // Flyes and crossovers
    { pattern: /cross ?over/, category: FIT_EXERCISE_CATEGORY.flye, subtype: FLYE.cableCrossover },
    { pattern: /incline.*(fly|flye)/, category: FIT_EXERCISE_CATEGORY.flye, subtype: FLYE.inclineDumbbellFlye },
    { pattern: /decline.*(fly|flye)/, category: FIT_EXERCISE_CATEGORY.flye, subtype: FLYE.declineDumbbellFlye },
    { pattern: /(rear delt|reverse).*(fly|flye)/, category: FIT_EXERCISE_CATEGORY.flye, subtype: FLYE.kneelingRearFlye },
    { pattern: /(flye|fly|pec deck)/, category: FIT_EXERCISE_CATEGORY.flye, subtype: FLYE.dumbbellFlye },

    // Dips and push-ups
    { pattern: /bench dip|triceps? dip|close grip dip/, category: FIT_EXERCISE_CATEGORY.tricepsExtension, subtype: TRICEPS_EXTENSION.benchDip },
    { pattern: /dip/, category: FIT_EXERCISE_CATEGORY.tricepsExtension, subtype: TRICEPS_EXTENSION.benchDip },
    { pattern: /wide.*push ?up/, category: FIT_EXERCISE_CATEGORY.pushUp, subtype: PUSH_UP.wideGripPushUp },
    { pattern: /incline.*push ?up/, category: FIT_EXERCISE_CATEGORY.pushUp, subtype: PUSH_UP.inclinePushUp },
    { pattern: /decline.*push ?up/, category: FIT_EXERCISE_CATEGORY.pushUp, subtype: PUSH_UP.declinePushUp },
    { pattern: /push ?up/, category: FIT_EXERCISE_CATEGORY.pushUp, subtype: PUSH_UP.pushUp },

    // Squat family
    { pattern: /leg press/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.legPress },
    { pattern: /front squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.barbellFrontSquat },
    { pattern: /hack squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.barbellHackSquat },
    { pattern: /box squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.barbellBoxSquat },
    { pattern: /goblet squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.gobletSquat },
    { pattern: /sumo squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.sumoSquat },
    { pattern: /wall ball/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.wallBall },
    { pattern: /air squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.airSquat },
    { pattern: /plie squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.plieSquat },
    { pattern: /kettlebell squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.kettlebellSquat },
    { pattern: /thruster/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.thrusters },
    { pattern: /step ?up/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.stepUp },
    { pattern: /dumbbell squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.dumbbellSquat },
    { pattern: /back squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.barbellBackSquat },

    // Split squats and lunges are squat-shaped by name but belong to FIT's lunge
    // category, so they must be matched before the generic squat rule below.
    { pattern: /bulgarian/, category: FIT_EXERCISE_CATEGORY.lunge, subtype: LUNGE.barbellBulgarianSplitSquat },
    { pattern: /split squat/, category: FIT_EXERCISE_CATEGORY.lunge, subtype: LUNGE.barbellSplitSquat },
    { pattern: /reverse lunge/, category: FIT_EXERCISE_CATEGORY.lunge, subtype: LUNGE.barbellReverseLunge },
    { pattern: /dumbbell.*lunge|walking lunge/, category: FIT_EXERCISE_CATEGORY.lunge, subtype: LUNGE.dumbbellLunge },
    { pattern: /lunge/, category: FIT_EXERCISE_CATEGORY.lunge, subtype: LUNGE.barbellLunge },

    { pattern: /squat/, category: FIT_EXERCISE_CATEGORY.squat, subtype: SQUAT.squat },

    // Hinge / deadlift family
    { pattern: /romanian deadlift|\brdl\b/, category: FIT_EXERCISE_CATEGORY.deadlift, subtype: DEADLIFT.romanianDeadlift },
    { pattern: /stiff ?leg|straight ?leg deadlift/, category: FIT_EXERCISE_CATEGORY.deadlift, subtype: DEADLIFT.straightLegDeadlift },
    { pattern: /rack pull/, category: FIT_EXERCISE_CATEGORY.deadlift, subtype: DEADLIFT.rackPull },
    { pattern: /sumo deadlift/, category: FIT_EXERCISE_CATEGORY.deadlift, subtype: DEADLIFT.sumoDeadlift },
    { pattern: /trap ?bar|hex bar/, category: FIT_EXERCISE_CATEGORY.deadlift, subtype: DEADLIFT.trapBarDeadlift },
    { pattern: /kettlebell deadlift/, category: FIT_EXERCISE_CATEGORY.deadlift, subtype: DEADLIFT.kettlebellDeadlift },
    { pattern: /(single|one) leg.*deadlift/, category: FIT_EXERCISE_CATEGORY.deadlift, subtype: DEADLIFT.singleLegDeadliftWithBarbell },
    { pattern: /dumbbell deadlift/, category: FIT_EXERCISE_CATEGORY.deadlift, subtype: DEADLIFT.dumbbellDeadlift },
    { pattern: /dead ?lift/, category: FIT_EXERCISE_CATEGORY.deadlift, subtype: DEADLIFT.barbellDeadlift },
    { pattern: /good morning/, category: FIT_EXERCISE_CATEGORY.legCurl, subtype: LEG_CURL.goodMorning },
    { pattern: /hip thrust/, category: FIT_EXERCISE_CATEGORY.hipRaise, subtype: HIP_RAISE.barbellHipThrustWithBench },
    { pattern: /glute bridge|hip raise|bridge/, category: FIT_EXERCISE_CATEGORY.hipRaise, subtype: HIP_RAISE.barbellHipThrustOnFloor },
    { pattern: /kettlebell swing/, category: FIT_EXERCISE_CATEGORY.hipSwing, subtype: HIP_RAISE.kettlebellSwing },

    // Leg isolation
    { pattern: /leg extension/, category: FIT_EXERCISE_CATEGORY.bandedExercises, subtype: BANDED.legExtension },
    { pattern: /leg curl|hamstring curl|nordic/, category: FIT_EXERCISE_CATEGORY.legCurl, subtype: LEG_CURL.legCurl },
    { pattern: /hanging.*(leg|knee) raise/, category: FIT_EXERCISE_CATEGORY.legRaise, subtype: LEG_RAISE.hangingLegRaise },
    { pattern: /(leg|knee) raise/, category: FIT_EXERCISE_CATEGORY.legRaise, subtype: LEG_RAISE.hangingKneeRaise },
    { pattern: /calf raise|calf press|donkey calf/, category: FIT_EXERCISE_CATEGORY.calfRaise, subtype: CALF_RAISE.standingCalfRaise },

    // Back and pull
    { pattern: /straight arm.*pull ?down/, category: FIT_EXERCISE_CATEGORY.pullUp, subtype: PULL_UP.straightArmPulldown },
    { pattern: /pulldown|pull ?down/, category: FIT_EXERCISE_CATEGORY.pullUp, subtype: PULL_UP.latPulldown },
    { pattern: /chin ?up/, category: FIT_EXERCISE_CATEGORY.pullUp, subtype: PULL_UP.chinUp },
    { pattern: /pull ?up/, category: FIT_EXERCISE_CATEGORY.pullUp, subtype: PULL_UP.pullUp },
    { pattern: /pullover/, category: FIT_EXERCISE_CATEGORY.pullUp, subtype: PULL_UP.straightArmPulldown },
    { pattern: /face pull/, category: FIT_EXERCISE_CATEGORY.row, subtype: ROW.facePull },
    { pattern: /seated.*row/, category: FIT_EXERCISE_CATEGORY.row, subtype: ROW.seatedCableRow },
    { pattern: /t ?bar row/, category: FIT_EXERCISE_CATEGORY.row, subtype: ROW.tBarRow },
    { pattern: /inverted row/, category: FIT_EXERCISE_CATEGORY.row, subtype: ROW.invertedRow },
    { pattern: /chest supported.*row/, category: FIT_EXERCISE_CATEGORY.row, subtype: ROW.chestSupportedDumbbellRow },
    { pattern: /dumbbell.*row/, category: FIT_EXERCISE_CATEGORY.row, subtype: ROW.dumbbellRow },
    { pattern: /bent over.*row/, category: FIT_EXERCISE_CATEGORY.row, subtype: ROW.bentOverRowWithBarbell },
    { pattern: /upright row/, category: FIT_EXERCISE_CATEGORY.shrug, subtype: SHRUG.barbellUprightRow },
    { pattern: /row/, category: FIT_EXERCISE_CATEGORY.row, subtype: ROW.barbellRow },

    // Shoulders
    { pattern: /arnold press/, category: FIT_EXERCISE_CATEGORY.shoulderPress, subtype: SHOULDER_PRESS.arnoldPress },
    { pattern: /military press|strict press|overhead press/, category: FIT_EXERCISE_CATEGORY.shoulderPress, subtype: SHOULDER_PRESS.militaryPress },
    { pattern: /smith.*(shoulder|overhead)/, category: FIT_EXERCISE_CATEGORY.shoulderPress, subtype: SHOULDER_PRESS.smithMachineOverheadPress },
    { pattern: /seated.*shoulder press/, category: FIT_EXERCISE_CATEGORY.shoulderPress, subtype: SHOULDER_PRESS.seatedDumbbellShoulderPress },
    { pattern: /dumbbell.*shoulder press/, category: FIT_EXERCISE_CATEGORY.shoulderPress, subtype: SHOULDER_PRESS.dumbbellShoulderPress },
    { pattern: /push press/, category: FIT_EXERCISE_CATEGORY.shoulderPress, subtype: SHOULDER_PRESS.barbellPushPress },
    { pattern: /shoulder press/, category: FIT_EXERCISE_CATEGORY.shoulderPress, subtype: SHOULDER_PRESS.barbellShoulderPress },
    { pattern: /lateral raise|side raise/, category: FIT_EXERCISE_CATEGORY.lateralRaise, subtype: LATERAL_RAISE.dumbbellLateralRaise },
    { pattern: /rear delt raise|rear lateral raise/, category: FIT_EXERCISE_CATEGORY.lateralRaise, subtype: LATERAL_RAISE.seatedRearLateralRaise },
    { pattern: /front raise/, category: FIT_EXERCISE_CATEGORY.lateralRaise, subtype: LATERAL_RAISE.frontRaise },
    { pattern: /shrug/, category: FIT_EXERCISE_CATEGORY.shrug, subtype: SHRUG.barbellShrug },

    // Arms
    { pattern: /preacher curl/, category: FIT_EXERCISE_CATEGORY.curl, subtype: CURL.ezBarPreacherCurl },
    { pattern: /hammer curl/, category: FIT_EXERCISE_CATEGORY.curl, subtype: CURL.dumbbellHammerCurl },
    { pattern: /reverse curl/, category: FIT_EXERCISE_CATEGORY.curl, subtype: CURL.reverseEzBarCurl },
    { pattern: /wrist curl/, category: FIT_EXERCISE_CATEGORY.curl, subtype: CURL.barbellWristCurl },
    { pattern: /cable.*curl/, category: FIT_EXERCISE_CATEGORY.curl, subtype: CURL.cableBicepsCurl },
    { pattern: /incline.*curl/, category: FIT_EXERCISE_CATEGORY.curl, subtype: CURL.inclineDumbbellBicepsCurl },
    { pattern: /concentration curl/, category: FIT_EXERCISE_CATEGORY.curl, subtype: CURL.alternatingDumbbellBicepsCurl },
    { pattern: /dumbbell.*curl/, category: FIT_EXERCISE_CATEGORY.curl, subtype: CURL.alternatingDumbbellBicepsCurl },
    { pattern: /curl/, category: FIT_EXERCISE_CATEGORY.curl, subtype: CURL.barbellBicepsCurl },
    {
        pattern: /overhead.*triceps|triceps.*overhead/,
        category: FIT_EXERCISE_CATEGORY.tricepsExtension,
        subtype: TRICEPS_EXTENSION.ezBarOverheadTricepsExtension,
    },
    {
        pattern: /skull ?crusher|lying.*triceps/,
        category: FIT_EXERCISE_CATEGORY.tricepsExtension,
        subtype: TRICEPS_EXTENSION.lyingEzBarTricepsExtension,
    },
    { pattern: /kickback/, category: FIT_EXERCISE_CATEGORY.tricepsExtension, subtype: TRICEPS_EXTENSION.dumbbellKickback },
    { pattern: /push ?down/, category: FIT_EXERCISE_CATEGORY.tricepsExtension, subtype: TRICEPS_EXTENSION.cableLyingTricepsExtension },
    {
        pattern: /triceps?.*extension|tricep extension/,
        category: FIT_EXERCISE_CATEGORY.tricepsExtension,
        subtype: TRICEPS_EXTENSION.dumbbellLyingTricepsExtension,
    },

    // Core
    { pattern: /ab wheel|ab roller|rollout/, category: FIT_EXERCISE_CATEGORY.core, subtype: CORE.kneelingAbWheel },
    { pattern: /russian twist/, category: FIT_EXERCISE_CATEGORY.core, subtype: CORE.russianTwist },
    { pattern: /side bend/, category: FIT_EXERCISE_CATEGORY.core, subtype: CORE.cableSideBend },
    { pattern: /hollow/, category: FIT_EXERCISE_CATEGORY.crunch, subtype: CRUNCH.hollowRock },
    { pattern: /\bv ?up\b/, category: FIT_EXERCISE_CATEGORY.sitUp, subtype: SIT_UP.vUp },
    { pattern: /sit ?up/, category: FIT_EXERCISE_CATEGORY.sitUp, subtype: SIT_UP.sitUp },
    { pattern: /crunch/, category: FIT_EXERCISE_CATEGORY.crunch, subtype: CRUNCH.crunch },
    { pattern: /side plank/, category: FIT_EXERCISE_CATEGORY.plank, subtype: PLANK.sidePlank },
    { pattern: /plank|dead ?bug|bird ?dog/, category: FIT_EXERCISE_CATEGORY.plank, subtype: PLANK.plank },
    { pattern: /superman/, category: FIT_EXERCISE_CATEGORY.hyperextension, subtype: HYPEREXTENSION.supermanFromFloor },
    { pattern: /back extension|hyper ?extension/, category: FIT_EXERCISE_CATEGORY.hyperextension, subtype: HYPEREXTENSION.staticBackExtension },

    // Carries, conditioning, olympic
    { pattern: /farmers? (walk|carry)/, category: FIT_EXERCISE_CATEGORY.carry, subtype: CARRY.farmersCarry },
    { pattern: /suitcase carry/, category: FIT_EXERCISE_CATEGORY.carry, subtype: CARRY.farmersCarry },
    { pattern: /waiter carry/, category: FIT_EXERCISE_CATEGORY.carry, subtype: CARRY.dumbbellWaiterCarry },
    { pattern: /overhead carry/, category: FIT_EXERCISE_CATEGORY.carry, subtype: CARRY.overheadCarry },
    { pattern: /burpee/, category: FIT_EXERCISE_CATEGORY.totalBody, subtype: TOTAL_BODY.barbellBurpee },
    { pattern: /clean|snatch|jerk/, category: FIT_EXERCISE_CATEGORY.olympicLift },
    { pattern: /sled|prowler|battle rope|slam/, category: FIT_EXERCISE_CATEGORY.totalBody },
    { pattern: /jump|throw|bound|hop/, category: FIT_EXERCISE_CATEGORY.plyo },
];

/** Category-only fallback when the name says nothing useful but the muscle group does. */
const MUSCLE_GROUP_FALLBACK: Record<string, number> = {
    chest: FIT_EXERCISE_CATEGORY.benchPress,
    back: FIT_EXERCISE_CATEGORY.row,
    quads: FIT_EXERCISE_CATEGORY.squat,
    hamstrings: FIT_EXERCISE_CATEGORY.legCurl,
    glutes: FIT_EXERCISE_CATEGORY.hipRaise,
    abductors: FIT_EXERCISE_CATEGORY.hipStability,
    adductors: FIT_EXERCISE_CATEGORY.hipStability,
    calves: FIT_EXERCISE_CATEGORY.calfRaise,
    shoulders: FIT_EXERCISE_CATEGORY.shoulderPress,
    traps: FIT_EXERCISE_CATEGORY.shrug,
    biceps: FIT_EXERCISE_CATEGORY.curl,
    triceps: FIT_EXERCISE_CATEGORY.tricepsExtension,
    forearms: FIT_EXERCISE_CATEGORY.curl,
    core: FIT_EXERCISE_CATEGORY.core,
};

function normalizeName(name: string): string {
    return name
        .toLowerCase()
        .replace(/['’]/g, '')
        .replace(/[^a-z0-9]+/g, ' ')
        .trim();
}

export type FitCategoryInput = {
    name: string;
    primaryMuscleGroupSlug?: string | null;
    equipment?: string | null;
};

/**
 * Resolve a FIT exercise category (and subtype where we are confident) for a lift.
 * Falls back to the primary muscle group, then to FIT's `unknown` category.
 */
export function fitCategoryForExercise({ name, primaryMuscleGroupSlug }: FitCategoryInput): FitCategoryMatch {
    const normalized = normalizeName(name);

    if (normalized !== '') {
        for (const rule of RULES) {
            if (rule.pattern.test(normalized)) {
                return rule.subtype === undefined ? { category: rule.category } : { category: rule.category, subtype: rule.subtype };
            }
        }
    }

    const fallback =
        primaryMuscleGroupSlug === null || primaryMuscleGroupSlug === undefined ? undefined : MUSCLE_GROUP_FALLBACK[primaryMuscleGroupSlug];

    return { category: fallback ?? FIT_EXERCISE_CATEGORY.unknown };
}
