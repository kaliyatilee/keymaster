import type { LucideIcon } from 'lucide-react';
import {
    Award,
    BadgeCheck,
    BookOpen,
    Building2,
    ChartLine,
    ClipboardList,
    CreditCard,
    FileBarChart,
    Flame,
    Keyboard,
    LayoutGrid,
    ListChecks,
    School,
    Settings,
    Trophy,
    User,
    UserCheck,
    Users,
} from 'lucide-react';

/**
 * Icon names the server may send in navigation items. Unknown names fall
 * back to a neutral icon rather than failing.
 */
const icons: Record<string, LucideIcon> = {
    award: Award,
    'badge-check': BadgeCheck,
    'book-open': BookOpen,
    building: Building2,
    'chart-line': ChartLine,
    'clipboard-list': ClipboardList,
    'credit-card': CreditCard,
    'file-bar-chart': FileBarChart,
    flame: Flame,
    keyboard: Keyboard,
    'layout-grid': LayoutGrid,
    'list-checks': ListChecks,
    school: School,
    settings: Settings,
    trophy: Trophy,
    user: User,
    'user-check': UserCheck,
    users: Users,
};

export function navIcon(name: string): LucideIcon {
    return icons[name] ?? LayoutGrid;
}
