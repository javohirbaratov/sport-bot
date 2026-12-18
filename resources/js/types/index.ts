import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User;
    canSeePersonal: boolean;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
    badge?: number;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: Flash;
    pendingJudges: number;
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
}

export interface Flash {
    success: string | null;
    error: string | null;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
}

export interface Option {
    id: number;
    name: string;
}

export interface ParticipantRow {
    id: number;
    public_id: number | null;
    display_id: string;
    full_name: string | null;
    phone: string | null;
    birth_year: number | null;
    region: string | null;
    mahalla: string | null;
    school: string | null;
    grade: number | null;
    age_group: number | null;
    age_group_label: string | null;
    gender: 'male' | 'female' | null;
    gender_label: string | null;
    attends_football_club: boolean | null;
    total_score: number;
    registered_at: string | null;
    step: string;
    submissions_count?: number;
}

export interface ParticipantProfile extends ParticipantRow {
    last_name: string | null;
    first_name: string | null;
    patronymic: string | null;
    address: string | null;
    username: string | null;
    telegram_id: number | null;
    football_club: string | null;
    has_disability: boolean | null;
    disability_type: string | null;
    has_photo: boolean;
    phone_verified_at: string | null;
    created_at: string | null;
}

export type SubmissionStatus = 'pending' | 'scored' | 'returned';

export interface SubmissionRow {
    id: number;
    created_at: string | null;
    status: SubmissionStatus;
    status_label: string;
    final_score: number | null;
    scores_count: number;
    return_reason: string | null;
    participant: { id: number; display_id: string };
    task: { id: number; title: string; stage: string; stage_number: number };
    scores: { judge: string; score: number; at: string | null }[];
}

export interface TaskItem {
    id: number;
    stage_id: number;
    title: string;
    description: string;
    position: number;
    is_active: boolean;
    submissions_count: number;
    sample_video_url: string | null;
}

export interface StageItem {
    id: number;
    number: number;
    title: string;
    description: string | null;
    is_open: boolean;
    tasks: TaskItem[];
}

export interface AppealRow {
    id: number;
    participant: { id: number; display_id: string };
    message: string;
    status: 'new' | 'answered' | 'closed';
    answer: string | null;
    answered_by: string | null;
    answered_at: string | null;
    due_at: string;
    overdue: boolean;
    created_at: string | null;
}
