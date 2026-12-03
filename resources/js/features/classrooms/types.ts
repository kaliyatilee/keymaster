export type ClassroomSummary = {
    id: number;
    name: string;
    description: string | null;
    gradeLevel: string | null;
    archived: boolean;
    studentCount: number;
    teacher: string;
    joinCode?: string;
    joinEnabled?: boolean;
    timezone?: string;
};

export type Submission = {
    status: 'attempted' | 'met_target' | 'late';
    attempts: number;
    bestWpm: number | null;
    bestAccuracy: number | null;
    metTargetAt: string | null;
};

export type AssignmentSummary = {
    id: number;
    classId: number;
    className: string;
    title: string;
    instructions: string | null;
    content: string;
    timeLimitSeconds: number | null;
    targetWpm: number;
    minAccuracy: number;
    maxAttempts: number | null;
    opensAt: string;
    dueAt: string;
    allowLate: boolean;
    status: 'draft' | 'published' | 'closed';
    open: boolean;
    submission?: Submission | null;
};

export type CompetitionPhase = 'upcoming' | 'live' | 'finished' | 'cancelled';

export type CompetitionSummary = {
    id: number;
    classId: number;
    className: string;
    title: string;
    description: string | null;
    passageTitle: string;
    durationSeconds: number;
    minAccuracy: number;
    startsAt: string;
    endsAt: string;
    phase: CompetitionPhase;
    status: 'scheduled' | 'finished' | 'cancelled';
};

export type Standing = {
    rank: number | null;
    userId: number;
    name: string;
    score: number | null;
    accuracy: number | null;
    attempts: number;
};

export type Announcement = {
    id: number;
    body: string;
    author: string;
    createdAt: string | null;
};

export type StudentFlag = 'slow' | 'low_accuracy' | 'inactive';

export type StudentAnalytics = {
    id: number;
    name: string;
    username: string;
    attempts: number;
    averageWpm: number | null;
    bestWpm: number | null;
    averageAccuracy: number | null;
    improvement: number | null;
    lessonsPassed: number;
    assignmentsMet: number;
    lastActiveAt: string | null;
    flags: StudentFlag[];
};

export type ClassAnalytics = {
    summary: {
        enrolled: number;
        activeThisWeek: number;
        averageWpm: number | null;
        averageAccuracy: number | null;
        medianWpm: number | null;
        assignmentCompletion: number | null;
    };
    students: StudentAnalytics[];
};

export type LeaderRow = {
    rank: number;
    userId: number;
    username: string;
    displayName: string | null;
    score: number;
    accuracy: number;
};
