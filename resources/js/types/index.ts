import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User;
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
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: Flash;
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

export interface Sport {
    id: number;
    name: string;
    is_active: boolean;
    position: number;
    tasks_count?: number;
    participants_count?: number;
}

export interface Task {
    id: number;
    sport_id: number;
    title: string;
    description: string;
    position: number;
    is_active: boolean;
    submissions_count?: number;
    sport?: { id: number; name: string } | null;
}

export type ParticipantStep = 'phone' | 'study_place' | 'sport' | 'task' | 'waiting';

export interface ParticipantCard {
    id: number;
    name: string;
    username: string | null;
    telegram_id: number;
    phone: string | null;
    study_place: string | null;
    sport: string | null;
    step: ParticipantStep;
    registered_at: string | null;
    created_at: string | null;
    submissions_count?: number;
}

export interface SubmissionRow {
    id: number;
    created_at: string | null;
    participant: {
        id: number;
        name: string;
        username: string | null;
        phone: string | null;
        study_place: string | null;
    };
    task: { id: number; title: string; sport: string | null };
}
